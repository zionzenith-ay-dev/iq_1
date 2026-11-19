<?php
/** IQSkool — Unit tests for includes/features_functions.php. Feature switches from the database, with config fallback and dependencies. */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class FeaturesFunctionsTest extends TestCase
{
    protected function setUp(): void
    {
        if (!db_available()) {
            $this->markTestSkipped('database not available');
        }
    }

    public function test_unknown_switch_falls_back_to_config(): void
    {
        $this->assertFalse(feature_on('no.such.switch.' . bin2hex(random_bytes(3))));
    }

    public function test_registration_switch_is_on_in_new_databases(): void
    {
        $this->assertTrue(feature_on('auth.registration'));
    }
}
