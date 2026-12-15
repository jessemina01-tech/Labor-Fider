<?php

namespace Tests\Unit;

use App\Support\Labels;
use Tests\TestCase;

/** Unit tests: translated labels for the fixed values stored in the database. */
class LabelsTest extends TestCase
{
    public function test_english_labels(): void
    {
        $this->assertSame('In progress', Labels::status('in_progress'));
        $this->assertSame('Cancelled', Labels::status('cancelled'));
        $this->assertSame('Unavailable', Labels::availability('unavailable'));
        $this->assertSame('Administrator', Labels::role('admin'));
    }

    public function test_tagalog_labels(): void
    {
        app()->setLocale('tl');

        $this->assertSame('Nakabinbin', Labels::status('pending'));
        $this->assertSame('Isinasagawa', Labels::status('in_progress'));
        $this->assertSame('Tinanggihan', Labels::status('rejected'));
        $this->assertSame('Bukas sa trabaho', Labels::availability('available'));
        $this->assertSame('Kliyente', Labels::role('customer'));
        $this->assertSame('Manggagawa', Labels::role('worker'));
    }

    public function test_unknown_values_are_shown_readably_instead_of_failing(): void
    {
        $this->assertSame('Some value', Labels::status('some_value'));
        $this->assertSame('Other', Labels::availability('other'));
    }

    public function test_every_status_has_a_tagalog_label(): void
    {
        app()->setLocale('tl');

        foreach (\App\Models\JobRequest::STATUSES as $status) {
            $this->assertNotSame(ucfirst(str_replace('_', ' ', $status)), Labels::status($status), "$status is not translated");
        }
    }
}
