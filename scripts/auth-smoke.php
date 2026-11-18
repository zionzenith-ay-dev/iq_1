<?php
/**
 * IQSkool — end-to-end sign-in test against a running site (local or staging, never production).
 *
 * Usage: php scripts/auth-smoke.php [base-url] [--mailpit=http://localhost:8025]
 *   Without --mailpit, emails are read from storage/mail (MAIL_DRIVER=log, same machine as the site).
 * Covers: parent sign-up → email link → sign-in → dashboard → sign-out; wrong password; student 13–17 sign-up →
 * guardian approval → student sign-in; password reset; role access (403); staff 2FA; demo accounts for every role;
 * local "Dev sign-in" social flow. Needs: php scripts/db-seed.php --demo and auth.registration switched on.
 * Spec: docs/auth-guide.md · docs/qa-guide.md
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

if (config('app.env') === 'production') {
    fwrite(STDERR, "Refusing to run against production settings.\n");
    exit(1);
}
$args = array_values(array_filter(array_slice($argv, 1), fn ($a) => !str_starts_with($a, '--')));
$base = rtrim($args[0] ?? (string) config('app.url'), '/');
$mailpit = null;
foreach ($argv as $a) {
    if (str_starts_with($a, '--mailpit=')) {
        $mailpit = rtrim(substr($a, 10), '/');
    }
}
$fails = 0;
$jar = tempnam(sys_get_temp_dir(), 'iqs');

function http(string $method, string $url, array $form = []): array
{
    global $jar;
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_COOKIEJAR => $jar, CURLOPT_COOKIEFILE => $jar, CURLOPT_TIMEOUT => 20]);
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($form));
    }
    $res = (string) curl_exec($ch);
    $size = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    $headers = substr($res, 0, $size);
    preg_match('/^Location: (.*)$/mi', $headers, $m);
    return ['status' => $status, 'location' => isset($m[1]) ? trim($m[1]) : null, 'body' => substr($res, $size)];
}

function get(string $path): array { global $base; return http('GET', str_starts_with($path, 'http') ? $path : $base . $path); }

/** GET a page, take its CSRF token, POST the form; follow one redirect when asked. */
function submit(string $page, string $action, array $fields): array
{
    global $base;
    $html = get($page)['body'];
    preg_match('/name="_csrf" value="([^"]+)"/', $html, $m);
    return http('POST', $base . $action, $fields + ['_csrf' => $m[1] ?? '']);
}

function check(string $label, bool $ok, string $detail = ''): void
{
    global $fails;
    echo ($ok ? "  ok    " : "  FAIL  ") . $label . ($ok || $detail === '' ? '' : "  ($detail)") . "\n";
    $fails += $ok ? 0 : 1;
}

function fresh_session(): void { global $jar; file_put_contents($jar, ''); }

/** Newest link in the newest email to $to that contains $needle. */
function mail_link(string $to, string $needle): ?string
{
    global $mailpit;
    usleep(300000);
    if ($mailpit !== null) {
        $list = json_decode((string) file_get_contents("$mailpit/api/v1/search?query=" . rawurlencode("to:$to")), true);
        $id = $list['messages'][0]['ID'] ?? null;
        $text = $id ? (string) (json_decode((string) file_get_contents("$mailpit/api/v1/message/$id"), true)['Text'] ?? '') : '';
    } else {
        $files = glob(IQS_ROOT . '/storage/mail/*.eml') ?: [];
        rsort($files);
        $text = '';
        foreach ($files as $f) {
            $raw = (string) file_get_contents($f);
            if (stripos($raw, "To: <$to>") !== false || stripos($raw, "To: $to") !== false) {
                $text = quoted_printable_decode($raw);
                break;
            }
        }
    }
    preg_match_all('#https?://[^\s<>"]+#', $text, $m);
    foreach (array_reverse($m[0]) as $link) {
        if (str_contains($link, $needle)) {
            return rtrim($link, '.>)"');
        }
    }
    return null;
}

function local(string $url): string { return (string) preg_replace('#^https?://[^/]+#', '', $url); }

$run = bin2hex(random_bytes(3));
$pw = 'Plantain and eggs at 7am';
echo "IQSkool auth smoke test against $base (run $run)\n";

// 1. Parent registers, verifies email, signs in, sees the parent dashboard, signs out
echo "Parent sign-up\n";
$parent = "parent.$run@example.test";
$r = submit('/register', '/handlers/register', ['role' => 'parent', 'name' => 'Ngozi Test', 'email' => $parent,
    'password' => $pw, 'password_confirm' => $pw, 'terms' => '1']);
