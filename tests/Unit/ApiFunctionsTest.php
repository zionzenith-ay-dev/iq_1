<?php
/**
 * IQSkool — Unit tests for includes/api_functions.php: token scopes and limits, and (with a database) creating a token
 * that resolves to its owner, is stored only as a hash, and stops working once revoked; children can't have tokens.
 * Step 2.6 · docs/API.md §3
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class ApiFunctionsTest extends TestCase
{
    public function test_scopes_and_limits(): void
    {
        $this->assertSame(['profile:read', 'children:read', 'progress:read', 'notifications:read', 'billing:read'], API_TOKEN_SCOPES, 'read-only scopes only');
        $this->assertSame([30, 90, 365], API_TOKEN_DAYS);
        $lang = require dirname(__DIR__, 2) . '/lang/en/account.php';
        $this->assertSame(API_TOKEN_SCOPES, array_keys($lang['scopes']));
        $this->assertNull(api_token_resolve('not-a-token'));
        $this->assertNull(api_token_resolve('iqs_short'));
    }

    public function test_create_resolve_revoke(): void
    {
        if (!db_available()) {
            $this->markTestSkipped('database not available');
        }
        $u = db_one("SELECT id, display_name AS name, email FROM acc_users WHERE role_primary = 'guardian' AND status = 'active' LIMIT 1");
        if ($u === null) {
            $this->markTestSkipped('no active adult');
        }
        $user = $u + ['is_child' => false];
        $this->assertFalse(api_token_create(['id' => $u['id'], 'is_child' => true], 'Kid', ['profile:read'], 30)['ok'], 'never for children');
        $this->assertFalse(api_token_create($user, 'x', ['profile:read'], 30)['ok'], 'name too short');
        $this->assertFalse(api_token_create($user, 'Script', ['admin:write'], 30)['ok'], 'unknown scopes are dropped, leaving none');
        $this->assertFalse(api_token_create($user, 'Script', ['profile:read'], 7)['ok'], 'only 30, 90 or 365 days');
        $r = api_token_create($user, 'Unit test', ['notifications:read'], 30);
        $this->assertTrue($r['ok']);
        $this->assertMatchesRegularExpression('/^iqs_[A-Za-z0-9]{40}$/', $r['token']);
        $row = db_one('SELECT prefix, token_hash FROM acc_api_tokens WHERE id = ?', [$r['id']]);
        $this->assertSame(substr($r['token'], 0, 8), $row['prefix']);
        $this->assertSame(hash('sha256', $r['token'], true), $row['token_hash'], 'only the hash is stored');
        $p = api_token_resolve($r['token']);
        $this->assertSame($u['id'], $p['user']['id']);
        $this->assertSame(['notifications:read'], $p['scopes']);
        $this->assertTrue(api_token_revoke($user, $r['id']));
        $this->assertNull(api_token_resolve($r['token']), 'revoked tokens stop working at once');
        $this->assertFalse(api_token_revoke($user, $r['id']));
    }
}
