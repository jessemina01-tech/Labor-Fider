<?php

namespace Tests\Feature;

use App\Models\JobRequest;
use App\Models\Skill;
use App\Models\User;
use App\Models\WorkerProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * REST API with Laravel Sanctum. Needs PostgreSQL (see .env.testing.example) and
 * `composer require laravel/sanctum`.
 */
class ApiTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, array $extra = []): User
    {
        static $n = 0;
        $n++;
        return User::create($extra + ['name' => ucfirst($role)." $n", 'email' => "api_{$role}{$n}@test.local", 'password' => 'password', 'role' => $role]);
    }

    private function worker(string $location = 'Los Baños'): WorkerProfile
    {
        $u = $this->user('worker');
        return WorkerProfile::create(['user_id' => $u->id, 'phone' => '09171234567', 'location' => $location, 'availability' => 'available', 'experience' => 3]);
    }

    private function job(User $customer, WorkerProfile $worker, string $status = 'pending'): JobRequest
    {
        return JobRequest::create([
            'customer_id' => $customer->id, 'worker_id' => $worker->id, 'description' => 'Fix the kitchen sink please',
            'location' => 'Los Baños', 'preferred_date' => now()->addDay()->toDateString(), 'status' => $status,
        ]);
    }

    /** Log in through the API and return the Bearer token. */
    private function login(User $user): string
    {
        $this->app['auth']->forgetGuards();

        return $this->flushHeaders()->postJson('/api/login', ['email' => $user->email, 'password' => 'password', 'device_name' => 'phpunit'])
            ->assertOk()->json('token');
    }

    /** Next requests are sent with this token (and nobody else's). */
    private function api(string $token): static
    {
        $this->app['auth']->forgetGuards();   // the Sanctum guard remembers the previous caller inside one test

        return $this->flushHeaders()->withToken($token);
    }

    // ---- Login / tokens -------------------------------------------------------------------
    public function test_login_returns_a_token_with_the_abilities_of_the_role(): void
    {
        $customer = $this->user('customer');

        $res = $this->postJson('/api/login', ['email' => $customer->email, 'password' => 'password', 'device_name' => 'phone'])
            ->assertOk()
            ->assertJsonStructure(['token', 'token_type', 'expires_at', 'abilities', 'user' => ['id', 'name', 'email', 'role']])
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('user.role', 'customer');

        $this->assertContains('requests:create', $res->json('abilities'));
        $this->assertNotContains('requests:respond', $res->json('abilities'));
        $this->assertDatabaseCount('personal_access_tokens', 1);
        $this->assertDatabaseMissing('personal_access_tokens', ['token' => $res->json('token')]);   // only a hash is stored
    }

    public function test_login_fails_for_wrong_password_and_deactivated_accounts(): void
    {
        $customer = $this->user('customer');
        $off = $this->user('customer', ['is_active' => false]);

        $this->postJson('/api/login', ['email' => $customer->email, 'password' => 'wrong'])->assertStatus(422)->assertJsonValidationErrors('email');
        $this->postJson('/api/login', ['email' => $off->email, 'password' => 'password'])->assertStatus(422)->assertJsonValidationErrors('email');
        $this->postJson('/api/login', [])->assertStatus(422)->assertJsonValidationErrors(['email', 'password']);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_protected_endpoints_need_a_valid_token(): void
    {
        $this->getJson('/api/me')->assertUnauthorized();
        $this->getJson('/api/workers')->assertUnauthorized();
        $this->withToken('not-a-real-token')->getJson('/api/me')->assertUnauthorized();

        $user = $this->user('customer');
        $expired = $user->createToken('old', ['*'], now()->subMinute())->plainTextToken;
        $this->api($expired)->getJson('/api/me')->assertUnauthorized();
    }

    public function test_me_logout_and_revoked_token(): void
    {
        $customer = $this->user('customer');
        $token = $this->login($customer);

        $this->api($token)->getJson('/api/me')->assertOk()->assertJsonPath('user.email', $customer->email);

        $this->api($token)->postJson('/api/logout')->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->api($token)->getJson('/api/me')->assertUnauthorized();
    }

    public function test_token_of_a_deactivated_account_stops_working(): void
    {
        $customer = $this->user('customer');
        $token = $this->login($customer);
        $customer->update(['is_active' => false]);

        $this->api($token)->getJson('/api/me')->assertForbidden();
    }

    public function test_token_abilities_are_enforced(): void
    {
        $customer = $this->user('customer');
        $limited = $customer->createToken('limited', ['skills:read'])->plainTextToken;

        $this->api($limited)->getJson('/api/skills')->assertOk();
        $this->api($limited)->getJson('/api/requests')->assertForbidden();
        $this->api($limited)->getJson('/api/workers')->assertForbidden();
    }

    public function test_api_messages_follow_the_accept_language_header(): void
    {
        $customer = $this->user('customer');

        $this->withHeader('Accept-Language', 'tl')->postJson('/api/login', ['email' => $customer->email, 'password' => 'wrong'])
            ->assertStatus(422)
            ->assertJsonPath('errors.email.0', 'Maling email o password, o na-deactivate ang account.');
    }

    // ---- Workers ---------------------------------------------------------------------------
    public function test_customer_can_search_workers_and_the_answer_hides_private_data(): void
    {
        $calauan = $this->worker('Calauan');
        $this->worker('Bay');
        $token = $this->login($this->user('customer'));

        $this->api($token)->getJson('/api/workers?location=Calauan')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $calauan->id)
            ->assertJsonPath('data.0.location', 'Calauan')
            ->assertJsonMissingPath('data.0.phone')
            ->assertJsonMissingPath('data.0.email');

        $this->api($token)->getJson("/api/workers/{$calauan->id}")->assertOk()->assertJsonStructure(['data', 'rating_distribution', 'reviews']);
        $this->api($token)->getJson('/api/workers?min_rating=9')->assertStatus(422);
    }

    public function test_a_worker_account_cannot_browse_the_directory(): void
    {
        $worker = $this->worker();
        $token = $this->login($worker->user);

        $this->api($token)->getJson('/api/workers')->assertForbidden();
    }

    // ---- Job requests ----------------------------------------------------------------------
    public function test_customer_creates_validates_and_cancels_a_request(): void
    {
        $worker = $this->worker();
        $skill = Skill::create(['skill_name' => 'Plumber']);
        $worker->skills()->attach($skill);
        $token = $this->login($this->user('customer'));

        $payload = ['worker_id' => $worker->id, 'skill_id' => $skill->id, 'description' => 'Leaking pipe under the sink',
            'location' => 'Los Baños', 'preferred_date' => now()->addDays(2)->toDateString()];

        $this->api($token)->postJson('/api/requests', array_merge($payload, ['preferred_date' => now()->subDay()->toDateString()]))
            ->assertStatus(422)->assertJsonValidationErrors('preferred_date');

        $other = Skill::create(['skill_name' => 'Welder']);
        $this->api($token)->postJson('/api/requests', array_merge($payload, ['skill_id' => $other->id]))
            ->assertStatus(422)->assertJsonValidationErrors('skill_id');

        $id = $this->api($token)->postJson('/api/requests', $payload)
            ->assertCreated()->assertJsonPath('data.status', 'pending')->json('data.id');

        $this->api($token)->patchJson("/api/requests/{$id}/cancel")->assertOk()->assertJsonPath('data.status', 'cancelled');
        $this->api($token)->patchJson("/api/requests/{$id}/cancel")->assertStatus(409);   // only pending ones
    }

    public function test_worker_must_give_a_reason_to_reject_and_cannot_skip_steps(): void
    {
        $customer = $this->user('customer');
        $worker = $this->worker();
        $job = $this->job($customer, $worker);
        $workerToken = $this->login($worker->user);

        $this->api($workerToken)->patchJson("/api/requests/{$job->id}", ['status' => 'rejected'])
            ->assertStatus(422)->assertJsonValidationErrors('worker_note');
        $this->assertSame('pending', $job->fresh()->status);

        $this->api($workerToken)->patchJson("/api/requests/{$job->id}", ['status' => 'completed'])->assertStatus(409);   // pending -> completed is not allowed

        $this->api($workerToken)->patchJson("/api/requests/{$job->id}", ['status' => 'rejected', 'worker_note' => 'Fully booked that week'])
            ->assertOk()->assertJsonPath('data.status', 'rejected')->assertJsonPath('data.worker_note', 'Fully booked that week');

        // the customer sees the answer
        $customerToken = $this->login($customer);
        $this->api($customerToken)->getJson("/api/requests/{$job->id}")
            ->assertOk()->assertJsonPath('data.status', 'rejected')->assertJsonPath('data.worker_note', 'Fully booked that week');
    }

    public function test_requests_belong_to_their_people_only(): void
    {
        $worker = $this->worker();
        $a = $this->user('customer');
        $b = $this->user('customer');
        $jobA = $this->job($a, $worker);
        $jobB = $this->job($b, $worker);
        $otherWorker = $this->worker('Calamba');

        $tokenA = $this->login($a);
        $this->api($tokenA)->getJson('/api/requests')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $jobA->id);
        $this->api($tokenA)->getJson("/api/requests/{$jobB->id}")->assertForbidden();
        $this->api($tokenA)->patchJson("/api/requests/{$jobB->id}/cancel")->assertForbidden();

        $this->api($this->login($otherWorker->user))->patchJson("/api/requests/{$jobA->id}", ['status' => 'accepted'])->assertForbidden();
        $this->api($this->login($worker->user))->getJson('/api/requests')->assertOk()->assertJsonCount(2, 'data');
        $this->api($tokenA)->patchJson("/api/requests/{$jobA->id}", ['status' => 'accepted'])->assertForbidden();   // a customer is not a worker
    }

    public function test_worker_phone_is_shown_to_the_customer_only_after_acceptance(): void
    {
        $customer = $this->user('customer');
        $worker = $this->worker();
        $job = $this->job($customer, $worker);
        $token = $this->login($customer);

        $this->api($token)->getJson("/api/requests/{$job->id}")->assertOk()->assertJsonPath('data.worker.phone', null);

        $job->update(['status' => 'accepted']);
        $this->api($token)->getJson("/api/requests/{$job->id}")->assertOk()->assertJsonPath('data.worker.phone', '09171234567');
    }
}
