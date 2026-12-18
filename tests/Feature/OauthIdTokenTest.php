<?php
/**
 * IQSkool — OpenID Connect ID-token verification (Google / LinkedIn path) with a locally generated RSA key:
 * valid token accepted; wrong nonce, audience, issuer, expiry or a tampered payload rejected.
 * Step 0.7 · docs/auth-guide.md §7
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature;

use PHPUnit\Framework\TestCase;

final class OauthIdTokenTest extends TestCase
{
    private static $key;
    private static string $cache;

    public static function setUpBeforeClass(): void
    {
        self::$key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $d = openssl_pkey_get_details(self::$key);
        $b64 = fn (string $s): string => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
        self::$cache = IQS_ROOT . '/storage/cache/jwks-google.json';
        @mkdir(dirname(self::$cache), 0775, true);
        file_put_contents(self::$cache, json_encode(['keys' => [['kid' => 'test-kid', 'kty' => 'RSA', 'alg' => 'RS256',
            'n' => $b64($d['rsa']['n']), 'e' => $b64($d['rsa']['e'])]]]));
    }

    public static function tearDownAfterClass(): void
    {
        @unlink(self::$cache);
    }

    private function token(array $override = [], bool $tamper = false): string
    {
        $b64 = fn (string $s): string => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
        $claims = array_merge(['iss' => 'https://accounts.google.com', 'aud' => (string) config('auth.providers.google.client_id'),
            'sub' => '1234567890', 'email' => 'ada@example.com', 'email_verified' => true, 'nonce' => 'n-123',
            'iat' => time(), 'exp' => time() + 600], $override);
        $h = $b64(json_encode(['alg' => 'RS256', 'kid' => 'test-kid', 'typ' => 'JWT']));
        $c = $b64(json_encode($claims));
        openssl_sign("$h.$c", $sig, self::$key, OPENSSL_ALGO_SHA256);
        if ($tamper) {
            $c = $b64(json_encode(['sub' => 'attacker'] + $claims));
        }
        return "$h.$c." . $b64($sig);
    }

    public function test_valid_token_is_accepted(): void
    {
        $claims = oauth_verify_id_token('google', $this->token(), 'n-123');
        $this->assertSame('1234567890', $claims['sub']);
        $this->assertSame('ada@example.com', $claims['email']);
    }

    /** @return iterable<string, array{array, bool, string}> */
    public static function bad(): iterable
    {
        yield 'wrong nonce' => [[], false, 'other-nonce'];
        yield 'wrong audience' => [['aud' => 'someone-else'], false, 'n-123'];
        yield 'wrong issuer' => [['iss' => 'https://evil.example'], false, 'n-123'];
        yield 'expired' => [['exp' => time() - 3600], false, 'n-123'];
        yield 'tampered payload' => [[], true, 'n-123'];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('bad')]
    public function test_bad_tokens_are_rejected(array $override, bool $tamper, string $nonce): void
    {
        $this->expectException(\RuntimeException::class);
        oauth_verify_id_token('google', $this->token($override, $tamper), $nonce);
    }
}
