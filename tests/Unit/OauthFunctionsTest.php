<?php
/**
 * IQSkool — Unit tests for includes/oauth_functions.php: only configured providers are offered (the local mock never
 * outside APP_ENV=local), the single callback URL, base64url, DER lengths and RSA keys for ID-token checks, signed
 * mock codes, and the account rules: who may sign in, when a social profile may attach to an existing account
 * (verified email only, never staff), and that the last way to sign in can't be unlinked.
 * ID-token verification itself: tests/Feature/OauthIdTokenTest.php. Step 0.7 · docs/auth-guide.md §5
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class OauthFunctionsTest extends TestCase
{
    public function test_only_configured_providers_and_never_the_mock_outside_local(): void
    {
        foreach (oauth_providers() as $code => $p) {
            $this->assertNotSame('devmock', $code, 'the mock provider only exists with APP_ENV=local');
            $this->assertNotSame('', $p['client_id']);
            $this->assertNotSame('', $p['client_secret']);
        }
        foreach ((array) config('auth.providers') as $code => $p) {
            if ($code !== 'devmock' && ($p['client_id'] === '' || $p['client_secret'] === '')) {
                $this->assertArrayNotHasKey($code, oauth_providers(), "$code without keys is not offered");
            }
        }
    }

    public function test_one_callback_url_without_query(): void
    {
        $uri = oauth_redirect_uri('google');
        $this->assertStringEndsWith('/auth/oauth/callback', $uri);
        $this->assertSame($uri, oauth_redirect_uri('linkedin'), 'the same URL is registered with every provider');
        $this->assertStringNotContainsString('?', $uri);
    }

    public function test_base64url_round_trip(): void
    {
        foreach (["\xff\xfe\xfd", random_bytes(33), '', 'any carnal pleas'] as $bin) {
            $enc = oauth_b64url($bin);
            $this->assertDoesNotMatchRegularExpression('/[+\/=]/', $enc);
            $this->assertSame($bin, oauth_b64url_decode($enc));
        }
    }

    public function test_der_lengths_and_rsa_key(): void
    {
        $this->assertSame("\x05", oauth_der_len(5));
        $this->assertSame("\x7f", oauth_der_len(127));
        $this->assertSame("\x81\x80", oauth_der_len(128));
        $this->assertSame("\x82\x01\x0f", oauth_der_len(271));
        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $rsa = openssl_pkey_get_details($key)['rsa'];
        $pem = oauth_rsa_pem($rsa['n'], $rsa['e']);   // raw big-endian bytes, as decoded from the JWKS
        $pub = openssl_pkey_get_public($pem);
        $this->assertNotFalse($pub, 'a JWK becomes a usable public key');
        $this->assertSame(ltrim($rsa['n'], "\0"), ltrim(openssl_pkey_get_details($pub)['rsa']['n'], "\0"), 'same modulus');
        openssl_sign('data', $sig, $key, OPENSSL_ALGO_SHA256);
        $this->assertSame(1, openssl_verify('data', $sig, $pub, OPENSSL_ALGO_SHA256), 'verifies a real signature');
    }

    public function test_mock_codes_are_signed_and_refused_outside_local(): void
    {
        $code = oauth_devmock_code('Ada@Example.com', 'Ada', true);
        [$payload, $sig] = explode('.', $code);
        $this->assertSame(oauth_b64url(hash_hmac('sha256', $payload, auth_secret_key(), true)), $sig);
        $data = json_decode((string) oauth_b64url_decode($payload), true);
        $this->assertSame('ada@example.com', $data['email'], 'emails are lower-cased');
        $this->assertLessThanOrEqual(time() + 120, $data['exp'], 'codes live two minutes');
        $this->expectException(\RuntimeException::class);
        oauth_devmock_profile($code);
    }

    public function test_who_may_sign_in(): void
    {
        $this->assertSame('unavailable', oauth_login_allowed(null)['reason']);
        $this->assertSame('unavailable', oauth_login_allowed(['status' => 'locked'])['reason']);
        $this->assertSame('unavailable', oauth_login_allowed(['status' => 'deleted'])['reason']);
        $this->assertSame('awaiting_consent', oauth_login_allowed(['status' => 'pending_consent'])['reason']);
        $this->assertSame('unverified', oauth_login_allowed(['status' => 'pending_verification'])['reason']);
        $this->assertSame('login', oauth_login_allowed(['status' => 'active', 'id' => 'x'])['action']);
    }

    private function profile(array $over): array
    {
        return $over + ['provider' => 'google', 'subject' => 'unit-' . bin2hex(random_bytes(6)), 'email' => '', 'email_verified' => true, 'name' => 'Unit'];
    }

    public function test_resolve_rules(): void
    {
        if (!db_available()) {
            $this->markTestSkipped('Database not available');
        }
        $this->assertSame('profile', oauth_resolve($this->profile(['subject' => '']))['reason']);
        $this->assertSame('no_email', oauth_resolve($this->profile([]))['reason']);
        $this->assertSame('complete', oauth_resolve($this->profile(['email' => 'nobody-' . bin2hex(random_bytes(4)) . '@example.com']))['action'], 'new people finish sign-up');
        $this->assertSame('unverified_match', oauth_resolve($this->profile(['email' => 'parent@demo.iqskool.test', 'email_verified' => false]))['reason'],
            'an unverified provider email never takes over an account');
        $this->assertSame('staff', oauth_resolve($this->profile(['email' => 'admin@demo.iqskool.test']))['reason'], 'staff use password and 2FA');
    }

    public function test_link_resolve_and_unlink(): void
    {
        if (!db_available()) {
            $this->markTestSkipped('Database not available');
        }
        $user = auth_find_user_by_email('parent@demo.iqskool.test');
        $this->assertNotNull($user, 'demo data loaded');
        $p = $this->profile(['provider' => 'linkedin', 'email' => $user['email']]);
        try {
            $this->assertSame('', oauth_link($user['id'], $p));
            $this->assertSame('', oauth_link($user['id'], $p), 'linking twice is fine');
            $this->assertContains('linkedin', array_column(oauth_identities($user['id']), 'provider'));
            $other = auth_find_user_by_email('teacher@demo.iqskool.test');
            $this->assertSame('linked_elsewhere', oauth_link($other['id'], $p));
            $r = oauth_resolve($p);
            $this->assertSame('login', $r['action']);
            $this->assertSame($user['id'], $r['user']['id']);
            $this->assertTrue(oauth_unlink($user['id'], 'linkedin'), 'the password is still there');
            $this->assertNotContains('linkedin', array_column(oauth_identities($user['id']), 'provider'));
        } finally {
            db_exec('DELETE FROM acc_oauth_identities WHERE provider_subject = ?', [$p['subject']]);
        }
        $this->assertSame('staff', oauth_link(auth_find_user_by_email('admin@demo.iqskool.test')['id'], $this->profile([])));
    }
}