check('register redirects to check-inbox', $r['status'] === 303 && str_contains((string) $r['location'], '/verify-email'), (string) $r['location']);
$r = submit('/login', '/handlers/login', ['email' => $parent, 'password' => $pw]);
check('unverified account cannot sign in', $r['location'] === '/login');
$link = mail_link($parent, '/verify-email?token=');
check('verification email sent', $link !== null);
$r = get(local((string) $link));
check('verification link works', $r['location'] === '/login');
check('verification link is single use', get(local((string) $link))['location'] === '/verify-email');
$r = submit('/login', '/handlers/login', ['email' => $parent, 'password' => 'wrong password here']);
check('wrong password rejected', $r['location'] === '/login');
$r = submit('/login', '/handlers/login', ['email' => $parent, 'password' => $pw]);
check('sign-in goes to /parent', $r['location'] === '/parent', (string) $r['location']);
$r = get('/parent');
check('parent dashboard renders with sidebar', $r['status'] === 200 && str_contains($r['body'], 'class="sidebar"'), (string) $r['status']);
check('learner dashboard forbidden for parent', get('/learn')['status'] === 403);
check('admin forbidden for parent', get('/admin')['status'] === 403);
check('account pages open for every role', get('/account/security')['status'] === 200);
$html = get('/parent')['body'];
preg_match('/name="_csrf" value="([^"]+)"/', $html, $m);
$r = http('POST', "$base/handlers/logout", ['_csrf' => $m[1] ?? '']);
check('sign-out', $r['location'] === '/login' && get('/parent')['location'] === '/login');

// 2. Student 13–17 registers; guardian approves by email; student signs in
echo "Student sign-up with guardian approval\n";
fresh_session();
$student = "student.$run@example.test";
$guardian = "guardian.$run@example.test";
$year = (int) gmdate('Y') - 15;
$r = submit('/register', '/handlers/register', ['role' => 'student', 'name' => 'Tobi Test', 'email' => $student, 'birth_year' => $year,
    'birth_month' => 1, 'guardian_email' => $guardian, 'password' => $pw, 'password_confirm' => $pw, 'terms' => '1']);
check('student register accepted', str_contains((string) $r['location'], '/verify-email'), (string) $r['location']);
$r = submit('/register', '/handlers/register', ['role' => 'student', 'name' => 'Too Young', 'email' => "young.$run@example.test",
    'birth_year' => (int) gmdate('Y') - 10, 'birth_month' => 1, 'password' => $pw, 'password_confirm' => $pw, 'terms' => '1']);
check('under-13 self sign-up refused', str_starts_with((string) $r['location'], '/register'));
get(local((string) mail_link($student, '/verify-email?token=')));
$r = submit('/login', '/handlers/login', ['email' => $student, 'password' => $pw]);
check('student waits for guardian approval', $r['location'] === '/login');
$consent = mail_link($guardian, '/parent-consent?token=');
check('guardian consent email sent', $consent !== null);
$cpage = local((string) $consent);
$r = submit($cpage, '/handlers/parent-consent', ['token' => substr($cpage, strpos($cpage, '=') + 1), 'name' => 'Guardian Test', 'password' => $pw, 'consent' => '1']);
check('guardian approves and lands on /parent', $r['location'] === '/parent', (string) $r['location']);
check('guardian sees parent dashboard', get('/parent')['status'] === 200);
fresh_session();
$r = submit('/login', '/handlers/login', ['email' => $student, 'password' => $pw]);
check('approved student signs in to /learn', $r['location'] === '/learn', (string) $r['location']);
check('student cannot open account billing (adults only)', get('/account/billing')['status'] === 403);

// 3. Password reset
echo "Password reset\n";
fresh_session();
submit('/forgot-password', '/handlers/forgot-password', ['email' => $parent]);
$reset = mail_link($parent, '/reset-password?token=');
check('reset email sent', $reset !== null);
$rpage = local((string) $reset);
$new = 'Suya by the lagoon at dusk';
$r = submit($rpage, '/handlers/reset-password', ['token' => substr($rpage, strpos($rpage, '=') + 1), 'password' => $new, 'password_confirm' => $new]);
check('reset accepted', $r['location'] === '/login');
check('old password no longer works', submit('/login', '/handlers/login', ['email' => $parent, 'password' => $pw])['location'] === '/login');
check('new password works', submit('/login', '/handlers/login', ['email' => $parent, 'password' => $new])['location'] === '/parent');

