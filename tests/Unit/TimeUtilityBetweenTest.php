<?php

namespace Tests\Unit;

use App\Filament\Resources\ImutProfileResource\Pages\Helper\TimeUtility;
use Tests\TestCase;

class TimeUtilityBetweenTest extends TestCase
{
    public function test_between_threshold_validates_inclusive_min_and_max_minutes(): void
    {
        // 29 minutes -> invalid (< 30)
        $this->assertFalse(TimeUtility::checkDurationValidity('08:00', '08:29', '00:30', 'between', '01:00'));

        // 30 minutes -> valid (exact lower bound)
        $this->assertTrue(TimeUtility::checkDurationValidity('08:00', '08:30', '00:30', 'between', '01:00'));

        // 45 minutes -> valid (inside range)
        $this->assertTrue(TimeUtility::checkDurationValidity('08:00', '08:45', '00:30', 'between', '01:00'));

        // 60 minutes -> valid (exact upper bound)
        $this->assertTrue(TimeUtility::checkDurationValidity('08:00', '09:00', '00:30', 'between', '01:00'));

        // 61 minutes -> invalid (> 60)
        $this->assertFalse(TimeUtility::checkDurationValidity('08:00', '09:01', '00:30', 'between', '01:00'));
    }

    public function test_between_threshold_handles_midnight_crossing_and_field_config(): void
    {
        $config = [
            'threshold_type' => 'between',
            'min_threshold' => '00:30',
            'max_threshold' => '01:00',
        ];

        // 23:45 -> 00:30 = 45 minutes -> valid
        $this->assertTrue(TimeUtility::checkFieldDurationValidity('23:45', '00:30', $config));

        // 23:45 -> 01:00 = 75 minutes -> invalid
        $this->assertFalse(TimeUtility::checkFieldDurationValidity('23:45', '01:00', $config));
    }

    public function test_less_than_and_greater_than_remain_backward_compatible(): void
    {
        $this->assertTrue(TimeUtility::checkDurationValidity('08:00', '08:15', '00:15', 'less_than'));
        $this->assertFalse(TimeUtility::checkDurationValidity('08:00', '08:16', '00:15', 'less_than'));

        $this->assertTrue(TimeUtility::checkDurationValidity('08:00', '08:30', '00:30', 'greater_than'));
        $this->assertFalse(TimeUtility::checkDurationValidity('08:00', '08:29', '00:30', 'greater_than'));
    }
}
