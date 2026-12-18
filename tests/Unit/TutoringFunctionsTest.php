<?php
/** IQSkool — Unit tests for includes/tutoring_functions.php: Lagos ↔ UTC times. No database needed. */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class TutoringFunctionsTest extends TestCase
{
    public function test_lagos_time_is_stored_in_utc(): void
    {
        $this->assertSame('2026-12-01 15:00:00', tutoring_local_to_utc('2026-12-01', '16:00'));
        $this->assertSame('2026-11-30 23:30:00', tutoring_local_to_utc('2026-12-01', '00:30'));
    }

    public function test_invalid_dates_are_refused(): void
    {
        $this->assertNull(tutoring_local_to_utc('2026-02-30', '10:00'));
        $this->assertNull(tutoring_local_to_utc('tomorrow', '10:00'));
        $this->assertNull(tutoring_local_to_utc('2026-12-01', '25:00'));
    }

    public function test_utc_is_shown_in_lagos(): void
    {
        $this->assertSame('16:00', tutoring_local('2026-12-01 15:00:00', 'H:i'));
    }

    public function test_session_lengths(): void
    {
        $this->assertSame([30, 45, 60, 90], TUTORING_MINUTES);
    }
}
