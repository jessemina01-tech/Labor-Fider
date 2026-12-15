<?php

namespace Tests\Unit;

use App\Models\JobRequest;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Unit tests: the status workflow rules, without any database. */
class JobRequestWorkflowTest extends TestCase
{
    public static function transitions(): array
    {
        return [
            'pending -> accepted'      => ['pending', 'accepted', true],
            'pending -> rejected'      => ['pending', 'rejected', true],
            'pending -> in_progress'   => ['pending', 'in_progress', false],
            'pending -> completed'     => ['pending', 'completed', false],
            'accepted -> in_progress'  => ['accepted', 'in_progress', true],
            'accepted -> completed'    => ['accepted', 'completed', false],
            'accepted -> rejected'     => ['accepted', 'rejected', false],
            'in_progress -> completed' => ['in_progress', 'completed', true],
            'in_progress -> accepted'  => ['in_progress', 'accepted', false],
            'completed -> accepted'    => ['completed', 'accepted', false],
            'rejected -> accepted'     => ['rejected', 'accepted', false],
            'cancelled -> accepted'    => ['cancelled', 'accepted', false],
        ];
    }

    #[DataProvider('transitions')]
    public function test_worker_can_only_follow_the_allowed_status_steps(string $from, string $to, bool $allowed): void
    {
        $job = new JobRequest(['status' => $from]);

        $this->assertSame($allowed, $job->workerCanMoveTo($to));
    }

    public function test_status_list_matches_the_database_check_constraint(): void
    {
        // Must stay identical to CHECK (status IN (...)) in the job_requests migration.
        $this->assertSame(
            ['pending', 'accepted', 'rejected', 'in_progress', 'completed', 'cancelled'],
            JobRequest::STATUSES
        );
    }

    public function test_every_target_of_a_worker_transition_is_a_valid_status(): void
    {
        foreach (JobRequest::WORKER_TRANSITIONS as $from => $targets) {
            $this->assertContains($from, JobRequest::STATUSES);
            foreach ($targets as $to) {
                $this->assertContains($to, JobRequest::STATUSES, "$from -> $to");
            }
        }
    }
}