// 4. Demo accounts for every role (password IQSkool-Demo-2026); staff need 2FA
echo "Demo accounts per role\n";
$demo = ['learner' => '/learn', 'parent' => '/parent', 'teacher' => '/teach', 'tutor' => '/tutor', 'school' => '/school', 'club' => '/school',
         'judge' => '/judge', 'sponsor' => '/sponsor', 'author' => '/author'];
foreach ($demo as $who => $home) {
    fresh_session();
    $r = submit('/login', '/handlers/login', ['email' => "$who@demo.iqskool.test", 'password' => 'IQSkool-Demo-2026']);
    $ok = $r['location'] === $home && get($home)['status'] === 200;
    check("$who@demo → $home", $ok, (string) $r['location']);
}
$staff = ['admin' => '/admin', 'gamemgr' => '/game-manager', 'exammgr' => '/exam-manager', 'safeguarding' => '/safeguarding',
          'support' => '/support', 'finance' => '/finance'];
$localSite = config('app.env') === 'local';   // 2FA codes are computed from the database, so only on local stacks
foreach ($staff as $who => $home) {
    fresh_session();
    $r = submit('/login', '/handlers/login', ['email' => "$who@demo.iqskool.test", 'password' => 'IQSkool-Demo-2026']);
    check("$who@demo must pass 2FA", str_starts_with((string) $r['location'], '/2fa'), (string) $r['location']);
    check("$who@demo blocked from $home before 2FA", get($home)['location'] === '/2fa');
    if (!$localSite) {
        continue;
    }
    $user = auth_find_user_by_email("$who@demo.iqskool.test");
    $factor = auth_mfa_factor($user['id']);
    if ($factor === null) {
        $html = get('/2fa?setup=1')['body'];
        preg_match('/class="code-box">([A-Z2-7 ]+)</', $html, $m);
        $secret = str_replace(' ', '', $m[1] ?? '');
    } else {
        $secret = (string) auth_decrypt((string) $factor['secret_enc']);
        // Codes are single use: if this step's code was already used (an earlier run), wait for the next one.
        if ($factor['last_used_at'] !== null && intdiv(time(), 30) <= intdiv((int) strtotime($factor['last_used_at'] . ' UTC'), 30)) {
            sleep(30 - time() % 30 + 1);
        }
    }
    $r = submit('/2fa', '/handlers/two-factor', ['code' => totp_code($secret)]);
    check("$who@demo passes 2FA → $home", $r['location'] === $home && get($home)['status'] === 200, (string) $r['location']);
}

// 5. Teacher with two roles can switch dashboards
echo "Role switcher\n";
fresh_session();
submit('/login', '/handlers/login', ['email' => 'teacher@demo.iqskool.test', 'password' => 'IQSkool-Demo-2026']);
$r = submit('/teach', '/handlers/switch-role', ['role' => 'parent']);
check('teacher switches to parent dashboard', $r['location'] === '/parent' && get('/parent')['status'] === 200, (string) $r['location']);

// 6. Social sign-in through the local Dev provider
if (isset(oauth_providers()['devmock'])) {
    echo "Social sign-in (Dev provider)\n";
    fresh_session();
    $r = get('/auth/oauth?provider=devmock&intent=register');
    preg_match('/state=([^&]+)/', (string) $r['location'], $m);
    $social = "social.$run@example.test";
    $r = get('/dev/oauth?state=' . ($m[1] ?? '') . '&email=' . rawurlencode($social) . '&name=Social+Parent&verified=1');
    $r = get((string) $r['location']);
    check('new social user asked to finish sign-up', $r['location'] === '/auth/social-complete', (string) $r['location']);
    $r = submit('/auth/social-complete', '/handlers/social-complete', ['name' => 'Social Parent', 'role' => 'parent', 'terms' => '1']);
    check('social sign-up signs in to /parent', $r['location'] === '/parent', (string) $r['location']);
    fresh_session();
    $r = get('/auth/oauth?provider=devmock&intent=login');
    preg_match('/state=([^&]+)/', (string) $r['location'], $m);
    $r = get((string) get('/dev/oauth?state=' . ($m[1] ?? '') . '&email=' . rawurlencode($social) . '&name=Social+Parent&verified=1')['location']);
    check('returning social user signs straight in', $r['location'] === '/parent', (string) $r['location']);
    fresh_session();
    $r = get('/auth/oauth/callback?provider=devmock&code=x&state=forged');
    check('forged state rejected', $r['location'] === '/login');
}

