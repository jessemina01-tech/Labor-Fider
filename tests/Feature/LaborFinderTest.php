<?php

namespace Tests\Feature;

use App\Models\JobRequest;
use App\Models\Review;
use App\Models\Skill;
use App\Models\User;
use App\Models\WorkerProfile;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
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

    // ---- Worker answer (accept / reject with reason) -----------------------------------
    public function test_worker_must_give_a_reason_when_rejecting(): void
    {
        $customer = $this->user('customer');
        $worker = $this->worker();
        $job = $this->job($customer, $worker);

        $this->actingAs($worker->user)->patch("/worker/requests/{$job->id}", ['status' => 'rejected'])
            ->assertSessionHasErrors('worker_note');
        $this->assertSame('pending', $job->fresh()->status);

        $this->actingAs($worker->user)->patch("/worker/requests/{$job->id}", ['status' => 'rejected', 'worker_note' => 'Fully booked that week'])
            ->assertSessionHas('success');
        $fresh = $job->fresh();
        $this->assertSame('rejected', $fresh->status);
        $this->assertSame('Fully booked that week', $fresh->worker_note);
        $this->assertNotNull($fresh->responded_at);

        $this->actingAs($customer)->get('/customer/requests')->assertOk()->assertSee('Fully booked that week');
        $this->actingAs($customer)->get("/customer/requests/{$job->id}")->assertOk()->assertSee('rejected your request');
    }

    public function test_accepted_request_with_message_is_visible_to_customer(): void
    {
        $customer = $this->user('customer');
        $worker = $this->worker();
        $job = $this->job($customer, $worker);

        $this->actingAs($worker->user)->patch("/worker/requests/{$job->id}", ['status' => 'accepted', 'worker_note' => 'I can come at 9 AM.'])
            ->assertSessionHas('success');

        $this->actingAs($customer)->get('/dashboard')->assertOk()->assertSee('accepted request #'.$job->id);
        $this->actingAs($customer)->get("/customer/requests/{$job->id}")->assertOk()
            ->assertSee('accepted your request')->assertSee('I can come at 9 AM.')->assertSee($worker->phone);
    }

    public function test_customer_cannot_open_details_of_another_customers_request(): void
    {
        $job = $this->job($this->user('customer'), $this->worker());
        $this->actingAs($this->user('customer'))->get("/customer/requests/{$job->id}")->assertForbidden();
    }

    // ---- Ratings on the worker profile ---------------------------------------------------
    public function test_worker_profile_shows_rating_summary_and_protects_reviewer_name(): void
    {
        $worker = $this->worker();
        $reviewer = $this->user('customer', ['name' => 'Jesse Andrew Mina']);
        foreach ([5, 4] as $rating) {
            $job = $this->job($reviewer, $worker, 'completed');
            Review::create(['job_request_id' => $job->id, 'customer_id' => $reviewer->id, 'worker_id' => $worker->id, 'rating' => $rating, 'comment' => "Rated {$rating} stars"]);
        }

        $this->actingAs($this->user('customer'))->get("/workers/{$worker->id}")
            ->assertOk()
            ->assertSee('4.5')                    // average
            ->assertSee('2 reviews')              // count
            ->assertSee('Rated 5 stars')
            ->assertSee('Jesse M.')               // shortened name in public reviews
            ->assertDontSee('Jesse Andrew Mina');
    }

    // ---- Profile pictures ------------------------------------------------------------------
    public function test_user_can_upload_replace_and_remove_a_profile_photo(): void
    {
        if (! extension_loaded('gd')) {
            $this->markTestSkipped('The PHP gd extension is not enabled.');
        }
        $user = $this->user('customer');

        $this->actingAs($user)->post('/account/photo', ['photo' => UploadedFile::fake()->image('me.jpg', 900, 600)])
            ->assertSessionHas('success');
        $this->assertDatabaseHas('user_photos', ['user_id' => $user->id]);
        $this->assertNotNull($user->fresh()->photo_updated_at);

        $res = $this->actingAs($user)->get('/photos/'.$user->id)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        [$w, $h] = getimagesizefromstring($res->getContent());
        $this->assertSame([400, 400], [$w, $h]);           // always normalised to a square

        $this->actingAs($user)->post('/account/photo', ['photo' => UploadedFile::fake()->image('new.png', 500, 500)])->assertSessionHas('success');
        $this->assertSame(1, \App\Models\UserPhoto::count());   // replaced, not duplicated

        $this->actingAs($user)->delete('/account/photo')->assertSessionHas('success');
        $this->assertDatabaseMissing('user_photos', ['user_id' => $user->id]);
        $this->assertNull($user->fresh()->photo_updated_at);
        $this->actingAs($user)->get('/photos/'.$user->id)->assertNotFound();
    }

    public function test_non_images_and_tiny_images_are_rejected(): void
    {
        $user = $this->user('worker');
        $this->actingAs($user)->post('/account/photo', ['photo' => UploadedFile::fake()->create('cv.pdf', 50, 'application/pdf')])->assertSessionHasErrors('photo');
        if (extension_loaded('gd')) {
            $this->actingAs($user)->post('/account/photo', ['photo' => UploadedFile::fake()->image('tiny.jpg', 50, 50)])->assertSessionHasErrors('photo');
        }
        $this->assertDatabaseCount('user_photos', 0);
    }

    public function test_user_can_change_password_only_with_the_current_one(): void
    {
        $user = $this->user('customer');
        $this->actingAs($user)->put('/account/password', ['current_password' => 'wrong', 'password' => 'newsecret1', 'password_confirmation' => 'newsecret1'])
            ->assertSessionHasErrors('current_password');
        $this->actingAs($user)->put('/account/password', ['current_password' => 'password', 'password' => 'newsecret1', 'password_confirmation' => 'newsecret1'])
            ->assertSessionHas('success');
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('newsecret1', $user->fresh()->password));
    }

    // ---- Profile pages show the full account details -------------------------------------------
    public function test_profile_pages_show_full_account_details(): void
    {
        $worker = $this->worker('Calauan');
        $worker->update(['address' => 'Calauan Laguna', 'description' => 'Experienced carpenter']);

        $this->actingAs($worker->user)->get('/worker/profile')->assertOk()
            ->assertSee($worker->user->name)->assertSee($worker->user->email)
            ->assertSee('09171234567')->assertSee('Calauan Laguna')->assertSee('Experienced carpenter')
            ->assertSee('Profile strength');
        $this->actingAs($worker->user)->get('/worker/profile/edit')->assertOk();

        $customer = $this->user('customer');
        $this->actingAs($customer)->get('/customer/profile')->assertOk()
            ->assertSee($customer->email)->assertSee('Requests sent');
        $this->actingAs($customer)->get('/worker/profile')->assertForbidden();
    }

    // ---- English / Tagalog -------------------------------------------------------------------
    public function test_language_button_switches_between_english_and_tagalog(): void
    {
        $this->get('/')->assertOk()->assertSee('Find a skilled worker near you')->assertSee('Tagalog');

        $this->get('/lang/tl')->assertRedirect();
        $this->withSession(['locale' => 'tl'])->get('/')->assertOk()
            ->assertSee('Maghanap ng bihasang manggagawa malapit sa iyo')
            ->assertDontSee('Find a skilled worker near you');

        $this->withSession(['locale' => 'en'])->get('/')->assertSee('Find a skilled worker near you');
        $this->get('/lang/fr')->assertNotFound();           // only English and Tagalog exist
    }

    public function test_the_choice_is_remembered_by_a_cookie_and_validation_follows_it(): void
    {
        $this->get('/lang/tl')->assertCookie('locale');
        $this->withSession(['locale' => 'tl'])->post('/login', [])
            ->assertSessionHasErrors(['email' => 'Kailangan ang email.']);   // Laravel's own message, in Tagalog
    }

    public function test_every_text_used_in_the_views_has_a_tagalog_translation(): void
    {
        $tl = json_decode(file_get_contents(lang_path('tl.json')), true);
        $missing = [];
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views'))) as $file) {
            if (! str_ends_with($file->getFilename(), '.blade.php')) continue;
            preg_match_all("/__\\(\\s*'((?:[^'\\\\]|\\\\.)*)'/", file_get_contents($file->getPathname()), $m);
            foreach ($m[1] as $key) {
                $key = str_replace("\\'", "'", $key);
                if (! isset($tl[$key]) && ! str_contains($key, '@')) $missing[$key] = true;
            }
        }
        $this->assertSame([], array_keys($missing), 'Add these texts to lang/tl.json');
    }
}
