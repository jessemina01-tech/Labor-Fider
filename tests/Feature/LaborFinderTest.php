<?php

namespace Tests\Feature;

use App\Models\JobRequest;
use App\Models\Review;
use App\Models\Skill;
use App\Models\User;
use App\Models\WorkerProfile;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Requires PostgreSQL (CHECK constraints, trigger, DB function). See .env.testing.example.
 * Use a SEPARATE database: RefreshDatabase drops every table.
 */
class LaborFinderTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, array $extra = []): User
    {
        static $n = 0;
        $n++;
        return User::create($extra + ['name' => ucfirst($role)." $n", 'email' => "{$role}{$n}@test.local", 'password' => 'password', 'role' => $role]);
    }

    private function worker(string $location = 'Los Baños', string $availability = 'available'): WorkerProfile
    {
        $u = $this->user('worker');
        return WorkerProfile::create(['user_id' => $u->id, 'phone' => '09171234567', 'location' => $location, 'availability' => $availability, 'experience' => 3]);
    }

    private function job(User $customer, WorkerProfile $worker, string $status = 'pending'): JobRequest
    {
        return JobRequest::create([
            'customer_id' => $customer->id, 'worker_id' => $worker->id, 'description' => 'Fix the kitchen sink please',
            'location' => 'Los Baños', 'preferred_date' => now()->addDay()->toDateString(), 'status' => $status,
        ]);
    }

    // ---- Authentication & role protection ------------------------------------
    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_roles_are_enforced_on_routes(): void
    {
        $customer = $this->user('customer');
        $worker = $this->worker();

        $this->actingAs($customer)->get('/admin/users')->assertForbidden();
        $this->actingAs($customer)->get('/worker/requests')->assertForbidden();
        $this->actingAs($worker->user)->get('/workers')->assertForbidden();
        $this->actingAs($worker->user)->get('/admin/skills')->assertForbidden();
        $this->actingAs($this->user('admin'))->get('/admin/users')->assertOk();
    }

    public function test_registration_creates_worker_profile_and_blocks_admin_role(): void
    {
        $this->post('/register', [
            'name' => 'New Worker', 'email' => 'nw@test.local', 'password' => 'secret123', 'password_confirmation' => 'secret123',
            'role' => 'worker', 'phone' => '09170000000', 'location' => 'Bay',
        ])->assertRedirect('/dashboard');
        $this->assertDatabaseHas('worker_profiles', ['location' => 'Bay']);

        auth()->logout();
        $this->post('/register', [
            'name' => 'Evil', 'email' => 'evil@test.local', 'password' => 'secret123', 'password_confirmation' => 'secret123', 'role' => 'admin',
        ])->assertSessionHasErrors('role');
        $this->assertDatabaseMissing('users', ['email' => 'evil@test.local']);
    }

    public function test_deactivated_user_cannot_login(): void
    {
        $this->user('customer', ['email' => 'off@test.local', 'is_active' => false]);
        $this->post('/login', ['email' => 'off@test.local', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    // ---- Job requests ------------------------------------------------------------
    public function test_customer_submits_validates_and_cancels_request(): void
    {
        $customer = $this->user('customer');
        $worker = $this->worker();
        $skill = Skill::create(['skill_name' => 'Plumber']);
        $worker->skills()->attach($skill);

        $payload = ['worker_id' => $worker->id, 'skill_id' => $skill->id, 'description' => 'Leaking pipe under the sink',
            'location' => 'Los Baños', 'preferred_date' => now()->addDays(2)->toDateString()];

        $this->actingAs($customer)->post('/customer/requests', array_merge($payload, ['preferred_date' => now()->subDay()->toDateString()]))
            ->assertSessionHasErrors('preferred_date');
        $this->actingAs($customer)->post('/customer/requests', $payload)->assertRedirect('/customer/requests');

        $job = JobRequest::firstOrFail();
        $this->assertSame('pending', $job->status);

        $this->actingAs($customer)->patch("/customer/requests/{$job->id}/cancel")->assertSessionHas('success');
        $this->assertSame('cancelled', $job->fresh()->status);

        // an accepted job can no longer be cancelled
        $accepted = $this->job($customer, $worker, 'accepted');
        $this->actingAs($customer)->patch("/customer/requests/{$accepted->id}/cancel")->assertSessionHas('error');
        $this->assertSame('accepted', $accepted->fresh()->status);
    }

    public function test_request_for_skill_the_worker_does_not_offer_is_rejected(): void
    {
        $worker = $this->worker();
        $skill = Skill::create(['skill_name' => 'Welder']);
        $this->actingAs($this->user('customer'))->post('/customer/requests', [
            'worker_id' => $worker->id, 'skill_id' => $skill->id, 'description' => 'Weld a gate for me',
            'location' => 'Bay', 'preferred_date' => now()->addDay()->toDateString(),
        ])->assertSessionHasErrors('skill_id');
    }

    public function test_worker_status_workflow_and_ownership(): void
    {
        $customer = $this->user('customer');
        $worker = $this->worker();
        $other = $this->worker('Calamba');
        $job = $this->job($customer, $worker);

        $this->actingAs($other->user)->patch("/worker/requests/{$job->id}", ['status' => 'accepted'])->assertForbidden();

        // pending -> completed is not allowed
        $this->actingAs($worker->user)->patch("/worker/requests/{$job->id}", ['status' => 'completed'])->assertSessionHas('error');

        foreach (['accepted', 'in_progress', 'completed'] as $next) {
            $this->actingAs($worker->user)->patch("/worker/requests/{$job->id}", ['status' => $next])->assertSessionHas('success');
        }
        $this->assertSame('completed', $job->fresh()->status);
    }

    // ---- Reviews -------------------------------------------------------------------
    public function test_review_rules(): void
    {
        $customer = $this->user('customer');
        $worker = $this->worker();
        $pending = $this->job($customer, $worker, 'pending');
        $done = $this->job($customer, $worker, 'completed');

        // not completed -> refused by the controller
        $this->actingAs($customer)->post("/customer/requests/{$pending->id}/review", ['rating' => 5])->assertSessionHas('error');
        // rating bounds
        $this->actingAs($customer)->post("/customer/requests/{$done->id}/review", ['rating' => 6])->assertSessionHasErrors('rating');
        $this->actingAs($customer)->post("/customer/requests/{$done->id}/review", ['rating' => 0])->assertSessionHasErrors('rating');
        // valid, then duplicate
        $this->actingAs($customer)->post("/customer/requests/{$done->id}/review", ['rating' => 4, 'comment' => 'Good'])->assertSessionHas('success');
        $this->actingAs($customer)->post("/customer/requests/{$done->id}/review", ['rating' => 5])->assertSessionHas('error');
        $this->assertSame(1, Review::count());
        // another customer cannot review someone else's job
        $this->actingAs($this->user('customer'))->post("/customer/requests/{$done->id}/review", ['rating' => 5])->assertForbidden();
    }

    public function test_database_enforces_review_integrity_even_without_the_app(): void
    {
        $customer = $this->user('customer');
        $worker = $this->worker();
        $pending = $this->job($customer, $worker, 'pending');

        $this->expectException(QueryException::class);   // trigger: job must be completed
        Review::create(['job_request_id' => $pending->id, 'customer_id' => $customer->id, 'worker_id' => $worker->id, 'rating' => 5]);
    }

    public function test_database_check_constraint_rejects_bad_rating(): void
    {
        $customer = $this->user('customer');
        $worker = $this->worker();
        $done = $this->job($customer, $worker, 'completed');

        $this->expectException(QueryException::class);   // CHECK (rating BETWEEN 1 AND 5)
        Review::create(['job_request_id' => $done->id, 'customer_id' => $customer->id, 'worker_id' => $worker->id, 'rating' => 9]);
    }

    // ---- Search & filtering ----------------------------------------------------------
    public function test_directory_filters_by_skill_location_and_rating(): void
    {
        $plumber = Skill::create(['skill_name' => 'Plumber']);
        $a = $this->worker('Los Baños'); $a->skills()->attach($plumber);
        $b = $this->worker('Calamba');   $b->skills()->attach($plumber);
        $customer = $this->user('customer');
        $job = $this->job($customer, $a, 'completed');
        Review::create(['job_request_id' => $job->id, 'customer_id' => $customer->id, 'worker_id' => $a->id, 'rating' => 5]);

        $this->actingAs($customer)->get('/workers?skill='.$plumber->id.'&location=calamba')
            ->assertOk()->assertSee($b->user->name)->assertDontSee($a->user->name);
        $this->actingAs($customer)->get('/workers?min_rating=4')
            ->assertOk()->assertSee($a->user->name)->assertDontSee($b->user->name);
        $this->actingAs($customer)->get('/workers?q='.urlencode($b->user->name))
            ->assertOk()->assertSee($b->user->name)->assertDontSee($a->user->name);
    }

    // ---- Admin CRUD ------------------------------------------------------------------
    public function test_admin_skill_crud_and_self_protection(): void
    {
        $admin = $this->user('admin');

        $this->actingAs($admin)->post('/admin/skills', ['skill_name' => 'Roofer'])->assertRedirect('/admin/skills');
        $skill = Skill::where('skill_name', 'Roofer')->firstOrFail();
        $this->actingAs($admin)->post('/admin/skills', ['skill_name' => 'Roofer'])->assertSessionHasErrors('skill_name'); // unique
        $this->actingAs($admin)->put("/admin/skills/{$skill->id}", ['skill_name' => 'Roof Repair'])->assertRedirect('/admin/skills');
        $this->assertDatabaseHas('skills', ['skill_name' => 'Roof Repair']);
        $this->actingAs($admin)->delete("/admin/skills/{$skill->id}")->assertRedirect('/admin/skills');
        $this->assertDatabaseMissing('skills', ['id' => $skill->id]);

        $this->actingAs($admin)->patch("/admin/users/{$admin->id}/toggle")->assertSessionHas('error');
        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_user_with_job_history_cannot_be_deleted(): void
    {
        $admin = $this->user('admin');
        $customer = $this->user('customer');
        $this->job($customer, $this->worker());

        $this->actingAs($admin)->delete("/admin/users/{$customer->id}")->assertSessionHas('error'); // ON DELETE RESTRICT
        $this->assertDatabaseHas('users', ['id' => $customer->id]);
    }

    public function test_admin_can_deactivate_user_who_is_then_logged_out(): void
    {
        $admin = $this->user('admin');
        $customer = $this->user('customer');

        $this->actingAs($admin)->patch("/admin/users/{$customer->id}/toggle")->assertSessionHas('success');
        $this->actingAs($customer->fresh())->get('/dashboard')->assertRedirect('/login');
    }
}
