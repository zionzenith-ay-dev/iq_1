<?php
/** IQSkool — Unit tests for includes/bootstrap.php. Environment, config and request ID. */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class BootstrapFunctionsTest extends TestCase
{
    public function test_env_reads_values_and_defaults(): void
    {
        putenv('IQS_TEST_VALUE=hello');
        $this->assertSame('hello', env('IQS_TEST_VALUE'));
        putenv('IQS_TEST_VALUE=');
        $this->assertSame('fallback', env('IQS_TEST_VALUE', 'fallback'));
        $this->assertSame('fallback', env('IQS_NEVER_SET_' . bin2hex(random_bytes(4)), 'fallback'));
    }

    public function test_load_env_never_overrides_real_environment(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'env');
        file_put_contents($file, "# comment\nIQS_T_A=\"from file\"\nIQS_T_B=from-file\nnot a pair\n");
        putenv('IQS_T_B=real');
        load_env($file);
        $this->assertSame('from file', env('IQS_T_A'));
        $this->assertSame('real', env('IQS_T_B'));
        unlink($file);
        putenv('IQS_T_A');
        putenv('IQS_T_B');
    }

    public function test_config_dot_notation_and_defaults(): void
    {
        $this->assertSame('Africa/Lagos', config('app.timezone'));
        $this->assertSame('dflt', config('app.no.such.key', 'dflt'));
        $this->assertNull(config('no_such_file.key'));
        $this->assertIsArray(config('bands'));
    }

    public function test_request_id_is_stable_within_a_request(): void
    {
        $this->assertSame(request_id(), request_id());
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9-]{8,}$/', request_id());
    }
}