// 7. Child PIN / picture sign-in on a trusted device (step 0.7b)
echo "Child sign-in\n";
fresh_session();
submit('/login', '/handlers/login', ['email' => 'parent@demo.iqskool.test', 'password' => 'IQSkool-Demo-2026']);
$r = submit('/children/add', '/handlers/add-child', ['name' => 'Kid', 'birth_year' => (int) gmdate('Y') - 7, 'birth_month' => 1,
    'method' => 'pin', 'pin' => '1234', 'consent' => '1']);
check('easy PIN refused', $r['location'] === '/children/add');
$r = submit('/children/add', '/handlers/add-child', ['name' => "Kid$run", 'birth_year' => (int) gmdate('Y') - 7, 'birth_month' => 1,
    'method' => 'pin', 'pin' => '4739', 'consent' => '1']);
check('parent adds a child with a PIN', in_array($r['location'], ['/parent/devices', '/parent/children'], true), (string) $r['location']);
check('child-login refused on an untrusted device', !str_contains(get('/child-login')['body'], 'profile-card"'));
submit('/parent/devices', '/handlers/trust-device', ['label' => 'Smoke test device']);
$html = get('/child-login')['body'];
preg_match('#href="/child-login\?child=([0-9a-f-]+)"><span[^>]*>[^<]*</span>Kid' . $run . '#u', $html, $m);
check('trusted device shows the child', isset($m[1]));
$kid = $m[1] ?? '';
preg_match('#href="/child-login\?child=([0-9a-f-]+)"><span[^>]*>[^<]*</span>Ada<#u', $html, $ma);
$html = get('/parent')['body'];
preg_match('/name="_csrf" value="([^"]+)"/', $html, $cm);
http('POST', "$base/handlers/logout", ['_csrf' => $cm[1] ?? '']);
$r = submit("/child-login?child=$kid", '/handlers/child-login', ['child' => $kid, 'pin' => '0000']);
check('wrong PIN rejected', str_starts_with((string) $r['location'], '/child-login'));
$r = submit("/child-login?child=$kid", '/handlers/child-login', ['child' => $kid, 'pin' => '4739']);
check('right PIN opens /learn', $r['location'] === '/learn' && get('/learn')['status'] === 200, (string) $r['location']);
check('child cannot open parent pages', get('/parent')['status'] === 403);
check('child cannot open adult-only account pages', get('/account/billing')['status'] === 403);
$html = get('/learn')['body'];
preg_match('/name="_csrf" value="([^"]+)"/', $html, $cm);
check('child sign-out returns to child sign-in', http('POST', "$base/handlers/logout", ['_csrf' => $cm[1] ?? ''])['location'] === '/child-login');
if (isset($ma[1])) {
    $r = submit("/child-login?child={$ma[1]}", '/handlers/child-login', ['child' => $ma[1], 'pic1' => 'lion', 'pic2' => 'moon', 'pic3' => 'star', 'pic4' => 'ball']);
    check('Ada (demo) signs in with pictures', $r['location'] === '/learn', (string) $r['location']);
}

// 8. Link and unlink a social sign-in from /account/security
if (isset(oauth_providers()['devmock'])) {
    echo "Link a social account\n";
    fresh_session();
    submit('/login', '/handlers/login', ['email' => 'tutor@demo.iqskool.test', 'password' => 'IQSkool-Demo-2026']);
    $r = get('/auth/oauth?provider=devmock&intent=link');
    preg_match('/state=([^&]+)/', (string) $r['location'], $m);
    $r = get((string) get('/dev/oauth?state=' . ($m[1] ?? '') . '&email=' . rawurlencode("tutor.link.$run@example.test") . '&name=Tutor&verified=1')['location']);
    check('link returns to security page', $r['location'] === '/account/security', (string) $r['location']);
    check('linked provider listed', str_contains(get('/account/security')['body'], 'tutor.link.' . $run));
    $r = submit('/account/security', '/handlers/social-unlink', ['provider' => 'devmock']);
    check('unlink works (account has a password)', $r['location'] === '/account/security' && !str_contains(get('/account/security')['body'], 'tutor.link.' . $run));
}

@unlink($jar);
echo $fails === 0 ? "All auth checks passed.\n" : "$fails auth check(s) failed.\n";
exit($fails === 0 ? 0 : 1);
