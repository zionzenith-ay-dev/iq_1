<?php
/**
 * IQSkool — EdNet course content and certificate signing (no database needed):
 * every published course has outcomes and lessons with key points, an activity, a reflection and a three-question
 * check whose answer index is valid and explained; certificate signatures verify and detect tampering.
 * Step 2.4 · content/ednet/cpd/ · includes/ednet_credentials_functions.php
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CoursesAndCredentialsTest extends TestCase
{
    /** @return iterable<string, array{array}> */
    public static function courses(): iterable
    {
        foreach (glob(dirname(__DIR__, 2) . '/content/ednet/cpd/*/course.json') as $f) {
            $c = json_decode((string) file_get_contents($f), true);
            yield $c['slug'] => [$c];
        }
    }

    #[DataProvider('courses')]
    public function test_course_content_is_complete(array $c): void
    {
        $this->assertContains($c['audience'], \CPD_AUDIENCES);
        $this->assertGreaterThan(0, $c['hours']);
        if ($c['status'] !== 'published') {
            $this->assertSame([], $c['modules']);
            return;
        }
        $this->assertGreaterThanOrEqual(3, count($c['outcomes']));
        $this->assertGreaterThanOrEqual(3, count($c['modules']));
        foreach ($c['modules'] as $m) {
            $this->assertNotSame('', $m['title']);
            $this->assertGreaterThanOrEqual(3, count($m['key_points']), $m['title']);
            $this->assertNotSame('', $m['activity']);
            $this->assertNotSame('', $m['reflection']);
            $this->assertCount(3, $m['quiz'], $m['title']);
            foreach ($m['quiz'] as $q) {
                $this->assertArrayHasKey($q['answer'], $q['options'], $q['q']);
                $this->assertNotSame('', $q['why']);
            }
        }
    }

    public function test_certificate_signature_verifies_and_detects_tampering(): void
    {
        $payload = ['type' => 'IQSkoolCertificate', 'code' => 'IQS-ABCD-EFGH', 'holder' => 'Ada', 'details' => ['course' => 'Test']];
        $sig = sodium_crypto_sign_detached(cred_canonical($payload), sodium_crypto_sign_secretkey(cred_keypair()));
        $pk = sodium_crypto_sign_publickey(cred_keypair());
        $this->assertTrue(sodium_crypto_sign_verify_detached($sig, cred_canonical($payload), $pk));
        $payload['holder'] = 'Someone else';
        $this->assertFalse(sodium_crypto_sign_verify_detached($sig, cred_canonical($payload), $pk));
    }

    public function test_canonical_json_ignores_key_order(): void
    {
        $this->assertSame(cred_canonical(['b' => 1, 'a' => 2]), cred_canonical(['a' => 2, 'b' => 1]));
        // Nested objects too (MySQL's JSON type reorders keys); lists keep their order.
        $this->assertSame(cred_canonical(['d' => ['y' => 1, 'x' => [3, 1]], 'a' => 2]), cred_canonical(['a' => 2, 'd' => ['x' => [3, 1], 'y' => 1]]));
        $this->assertSame('{"a":2,"d":{"y":1,"x":[3,1]}}', cred_canonical(['d' => ['y' => 1, 'x' => [3, 1]], 'a' => 2], true));
    }
}
