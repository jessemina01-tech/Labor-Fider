<?php

namespace Database\Seeders;

use App\Models\JobRequest;
use App\Models\Review;
use App\Models\Skill;
use App\Models\User;
use App\Models\WorkerProfile;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Demo data. Run as the OWNER connection (bypasses RLS):
 *   php artisan db:seed --database=pgsql_admin
 * Idempotent: safe to run more than once.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $skills = $this->skills();
            $this->users();
            $workers = $this->workers($skills);
            $this->history($workers);
        });
    }

    private function skills(): array
    {
        $list = [
            'Plumber' => 'Pipe repair, leaks, installation of faucets and fixtures.',
            'Electrician' => 'Wiring, outlets, breakers and lighting.',
            'Carpenter' => 'Furniture, doors, roofing frames and repairs.',
            'Painter' => 'Interior and exterior painting.',
            'Cleaner' => 'House and office cleaning.',
            'Appliance Repair' => 'Aircon, refrigerator, washing machine repair.',
            'Mason' => 'Concrete, tiling and masonry work.',
            'Welder' => 'Gates, grills and metal fabrication.',
        ];
        $out = [];
        foreach ($list as $name => $desc) {
            $out[$name] = Skill::updateOrCreate(['skill_name' => $name], ['description' => $desc]);
        }
        return $out;
    }

    private function users(): void
    {
        User::updateOrCreate(['email' => 'admin@laborfinder.test'], ['name' => 'System Admin', 'password' => 'password', 'role' => 'admin', 'is_active' => true]);
        User::updateOrCreate(['email' => 'customer@laborfinder.test'], ['name' => 'Maria Santos', 'password' => 'password', 'role' => 'customer', 'is_active' => true]);
        User::updateOrCreate(['email' => 'customer2@laborfinder.test'], ['name' => 'Jose Reyes', 'password' => 'password', 'role' => 'customer', 'is_active' => true]);
    }

    private function workers(array $skills): array
    {
        $rows = [
            ['worker@laborfinder.test', 'Juan Dela Cruz', 'Los Baños', 8, 'available', ['Plumber', 'Mason'], 'Licensed plumber, fast and neat work.'],
            ['pedro@laborfinder.test', 'Pedro Ramos', 'Calamba', 12, 'available', ['Electrician'], 'Residential and commercial wiring.'],
            ['ana@laborfinder.test', 'Ana Villanueva', 'Bay', 5, 'busy', ['Cleaner', 'Painter'], 'Detail-oriented cleaning services.'],
            ['mario@laborfinder.test', 'Mario Bautista', 'Santa Rosa', 15, 'available', ['Carpenter', 'Welder'], 'Custom furniture and metal gates.'],
            ['liza@laborfinder.test', 'Liza Mercado', 'San Pablo', 6, 'unavailable', ['Appliance Repair'], 'Aircon cleaning and repair.'],
            ['ramon@laborfinder.test', 'Ramon Garcia', 'Los Baños', 3, 'available', ['Painter', 'Carpenter'], 'Affordable interior painting.'],
        ];

        $profiles = [];
        foreach ($rows as $i => [$email, $name, $loc, $exp, $avail, $skillNames, $desc]) {
            $user = User::updateOrCreate(['email' => $email], ['name' => $name, 'password' => 'password', 'role' => 'worker', 'is_active' => true]);
            $profile = WorkerProfile::updateOrCreate(['user_id' => $user->id], [
                'phone' => '0917'.str_pad((string) (1000000 + $i), 7, '0', STR_PAD_LEFT),
                'address' => 'Brgy. Sample, '.$loc.', Laguna', 'location' => $loc,
                'description' => $desc, 'experience' => $exp, 'availability' => $avail,
            ]);
            $profile->skills()->sync(collect($skillNames)->map(fn ($n) => $skills[$n]->id)->all());
            $profiles[$email] = $profile;
        }
        return $profiles;
    }

    /** A few completed + reviewed jobs so ratings, dashboards and filters have data. */
    private function history(array $workers): void
    {
        if (JobRequest::exists()) {
            return;   // already seeded
        }
        $customers = User::where('role', 'customer')->orderBy('id')->get();
        $plumber = Skill::where('skill_name', 'Plumber')->first();
        $electrician = Skill::where('skill_name', 'Electrician')->first();

        $jobs = [
            [$workers['worker@laborfinder.test'], $plumber, 'completed', 5, 'Fixed the leak in one visit. Highly recommended!'],
            [$workers['worker@laborfinder.test'], $plumber, 'completed', 4, 'Good work, arrived on time.'],
            [$workers['pedro@laborfinder.test'], $electrician, 'completed', 5, 'Rewired our kitchen safely.'],
            [$workers['pedro@laborfinder.test'], $electrician, 'in_progress', null, null],
            [$workers['mario@laborfinder.test'], null, 'pending', null, null],
        ];

        foreach ($jobs as $i => [$worker, $skill, $status, $rating, $comment]) {
            $job = JobRequest::create([
                'customer_id' => $customers[$i % $customers->count()]->id, 'worker_id' => $worker->id,
                'skill_id' => $skill?->id, 'description' => 'Sample job request #'.($i + 1).' - please assist.',
                'location' => 'Los Baños, Laguna', 'preferred_date' => now()->addDays($i + 1)->toDateString(), 'status' => $status,
            ]);
            if ($rating) {
                Review::create(['job_request_id' => $job->id, 'customer_id' => $job->customer_id, 'worker_id' => $job->worker_id, 'rating' => $rating, 'comment' => $comment]);
            }
        }
    }
}
