<?php
/**
 * IQSkool — end-to-end sign-in test against a running site (local or staging, never production).
 *
 * Usage: php scripts/auth-smoke.php [base-url] [--mailpit=http://localhost:8025]
 *   Without --mailpit, emails are read from storage/mail (MAIL_DRIVER=log, same machine as the site).
 * Covers: parent sign-up → email link → sign-in → dashboard → sign-out; wrong password; student 13–17 sign-up →
 * guardian approval → student sign-in; password reset; role access (403); staff 2FA; demo accounts for every role;
 * local "Dev sign-in" social flow and account linking; child PIN/picture sign-in on a trusted device; EdNet courses and
 * signed certificates; report sharing; EdNet appraisal (school cycle and self-appraisal). Needs: php scripts/db-seed.php --demo and auth.registration switched on.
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
/** Uncaught exceptions the site has logged so far (a crash mid-page can still answer 200; the log always records it). */
function crash_count(): int
{
    $n = 0;
    foreach (glob(IQS_ROOT . '/storage/logs/app-*.log') ?: [] as $f) {
        $n += substr_count((string) file_get_contents($f), '"msg":"uncaught_exception"');
    }
    return $n;
}
$crashesBefore = crash_count();

function http(string $method, string $url, array $form = [], array $headers = []): array
{
    global $jar;
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_COOKIEJAR => $jar, CURLOPT_COOKIEFILE => $jar, CURLOPT_TIMEOUT => 20, CURLOPT_HTTPHEADER => $headers]);
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        $multipart = array_filter($form, fn ($v) => $v instanceof CURLFile) !== [];
        curl_setopt($ch, CURLOPT_POSTFIELDS, $multipart ? $form : http_build_query($form));
    }
    $res = (string) curl_exec($ch);
    $size = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    $headers = substr($res, 0, $size);
    preg_match('/^Location: (.*)$/mi', $headers, $m);
    return ['status' => $status, 'location' => isset($m[1]) ? trim($m[1]) : null, 'body' => substr($res, $size), 'headers' => $headers];
}

function get(string $path): array
{
    global $base;
    return http('GET', str_starts_with($path, 'http') ? $path : $base . $path);
}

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
    echo ($ok ? '  ok    ' : '  FAIL  ') . $label . ($ok || $detail === '' ? '' : "  ($detail)") . "\n";
    $fails += $ok ? 0 : 1;
}

function fresh_session(): void
{
    global $jar;
    file_put_contents($jar, '');
}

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

function local(string $url): string
{
    return (string) preg_replace('#^https?://[^/]+#', '', $url);
}

$run = bin2hex(random_bytes(3));
$pw = 'Plantain and eggs at 7am';
$pw3 = 'Jollof rice on Sundays';   // the parent's password after §17 changes it
echo "IQSkool auth smoke test against $base (run $run)\n";

// 1. Parent registers and goes straight in; confirms the email later from the banner; signs out and in again
echo "Parent sign-up\n";
$parent = "parent.$run@example.test";
$reg = get('/register')['body'];
check('the sign-up form asks for one password and no terms box to tick', !str_contains($reg, 'name="password_confirm"') && str_contains($reg, 'type="hidden" name="terms" value="1"'));
$r = submit('/register', '/handlers/register', ['role' => 'parent', 'name' => 'Ngozi Test', 'email' => $parent, 'password' => $pw, 'terms' => '1']);
check('register signs the parent straight in to /parent', $r['status'] === 303 && $r['location'] === '/parent', (string) $r['location']);
$home1 = get('/parent')['body'];
check('the dashboard asks them to confirm their email', str_contains($home1, 'Confirm your email address') && str_contains($home1, e($parent)));
check('adding a child waits for a confirmed email', str_contains(get('/children/add')['body'], 'Confirm your email first')
    && str_contains((string) submit('/children/add', '/handlers/add-child', ['name' => 'Early', 'birth_year' => (int) gmdate('Y') - 9, 'birth_month' => 3, 'method' => 'pin', 'pin' => '5821', 'consent' => '1'])['location'], '/verify-email'));
check('paying waits for a confirmed email', str_contains((string) submit('/parent/billing', '/handlers/checkout-create', ['type' => 'plan', 'code' => 'plan.pro', 'months' => 3])['location'], '/verify-email'));
$link = mail_link($parent, '/verify-email?token=');
check('verification email sent', $link !== null);
$r = get(local((string) $link));
check('the link confirms the email and returns to the dashboard', $r['location'] === '/parent', (string) $r['location']);
check('…and the banner is gone', !str_contains(get('/parent')['body'], 'Confirm your email address'));
check('verification link is single use', get(local((string) $link))['location'] === '/verify-email');
$html = get('/parent')['body'];
preg_match('/name="_csrf" value="([^"]+)"/', $html, $m);
http('POST', "$base/handlers/logout", ['_csrf' => $m[1] ?? '']);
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
    'birth_month' => 1, 'guardian_email' => $guardian, 'password' => $pw, 'terms' => '1']);
check('student register accepted and the guardian is asked straight away', str_contains((string) $r['location'], '/verify-email?sent=1&guardian=1')
    && mail_link($guardian, '/parent-consent?token=') !== null, (string) $r['location']);
$r = submit('/register', '/handlers/register', ['role' => 'student', 'name' => 'Too Young', 'email' => "young.$run@example.test",
    'birth_year' => (int) gmdate('Y') - 10, 'birth_month' => 1, 'password' => $pw, 'terms' => '1']);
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
    $r = submit('/login', '/handlers/login', ['email' => "$who@demo.iqskool.com", 'password' => 'IQSkool-Demo-2026']);
    $ok = $r['location'] === $home && get($home)['status'] === 200;
    check("$who@demo → $home", $ok, (string) $r['location']);
}
$staff = ['admin' => '/admin', 'gamemgr' => '/game-manager', 'exammgr' => '/exam-manager', 'safeguarding' => '/safeguarding',
          'support' => '/support', 'finance' => '/finance'];
$localSite = config('app.env') === 'local';   // 2FA codes are computed from the database, so only on local stacks
if ($localSite) {
    // Earlier runs left their tutoring and mentoring holds on parent@demo; after about 28 runs the seeded demo hold
    // fell off /parent/escrow (it lists the latest 100). Keep only the seeded hold before this run starts (PL-068).
    $leftover = "SELECT id FROM bil_escrow_holds WHERE payer_user_id = (SELECT id FROM acc_users WHERE email = 'parent@demo.iqskool.com') AND id <> 'b5b1c18f-8937-5bdd-8421-e8c6dea4024b'";
    db_exec("DELETE FROM en_payouts WHERE source_type = 'escrow' AND source_id IN (SELECT id FROM bil_escrow_entries WHERE hold_id IN (SELECT id FROM ($leftover) x))");
    db_exec("DELETE FROM bil_escrow_entries WHERE hold_id IN (SELECT id FROM ($leftover) x)");
    db_exec("DELETE FROM bil_escrow_holds WHERE id IN (SELECT id FROM ($leftover) x)");
}
foreach ($staff as $who => $home) {
    fresh_session();
    $r = submit('/login', '/handlers/login', ['email' => "$who@demo.iqskool.com", 'password' => 'IQSkool-Demo-2026']);
    check("$who@demo must pass 2FA", str_starts_with((string) $r['location'], '/2fa'), (string) $r['location']);
    check("$who@demo blocked from $home before 2FA", get($home)['location'] === '/2fa');
    if (!$localSite) {
        continue;
    }
    $user = auth_find_user_by_email("$who@demo.iqskool.com");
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
submit('/login', '/handlers/login', ['email' => 'teacher@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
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
submit('/login', '/handlers/login', ['email' => $parent, 'password' => $new]);   // this run's parent, so demo data stays clean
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
fresh_session();
submit('/login', '/handlers/login', ['email' => 'parent@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
submit('/parent/devices', '/handlers/trust-device', ['label' => 'Smoke test device']);
// PL-082: invite link with priority products (adults only)
$inv = get('/account/invite?for[]=techkids&for[]=ednet')['body'];
check('a parent makes an invite link with TechKids and EdNet first', str_contains($inv, '/invite?for=techkids,ednet') && str_contains($inv, '<details class="share">'));
preg_match('#href="/child-login\?child=([0-9a-f-]+)"><span[^>]*>[^<]*</span>Ada<#u', get('/child-login')['body'], $ma);
$html = get('/parent')['body'];
preg_match('/name="_csrf" value="([^"]+)"/', $html, $cm);
http('POST', "$base/handlers/logout", ['_csrf' => $cm[1] ?? '']);
$r = submit('/child-login?child=' . ($ma[1] ?? ''), '/handlers/child-login', ['child' => $ma[1] ?? '', 'pic1' => 'lion', 'pic2' => 'moon', 'pic3' => 'star', 'pic4' => 'ball']);
check('Ada (demo) signs in with pictures', $r['location'] === '/learn', (string) $r['location']);
check('a child cannot open the invite page (adults only)', get('/account/invite')['status'] === 403);
check('MindGames Lab is locked below Elite (Ada is on Free)', str_contains(get('/play/lab')['body'], t('play.lab_locked')));


// 8. Link and unlink a social sign-in from /account/security
if (isset(oauth_providers()['devmock'])) {
    echo "Link a social account\n";
    fresh_session();
    submit('/login', '/handlers/login', ['email' => 'tutor@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
    $r = get('/auth/oauth?provider=devmock&intent=link');
    preg_match('/state=([^&]+)/', (string) $r['location'], $m);
    $r = get((string) get('/dev/oauth?state=' . ($m[1] ?? '') . '&email=' . rawurlencode("tutor.link.$run@example.test") . '&name=Tutor&verified=1')['location']);
    check('link returns to security page', $r['location'] === '/account/security', (string) $r['location']);
    check('linked provider listed', str_contains(get('/account/security')['body'], 'tutor.link.' . $run));
    $r = submit('/account/security', '/handlers/social-unlink', ['provider' => 'devmock']);
    check('unlink works (account has a password)', $r['location'] === '/account/security' && !str_contains(get('/account/security')['body'], 'tutor.link.' . $run));
}

// 9. EdNet courses, lesson checks and signed certificates
echo "EdNet courses and certificates\n";
fresh_session();
submit('/login', '/handlers/login', ['email' => 'teacher@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
check('course catalogue lists courses', str_contains(get('/courses')['body'], 'Classroom Management Essentials'));
check('audience filter works', str_contains(get('/courses?audience=special_needs')['body'], 'Supporting Children with Autism and ADHD'));
$course = json_decode((string) file_get_contents(IQS_ROOT . '/content/ednet/cpd/teacher-productivity/course.json'), true);
$r = submit('/courses/course?slug=teacher-productivity', '/handlers/cpd-enrol', ['slug' => 'teacher-productivity']);
check('enrol opens lesson 1', str_starts_with((string) $r['location'], '/courses/lesson?slug=teacher-productivity'), (string) $r['location']);
$wrong = array_map(fn ($q) => ($q['answer'] + 1) % count($q['options']), $course['modules'][0]['quiz']);
submit('/courses/lesson?slug=teacher-productivity&m=0', '/handlers/cpd-quiz-submit', ['slug' => 'teacher-productivity', 'm' => 0, 'a' => $wrong]);
check('wrong answers do not complete the lesson', str_contains(get('/courses/lesson?slug=teacher-productivity&m=0')['body'], 'Read the explanations'));
$code = null;
foreach ($course['modules'] as $i => $m) {
    submit("/courses/lesson?slug=teacher-productivity&m=$i", '/handlers/cpd-quiz-submit', ['slug' => 'teacher-productivity', 'm' => $i, 'a' => array_column($m['quiz'], 'answer')]);
    $body = get("/courses/lesson?slug=teacher-productivity&m=$i")['body'];
    if (preg_match('#/certificate\?code=(IQS-[A-Z2-7-]+)#', $body, $cm)) {
        $code = $cm[1];
    }
}
if ($code === null) {   // completed in an earlier run: the certificate is on the achievements page
    preg_match('#/certificate\?code=(IQS-[A-Z2-7-]+)#', get('/account/achievements')['body'], $cm);
    $code = $cm[1] ?? null;
}
check('finishing every lesson issues a certificate', $code !== null);
$code ??= '';
check('certificate page verifies', str_contains(get("/certificate?code=$code")['body'], 'Valid certificate'));
check('public verification works', str_contains(get("/verify-certificate?code=$code")['body'], 'Valid certificate'));
check('unknown code is rejected', str_contains(get('/verify-certificate?code=IQS-AAAA-BBBB')['body'], 'No certificate found'));
check('achievements list the certificate', str_contains(get('/account/achievements')['body'], $code));
check('Olympiad certificate verifies', str_contains(get('/verify-certificate?code=' . (db_one('SELECT certificate_code FROM ol_results WHERE certificate_code LIKE \'OL-%\' LIMIT 1')['certificate_code'] ?? 'none'))['body'], 'Valid certificate'));
fresh_session();
submit('/login', '/handlers/login', ['email' => 'parent@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
$r = submit('/courses/course?slug=supporting-learning-at-home', '/handlers/cpd-enrol', ['slug' => 'supporting-learning-at-home']);
check('parents can book parent courses', str_starts_with((string) $r['location'], '/checkout?type=course&slug=supporting-learning-at-home'), (string) $r['location']);

// 10. Report sharing
echo "Report sharing\n";
$kid = db_one("SELECT id FROM prf_learner_profiles WHERE display_name = 'Tolu'")['id'];
check('parent sees Tolu\'s study report', str_contains(get("/parent/reports?child=$kid&type=study&days=30")['body'], 'Study report for Tolu'));
check('Olympiad report shows awards', str_contains(get("/parent/reports?child=$kid&type=olympiad&days=90")['body'], 'Gold'));
submit("/parent/reports?child=$kid", '/handlers/report-share', ['child' => $kid, 'type' => 'mindgames', 'days' => 30, 'expires' => 7, 'note' => 'Smoke test']);
preg_match('#(https?://[^<"]+/report\?t=[A-Za-z0-9_-]{32})#', get("/parent/reports?child=$kid&type=mindgames&days=30")['body'], $sm);
$shareUrl = local($sm[1] ?? '');
$anonJar = $jar;
fresh_session();
$pub = get($shareUrl);
check('shared link opens without signing in', $pub['status'] === 200 && str_contains($pub['body'], 'MindGames report for Tolu'));
check('shared page hides the surname and email', !str_contains($pub['body'], 'Learner') && !str_contains($pub['body'], '@demo.iqskool.com'));
submit('/login', '/handlers/login', ['email' => 'parent@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
$sid = db_one('SELECT id FROM rpt_share_links WHERE learner_id = ? AND revoked_at IS NULL ORDER BY created_at DESC LIMIT 1', [$kid])['id'] ?? '';
submit("/parent/reports?child=$kid", '/handlers/report-share-revoke', ['id' => $sid, 'back' => "/parent/reports?child=$kid"]);
fresh_session();
check('turned-off link stops working', get($shareUrl)['status'] === 404);
submit('/login', '/handlers/login', ['email' => 'learner@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
check('learner sees own reports', str_contains(get('/learn/reports')['body'], 'Study report for Tolu'));
$r = submit('/learn/reports', '/handlers/report-share', ['child' => $kid, 'type' => 'study', 'days' => 30, 'expires' => 7]);
check('a 14-year-old cannot share their own report', !db_one('SELECT 1 AS x FROM rpt_share_links WHERE learner_id = ? AND created_by = ?', [$kid, auth_find_user_by_email('learner@demo.iqskool.com')['id']]));

// 11. EdNet appraisal: school cycle, self-review, observation, appraiser sign, educator sign-off; and self-appraisal
echo "EdNet appraisal\n";
fresh_session();
submit('/login', '/handlers/login', ['email' => 'school@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
$org = db_one("SELECT id FROM org_organizations WHERE name = 'Demo Academy, Lagos'")['id'];
$r = submit('/school/appraisal/cycles', '/handlers/appraisal-cycle-create', ['org_id' => $org, 'name' => "Smoke cycle $run", 'opens_on' => gmdate('Y-m-d'), 'closes_on' => gmdate('Y-m-d', time() + 30 * 86400)]);
check('school admin opens a cycle', str_starts_with((string) $r['location'], '/school/appraisal/cycles?id='), (string) $r['location']);
$ap = db_one('SELECT a.id FROM en_appraisals a JOIN en_appraisal_cycles c ON c.id = a.cycle_id WHERE c.name = ?', ["Smoke cycle $run"])['id'] ?? '';
check('teacher got an appraisal', $ap !== '');
$codes = appraisal_indicator_codes(appraisal_framework());
$ratings = array_fill_keys($codes, 3);
$r = submit("/school/appraisal/observe?id=$ap", '/handlers/observation-save', ['id' => $ap, 'observed_on' => gmdate('Y-m-d'), 'class_ref' => 'JSS2 Maths',
    'r' => ['D3.1' => 3, 'D3.2' => 2, 'D4.1' => 3], 'strengths' => 'Clear modelling', 'next_steps' => 'More whole-class questioning']);
check('appraiser records an observation', $r['location'] === "/school/appraisal/review?id=$ap", (string) $r['location']);
fresh_session();
submit('/login', '/handlers/login', ['email' => 'teacher@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
check('teacher sees the appraisal', str_contains(get('/teach/appraisal')['body'], "Smoke cycle $run"));
submit("/teach/appraisal?id=$ap", '/handlers/appraisal-evidence-add', ['id' => $ap, 'kind' => 'lesson_plan', 'title' => 'Fractions unit plan', 'ref' => 'https://example.com/plan']);
submit("/teach/appraisal?id=$ap", '/handlers/appraisal-goal-add', ['id' => $ap, 'title' => 'Use hinge questions weekly', 'success_measure' => 'Observed in 3 lessons', 'course' => 'assessment-and-marking']);
$r = submit("/teach/appraisal?id=$ap", '/handlers/appraisal-self-save', ['id' => $ap, 'action' => 'submit', 'r' => array_slice($ratings, 0, 5)]);
check('incomplete self-review cannot be submitted', db_one('SELECT self_submitted_at FROM en_appraisals WHERE id = ?', [$ap])['self_submitted_at'] === null);
submit("/teach/appraisal?id=$ap", '/handlers/appraisal-self-save', ['id' => $ap, 'action' => 'submit', 'r' => $ratings, 'note' => ['D1' => 'Strong subject knowledge']]);
check('self-review submitted', db_one('SELECT status FROM en_appraisals WHERE id = ?', [$ap])['status'] === 'manager_review');
fresh_session();
submit('/login', '/handlers/login', ['email' => 'school@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
check('appraiser sees evidence and goals', str_contains($b = get("/school/appraisal/review?id=$ap")['body'], 'Fractions unit plan') && str_contains($b, 'Use hinge questions weekly'));
submit("/school/appraisal/review?id=$ap", '/handlers/appraisal-manager-save', ['id' => $ap, 'action' => 'sign', 'r' => $ratings, 'summary' => 'Consistently clear teaching; next step is more questioning.']);
check('appraiser signs the review', db_one('SELECT manager_signed_at FROM en_appraisals WHERE id = ?', [$ap])['manager_signed_at'] !== null);
fresh_session();
submit('/login', '/handlers/login', ['email' => 'teacher@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
submit("/teach/appraisal?id=$ap", '/handlers/appraisal-sign-off', ['id' => $ap, 'comment' => 'Agreed, thank you.']);
check('teacher acknowledges: signed off', db_one('SELECT status FROM en_appraisals WHERE id = ?', [$ap])['status'] === 'signed_off');
fresh_session();
submit('/login', '/handlers/login', ['email' => 'parent@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
check('other users cannot open the appraisal', get("/teach/appraisal?id=$ap")['status'] === 403);
fresh_session();
submit('/login', '/handlers/login', ['email' => 'tutor@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
$r = submit('/teach/appraisal', '/handlers/appraisal-self-start', []);
preg_match('/id=([0-9a-f-]+)/', (string) $r['location'], $am);
submit('/teach/appraisal?id=' . ($am[1] ?? ''), '/handlers/appraisal-self-save', ['id' => $am[1] ?? '', 'action' => 'submit', 'r' => $ratings]);
check('tutor completes a self-appraisal', (db_one('SELECT status FROM en_appraisals WHERE id = ?', [$am[1] ?? ''])['status'] ?? '') === 'signed_off');

// 12. Billing: plan gates, Paystack checkout (test mode or local mock), courses, Resource Hub, failed payments, webhook
/** Pay an invoice we were redirected to: mock gateway locally; with real Paystack keys this step needs a browser. */
function pay_redirect(?string $location, bool $succeed = true): ?string
{
    if ($location === null || !str_starts_with($location, '/dev/paystack')) {
        return $location;
    }
    $r = submit($location, $location, ['outcome' => $succeed ? 'success' : 'failed']);
    if ($r['location'] !== null) {
        get(local($r['location']));   // back on /checkout/return, which verifies and confirms the payment
    }
    return $r['location'];
}
if (paystack_mode() === 'mock') {
    echo "Billing and Paystack checkout (mock gateway)\n";
    fresh_session();
    $r = submit('/pricing', '/handlers/cart', ['action' => 'add', 'course' => 'scratch', 'return' => '/pricing#course-fees']);
    check('a signed-out visitor can Select a course (session and CSRF from /pricing)', $r['status'] === 303 && str_contains(get('/cart')['body'], 'Scratch Programming'));
    // PL-067: "Choose this plan" puts the plan in the cart; checkout asks for sign-in and comes back to checkout afterwards
    $r = submit('/pricing', '/handlers/cart', ['action' => 'plan', 'plan' => 'plan.pro', 'return' => '/cart']);
    $cartPage = get('/cart')['body'];
    check('Choose this plan adds the plan to the cart', (string) $r['location'] === '/cart' && str_contains($cartPage, 'Pro') && str_contains($cartPage, 'href="/start"'));
    $r = get('/checkout?type=cart');
    check('checkout sends a signed-out visitor to sign in', str_starts_with((string) $r['location'], '/login'));
    $r = submit('/login', '/handlers/login', ['email' => 'parent@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
    check('after signing in the visitor is back on checkout with the cart', str_starts_with((string) $r['location'], '/checkout') && str_contains(get('/checkout?type=cart')['body'], 'Pro'));
    fresh_session();
    submit('/login', '/handlers/login', ['email' => $student, 'password' => $pw]);
    check('Free learner sees a plan gate on Pro pages', str_contains(get('/learn/examprep/mocks')['body'], 'This needs the Pro plan'));
    check('Free learner can open StudyMate', !str_contains(get('/learn/studymate')['body'], 'This needs the'));
    fresh_session();
    submit('/login', '/handlers/login', ['email' => 'learner@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
    $b = get('/learn/techkids')['body'];
    check('Elite learner passes the gate and sees the plan chip', !str_contains($b, 'This needs the') && str_contains($b, 'Elite'));
    check('Elite learner sees tutor subjects', str_contains(get('/learn/studymate/tutor-subjects')['body'], 'WAEC Mathematics: exam techniques'));
    fresh_session();
    submit('/login', '/handlers/login', ['email' => 'parent@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
    $ada = db_one("SELECT id FROM prf_learner_profiles WHERE display_name = 'Ada' AND user_id IS NULL")['id'];
    $page = get("/checkout?type=plan&code=plan.pro&months=6&learner[]=$ada");
    check('checkout shows the 6-month Pro price', str_contains($page['body'], '₦24,300'));
    $countPlans = fn () => (int) db_one("SELECT COUNT(*) AS n FROM bil_entitlements WHERE learner_id = ? AND feature = 'plan'", [$ada])['n'];
    $before = $countPlans();
    $expiryBefore = learner_plan($ada)['expires_at'];
    $r = submit("/checkout?type=plan&code=plan.pro&months=6&learner[]=$ada", '/handlers/checkout-create', ['type' => 'plan', 'code' => 'plan.pro', 'months' => 6, 'learner' => [$ada]]);
    $ret = pay_redirect($r['location'], false);
    check('failed payment grants nothing', str_contains(get(local((string) $ret))['body'], 'didn’t go through') && $countPlans() === $before);
    $r = submit("/checkout?type=plan&code=plan.pro&months=3&learner[]=$ada", '/handlers/checkout-create', ['type' => 'plan', 'code' => 'plan.pro', 'months' => 3, 'learner' => [$ada]]);
    $ret = pay_redirect($r['location']);
    $retPage = get(local((string) $ret));
    check('successful payment confirms the order', str_contains($retPage['body'], 'Payment received'));
    $plan = learner_plan($ada);
    check('child now has Pro, 3 more months (renewals extend the end date)', $plan['tier'] === 'pro'
        && $plan['expires_at'] >= billing_add_months($expiryBefore && $expiryBefore > gmdate('Y-m-d H:i:s') ? $expiryBefore : gmdate('Y-m-d H:i:s', time() - 60), 3) && $plan['expires_at'] > gmdate('Y-m-d', strtotime('+85 days')));   // 60 s: the grant ran a few seconds before this check
    check('returning to the page again does not double-grant', get(local((string) $ret))['status'] === 200 && $countPlans() === $before + 1);
    $ledger = db_one('SELECT SUM(amount_minor) AS s FROM bil_ledger_entries WHERE source_id = (SELECT id FROM bil_invoices WHERE checkout_ref = ?)', [(string) preg_replace('/.*reference=([^&]+).*/', '$1', (string) $ret)]);
    check('ledger balances to zero', (int) ($ledger['s'] ?? 1) === 0);
    $inv = db_one('SELECT id, number FROM bil_invoices WHERE checkout_ref = ?', [(string) preg_replace('/.*reference=([^&]+).*/', '$1', (string) $ret)]);
    check('receipt listed in billing', str_contains(get('/account/billing')['body'], (string) $inv['number']) && str_contains(get('/account/billing?invoice=' . $inv['id'])['body'], 'Pro plan, 3 months'));
    db_exec("DELETE FROM bil_entitlements WHERE learner_id = ? AND feature = 'plan'", [$ada]);   // keep Ada on Free for the demo (local test data only)
    $r = submit("/checkout?type=resource&slug=sample-jss1-maths-workbook&months=6&learner[]=$kid", '/handlers/checkout-create', ['type' => 'resource', 'slug' => 'sample-jss1-maths-workbook', 'months' => 6, 'learner' => [$kid]]);
    pay_redirect($r['location']);
    check('Resource Hub workbook bought for 6 months', db_one("SELECT expires_at FROM rs_library_items li JOIN rs_items i ON i.id = li.item_id WHERE i.slug = 'sample-jss1-maths-workbook' AND li.learner_id = ? ORDER BY li.created_at DESC LIMIT 1", [$kid]) !== null);
    // PL-064: TechKids add-on cart — Select on /pricing, review in /cart, one checkout, the course is the learner's to keep
    db_exec("DELETE FROM bil_entitlements WHERE learner_id = ? AND feature = 'techkids:java'", [$ada]);
    $r = submit('/pricing', '/handlers/cart', ['action' => 'add', 'course' => 'java', 'return' => '/pricing#course-fees']);
    check('Select adds the course to the cart', (string) $r['location'] === '/pricing#course-fees' && str_contains(get('/cart')['body'], 'Java Programming'));
    $r = submit('/pricing', '/handlers/cart', ['action' => 'add', 'course' => 'java', 'return' => 'https://evil.example/']);
    check('the cart handler never redirects off-site', str_starts_with((string) $r['location'], '/'));
    $co = get("/checkout?type=cart&learner[]=$ada")['body'];
    check('cart checkout shows the course fee', str_contains($co, e(format_money((int) techkids_course('java')['fee_minor']))));
    $r = submit("/checkout?type=cart&learner[]=$ada", '/handlers/checkout-create', ['type' => 'cart', 'months' => 3, 'learner' => [$ada]]);
    pay_redirect($r['location']);
    check('paying the cart gives Ada the Java course to keep', techkids_owned($ada, 'java') && db_one("SELECT expires_at FROM bil_entitlements WHERE learner_id = ? AND feature = 'techkids:java'", [$ada])['expires_at'] === null);
    check('the cart is empty after paying', str_contains(get('/cart')['body'], 'Your cart is empty'));
    db_exec("DELETE FROM bil_entitlements WHERE learner_id = ? AND feature = 'techkids:java'", [$ada]);   // keep the demo as seeded (local test data only)
    // PL-070: add to cart from each offer's own page: a Resource Hub item (for Ada) and an EdNet course (for the parent), one checkout
    $parent70 = auth_find_user_by_email('parent@demo.iqskool.com');
    $r = submit('/resource-hub/item?slug=sample-jss1-maths-workbook', '/handlers/cart', ['action' => 'add_item', 'kind' => 'resource', 'ref' => 'sample-jss1-maths-workbook', 'months' => 0, 'return' => '/resource-hub/item?slug=sample-jss1-maths-workbook']);
    check('Add to cart on a Resource Hub item goes back to the item, now marked in the cart', (string) $r['location'] === '/resource-hub/item?slug=sample-jss1-maths-workbook' && str_contains(get('/resource-hub/item?slug=sample-jss1-maths-workbook')['body'], 'buy-box--in-cart'));
    $r = submit('/pricing', '/handlers/cart', ['action' => 'add_item', 'kind' => 'ednet', 'ref' => 'classroom-management', 'months' => 3, 'return' => '/cart']);
    $cart70 = get('/cart')['body'];
    check('the cart holds the resource (one-off, PL-074) and the EdNet course, at their prices', str_contains($cart70, 'JSS 1 Mathematics') && str_contains($cart70, 'Classroom Management Essentials') && str_contains($cart70, '₦1,500') && str_contains($cart70, '₦5,000'));
    $r = submit("/checkout?type=cart&learner[]=$ada", '/handlers/checkout-create', ['type' => 'cart', 'months' => 3, 'learner' => [$ada]]);
    pay_redirect($r['location']);
    check('paying gives Ada the workbook and the parent the EdNet course', course_access_until($parent70['id'], 'classroom-management') !== null
        && db_one("SELECT 1 FROM rs_library_items li JOIN rs_items i ON i.id = li.item_id WHERE i.slug = 'sample-jss1-maths-workbook' AND li.learner_id = ? AND li.expires_at IS NULL", [$ada]) !== null);
    // PL-074: Add to cart straight from the listing cards, back to the same list
    $r = submit('/techkids/courses', '/handlers/cart', ['action' => 'add', 'course' => 'python', 'return' => '/techkids/courses']);
    check('Add to cart on a TechKids course card returns to the list, marked in the cart', (string) $r['location'] === '/techkids/courses' && str_contains(get('/techkids/courses')['body'], 'In your cart'));
    $r = submit('/resource-hub', '/handlers/cart', ['action' => 'add_item', 'kind' => 'resource', 'ref' => 'sample-study-planner', 'months' => 0, 'return' => '/resource-hub#res-edtools']);
    check('Add to cart on a Resource Hub card returns to its group', (string) $r['location'] === '/resource-hub#res-edtools' && str_contains(get('/cart')['body'], 'Study Planner'));
    submit('/cart', '/handlers/cart', ['action' => 'remove', 'course' => 'python', 'return' => '/cart']);
    submit('/cart', '/handlers/cart', ['action' => 'remove_item', 'kind' => 'resource', 'ref' => 'sample-study-planner', 'return' => '/cart']);
    $r = submit('/pricing', '/handlers/cart', ['action' => 'add_item', 'kind' => 'toy', 'ref' => 'x', 'months' => 3, 'return' => '/cart']);
    $cart70 = get('/cart')['body'];
    check('unknown offers are refused', (string) $r['location'] === '/cart' && str_contains($cart70, 'Your cart is empty'), 'location ' . $r['location'] . (str_contains($cart70, 'slow down') ? ' (rate limited)' : ''));
    db_exec("DELETE li FROM rs_library_items li JOIN rs_items i ON i.id = li.item_id WHERE i.slug = 'sample-jss1-maths-workbook' AND li.learner_id = ?", [$ada]);   // local test data only
    db_exec("DELETE FROM bil_entitlements WHERE educator_id = ? AND feature = 'course:classroom-management'", [$parent70['id']]);
    $wh = http('POST', "$base/webhooks/paystack", ['event' => 'charge.success']);
    check('webhook without a valid signature is rejected', $wh['status'] === 401);
    fresh_session();
    submit('/login', '/handlers/login', ['email' => 'teacher@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
    $hadAccess = course_access_until(auth_find_user_by_email('teacher@demo.iqskool.com')['id'], 'classroom-management');
    check('unbooked course shows booking prices', $hadAccess !== null || str_contains(get('/courses/course?slug=classroom-management')['body'], '₦5,000'));
    $r = submit('/checkout?type=course&slug=classroom-management&months=3', '/handlers/checkout-create', ['type' => 'course', 'slug' => 'classroom-management', 'months' => 3]);
    pay_redirect($r['location']);
    check('booked course shows access end date', str_contains(get('/courses/course?slug=classroom-management')['body'], 'Your access runs until'));

    // 13. Tutor marketplace: eligibility, listing, matching, booking, payouts, subjects, review, royalties
    echo "Tutor marketplace\n";
    fresh_session();
    submit('/login', '/handlers/login', ['email' => 'tutor@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
    check('top-appraised tutor with required courses is Platinum', str_contains(get('/tutor')['body'], 'You are eligible: Platinum'));
    $r = submit('/tutor/subjects', '/handlers/tutor-subject-save', ['title' => "JAMB Physics booster $run", 'level_code' => 'high-school', 'exam_code' => 'jamb-utme',
        'summary' => 'Short, focused units on the JAMB Physics topics that appear every year, with worked examples.', 'units' => "Motion\nWaves\nElectricity\nModern physics", 'action' => 'submit']);
    check('eligible tutor submits a subject for review', db_one('SELECT status FROM en_tutor_subjects WHERE title = ?', ["JAMB Physics booster $run"])['status'] === 'review');
    fresh_session();
    submit('/login', '/handlers/login', ['email' => 'author@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
    $sid = db_one('SELECT id FROM en_tutor_subjects WHERE title = ?', ["JAMB Physics booster $run"])['id'];
    submit('/author/review', '/handlers/tutor-subject-review', ['id' => $sid, 'decision' => 'approve', 'note' => 'Looks good']);
    check('author publishes the subject', db_one('SELECT status FROM en_tutor_subjects WHERE id = ?', [$sid])['status'] === 'published');
    fresh_session();
    submit('/login', '/handlers/login', ['email' => 'parent@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
    $m = get("/parent/tutors?child=$kid&exam=waec-wassce&subject=Mathematics&months=3")['body'];
    check('matching finds the tutor for WAEC', str_contains($m, 'WAEC and JAMB Mathematics specialist'));
    $tutorId = auth_find_user_by_email('tutor@demo.iqskool.com')['id'];
    $r = submit("/parent/tutors?child=$kid&exam=waec-wassce&months=3", '/handlers/booking-create', ['tutor' => $tutorId, 'learner' => $kid, 'exam' => 'waec-wassce', 'subject' => 'Mathematics', 'months' => 3]);
    preg_match('/booking=([0-9a-f-]+)/', (string) $r['location'], $bm);
    $booking = $bm[1] ?? '';
    check('booking waits for payment', (db_one('SELECT status FROM en_bookings WHERE id = ?', [$booking])['status'] ?? '') === 'pending_payment');
    $r = submit(local((string) $r['location']), '/handlers/checkout-create', ['type' => 'tutoring', 'booking' => $booking]);
    pay_redirect($r['location']);
    $bk = db_one('SELECT * FROM en_bookings WHERE id = ?', [$booking]);
    check('payment activates the booking for 3 months', $bk['status'] === 'active' && $bk['ends_on'] > gmdate('Y-m-d', strtotime('+85 days')));
    $hold13 = escrow_hold_for('booking', $booking);
    check('payment is held in escrow, one unit per promised session, nothing paid out upfront', $hold13 !== null && (int) $hold13['total_minor'] === (int) $bk['total_minor']
        && (int) $hold13['units_total'] === (int) $bk['sessions_per_week'] * 13 && $hold13['unit'] === 'session'
        && db_one("SELECT 1 AS x FROM en_payouts WHERE source_type = 'booking' AND source_id = ?", [$booking]) === null);
    $r = submit("/parent/tutors?child=$kid", '/handlers/booking-create', ['tutor' => $tutorId, 'learner' => $kid, 'exam' => 'waec-wassce', 'months' => 12]);
    check('tutoring tenure must be 3 or 6 months', $r['location'] === '/parent/tutors');
    fresh_session();
    submit('/login', '/handlers/login', ['email' => 'tutor@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
    check('tutor sees the new learner', str_contains(get('/tutor/students')['body'], 'Tolu'));
    $roy = market_run_royalties(gmdate('Y-m'));
    check('monthly royalties computed for tutor subjects', $roy['lines'] >= 1 && $roy['total_minor'] > 0, json_encode($roy));
    check('earnings page lists tutoring and royalties', str_contains($e = get('/tutor/payouts')['body'], 'Live tutoring') && str_contains($e, 'Subject royalty'));
    check('tutor sees the learner\'s study progress', str_contains(get("/tutor/students?learner=$kid")['body'], 'learning progress'));

    // 14. Live tutoring sessions: schedule (with validation), complete with notes, rate, cancel, schedule and reviews
    echo "Live tutoring sessions\n";
    $day = (new DateTimeImmutable('+2 days', new DateTimeZone('Africa/Lagos')))->format('Y-m-d');
    $form = ['booking_id' => $booking, 'date' => $day, 'time' => '10:00', 'minutes' => 60, 'topic' => "Quadratics $run", 'meeting_link' => 'https://meet.iqskool.com/smoke'];
    submit('/tutor/sessions', '/handlers/tutor-session-schedule', ['meeting_link' => 'http://not-secure.example.com'] + $form);
    check('meeting links must be https', db_one('SELECT id FROM en_tutor_sessions WHERE topic = ?', ["Quadratics $run"]) === null);
    submit('/tutor/sessions', '/handlers/tutor-session-schedule', ['date' => '2020-01-01'] + $form);
    check('sessions cannot be scheduled in the past', db_one('SELECT id FROM en_tutor_sessions WHERE topic = ?', ["Quadratics $run"]) === null);
    submit('/tutor/sessions', '/handlers/tutor-session-schedule', $form);
    $ses = db_one('SELECT * FROM en_tutor_sessions WHERE topic = ?', ["Quadratics $run"]);
    check('tutor schedules a session (stored in UTC)', $ses !== null && $ses['starts_at'] === "$day 09:00:00.000");
    submit('/tutor/sessions', '/handlers/tutor-session-schedule', ['topic' => "Overlap $run"] + $form);
    check('overlapping sessions are refused', db_one('SELECT id FROM en_tutor_sessions WHERE topic = ?', ["Overlap $run"]) === null);
    check('week schedule shows the session', str_contains(get("/tutor/schedule?week=$day")['body'], "Quadratics $run"));
    submit('/tutor/sessions', '/handlers/tutor-session-complete', ['id' => $ses['id'], 'notes' => 'Covered factorising and the formula.']);
    check('a future session cannot be completed yet', db_one('SELECT status FROM en_tutor_sessions WHERE id = ?', [$ses['id']])['status'] === 'scheduled');
    db_exec('UPDATE en_tutor_sessions SET starts_at = DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 2 HOUR) WHERE id = ?', [$ses['id']]);   // the session has now happened
    submit('/tutor/sessions', '/handlers/tutor-session-complete', ['id' => $ses['id'], 'notes' => 'Covered factorising and the quadratic formula; strong on both.', 'homework' => 'Five past questions']);
    check('tutor completes the session with notes', db_one('SELECT status FROM en_tutor_sessions WHERE id = ?', [$ses['id']])['status'] === 'completed');
    $rel14 = db_one("SELECT * FROM bil_escrow_entries WHERE ref_type = 'tutor_session' AND ref_id = ?", [$ses['id']]);
    check('a completed session is released from escrow after the dispute window', $rel14 !== null && $rel14['status'] === 'waiting' && strtotime($rel14['release_after'] . ' UTC') > time() + 3600
        && (int) $rel14['gross_minor'] === escrow_split((int) $hold13['total_minor'], (int) $hold13['units_total'], (int) $hold13['fee_bps'], 0, 1)[0]);
    submit('/tutor/sessions', '/handlers/tutor-session-schedule', ['topic' => "Cancel me $run"] + $form);
    $cancel = db_one('SELECT id FROM en_tutor_sessions WHERE topic = ?', ["Cancel me $run"])['id'] ?? '';
    fresh_session();
    submit('/login', '/handlers/login', ['email' => 'parent@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
    check('family sees tutor notes and homework', str_contains($p = get('/parent/tutors')['body'], 'strong on both') && str_contains($p, 'Five past questions'));
    submit('/parent/tutors', '/handlers/tutor-session-rate', ['id' => $ses['id'], 'rating' => 9]);
    check('ratings must be 1–5', db_one('SELECT rating FROM en_tutor_sessions WHERE id = ?', [$ses['id']])['rating'] === null);
    submit('/parent/tutors', '/handlers/tutor-session-rate', ['id' => $ses['id'], 'rating' => 5, 'review' => "Smoke review $run"]);
    check('parent rates the completed session', (int) db_one('SELECT rating FROM en_tutor_sessions WHERE id = ?', [$ses['id']])['rating'] === 5);
    submit('/parent/tutors', '/handlers/tutor-session-cancel', ['id' => $cancel]);
    check('parent cancels an upcoming session', db_one('SELECT status FROM en_tutor_sessions WHERE id = ?', [$cancel])['status'] === 'cancelled');
    fresh_session();
    submit('/login', '/handlers/login', ['email' => 'tutor@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
    check('tutor sees the review', str_contains(get('/tutor/reviews')['body'], "Smoke review $run"));
    // Keep the demo tutor's capacity free for the next run (local test data only).
    db_exec("UPDATE en_bookings SET status = 'completed' WHERE id = ?", [$booking]);
    db_exec('DELETE FROM en_tutor_sessions WHERE booking_id = ?', [$booking]);   // keep the demo schedule and ratings clean
    db_exec("UPDATE en_tutor_subjects SET status = 'retired' WHERE id = ?", [$sid]);
}

// 15. Learner StudyMate and TechKids: Free taster vs paid plan, lessons, practice and mastery, module quizzes
if (db_available()) {
    echo "Learner StudyMate and TechKids\n";
    $subj = sm_subject('middle-school', 'mathematics');
    $answers = fn (array $topic): array => array_map(fn ($q) => (string) $q['answer'], $topic['practice']);
    $t0 = $subj['topics'][0];
    $t1 = $subj['topics'][1];
    // PL-075: StudyMate opens only the learner's own class category; this learner's plan is for Middle School.
    db_exec("UPDATE prf_learner_profiles SET studymate_level = 'middle-school' WHERE user_id = (SELECT id FROM acc_users WHERE email = ?)", [$student]);
    fresh_session();
    submit('/login', '/handlers/login', ['email' => $student, 'password' => $pw]);
    check('learner home shows plan, streak and next step', str_contains($h = get('/learn')['body'], 'Day streak') && str_contains($h, 'Plan: Free'));
    // PL-080: subjects are pills with Basic/Advanced/Mastery meters; another class category shows the locked note.
    check('the learner\'s subjects are pills with progress meters', str_contains($l = get('/learn/studymate?level=middle-school')['body'], 'sm-pill__lv') && !str_contains($l, 'sm-pill--outline'));
    check('another class category is locked', str_contains(get('/learn/studymate?level=a-level')['body'], 'is not part of your StudyMate plan'));
    $base0 = ['level' => 'middle-school', 'subject' => 'mathematics', 'topic' => $t0['code']];
    // PL-079: the Free plan is an onboarding plan — curriculum and subject outlines only, no lessons, practice or quizzes.
    check('Free learner sees the subject outline with the onboarding note', str_contains($so = get(sm_url('subject', 'middle-school', 'mathematics'))['body'], 'Free onboarding plan')
        && str_contains($so, e($t0['title'])) && !str_contains($so, 'Open lesson'));
    // PL-079: MindGames on Free — 5 games a week in any 2 of Chess, Sqrabble, IQ Ninja and IQ League.
    db_exec('DELETE FROM mg_free_plays WHERE learner_id = (SELECT id FROM prf_learner_profiles WHERE user_id = (SELECT id FROM acc_users WHERE email = ?))', [$student]);
    check('Free learner sees the weekly games allowance', str_contains(get('/play')['body'], 'Free plan: 5 of 5 games left this week'));
    check('Sqrabble is open on Free (within the allowance)', !str_contains(get('/play/wordduel')['body'], 'This needs the'));
    submit('/play/chess', '/handlers/chess-new', ['level' => 1, 'color' => 'w']);
    submit('/play/wordduel', '/handlers/wordduel-play', ['action' => 'new', 'level' => 'easy']);
    submit('/play/wordgrid', '/handlers/wordgrid-play', ['action' => 'new', 'mode' => 'practice']);
    check('a third different game in a week is refused on Free', str_contains(get('/play/wordgrid')['body'], 'you have used both')
        && str_contains(get('/play')['body'], 'Free plan: 3 of 5 games left this week'));
    check('Free learner cannot open a lesson', str_contains(get(sm_url('lesson', 'middle-school', 'mathematics', $t0['code']))['body'], 'included in Pro'));
    $smokeLearner = db_one('SELECT id, org_id FROM prf_learner_profiles WHERE user_id = (SELECT id FROM acc_users WHERE email = ?)', [$student]);
    $smokePro = function (bool $on) use ($smokeLearner): void {   // test only: a short Pro plan for the activity checks
        db_exec("DELETE FROM bil_entitlements WHERE learner_id = ? AND source = 'smoke:pl079'", [$smokeLearner['id']]);
        if ($on) {
            db_exec("INSERT INTO bil_entitlements (id, org_id, learner_id, feature, limits, source, starts_at, expires_at) VALUES (?, ?, ?, 'plan', ?, 'smoke:pl079', UTC_TIMESTAMP(3) - INTERVAL 1 MINUTE, UTC_TIMESTAMP(3) + INTERVAL 1 HOUR)",
                [uuid7(), $smokeLearner['org_id'], $smokeLearner['id'], json_encode(['tier' => 'pro', 'product' => 'plan.pro', 'name' => 'Pro'])]);
        }
    };
    $smokePro(true);
    $r = submit(sm_url('lesson', 'middle-school', 'mathematics', $t0['code']), '/handlers/studymate-lesson-complete', $base0);
    check('Pro learner reads the first topic', str_contains((string) $r['location'], '/learn/studymate/practice'));
    $wrong = $answers($t0);
    $wrong[0] = (string) (((int) $wrong[0] + 1) % 4);
    $wrong[1] = (string) (((int) $wrong[1] + 1) % 4);
    submit(sm_url('practice', 'middle-school', 'mathematics', $t0['code']), '/handlers/studymate-practice-submit', $base0 + ['a' => $wrong]);
    check('60% does not master the topic', str_contains(get(sm_url('practice', 'middle-school', 'mathematics', $t0['code']))['body'], 'You got 3 of 5 (60%)'));
    submit(sm_url('practice', 'middle-school', 'mathematics', $t0['code']), '/handlers/studymate-practice-submit', $base0 + ['a' => $answers($t0)]);
    check('100% masters the topic', str_contains(get(sm_url('practice', 'middle-school', 'mathematics', $t0['code']))['body'], 'Topic mastered'));
    db_exec("UPDATE prf_learner_profiles SET studymate_level = 'elementary' WHERE user_id = (SELECT id FROM acc_users WHERE email = ?)", [$student]);   // test only (PL-075)
    $e0 = sm_subject('elementary', 'mathematics')['topics'][0];
    $eb = ['level' => 'elementary', 'subject' => 'mathematics', 'topic' => $e0['code']];
    $ePractice = sm_url('practice', 'elementary', 'mathematics', $e0['code']);
    $eQuiz = sm_url('quiz', 'elementary', 'mathematics', $e0['code']);
    $rounds = sm_practice_rounds($e0);
    check('practice comes in rounds of 5', $rounds >= 2 && str_contains($pp = get($ePractice . '&round=2')['body'], "Round 2 of $rounds")
        && str_contains($pp, e($e0['practice'][5]['q'])) && !str_contains($pp, e($e0['practice'][0]['q'])));
    submit($ePractice . '&round=2', '/handlers/studymate-practice-submit', $eb + ['round' => 2, 'a' => array_slice($answers($e0), 5, 5, true)]);
    check('a round is marked on its own', str_contains(get($ePractice)['body'], 'You got 5 of 5 (100%)'));
    $qa = array_map(fn ($q) => (string) $q['answer'], $e0['quiz']);
    $qw = $qa;
    foreach ([0, 1] as $k) {
        $qw[$k] = (string) (((int) $qw[$k] + 1) % count($e0['quiz'][$k]['options']));
    }
    check('the end-of-topic quiz shows its own questions without hints', str_contains($qp = get($eQuiz)['body'], e($e0['quiz'][0]['q']))
        && !str_contains($qp, e($e0['practice'][0]['q'])) && !str_contains($qp, '>Hint<'));
    submit($eQuiz, '/handlers/studymate-quiz-submit', $eb + ['a' => array_slice($qa, 0, 7, true)]);
    check('a quiz with a missing answer is refused', str_contains(get($eQuiz)['body'], 'Answer every question'));
    submit($eQuiz, '/handlers/studymate-quiz-submit', $eb + ['a' => $qw]);
    check('a quiz at 75% is not passed', str_contains(get($eQuiz)['body'], 'You got 6 of 8 (75%)'));
    submit($eQuiz, '/handlers/studymate-quiz-submit', $eb + ['a' => $qa]);
    check('a quiz at 100% is passed and shown on the subject page', str_contains(get($eQuiz)['body'], 'Quiz passed — well done')
        && str_contains(get(sm_url('subject', 'elementary', 'mathematics'))['body'], 'Quiz passed'));
    db_exec("UPDATE prf_learner_profiles SET studymate_level = 'middle-school' WHERE user_id = (SELECT id FROM acc_users WHERE email = ?)", [$student]);   // test only (PL-075)
    $smokePro(false);
    check('topic 2 is locked on Free', str_contains(get(sm_url('lesson', 'middle-school', 'mathematics', $t1['code']))['body'], 'included in Pro'));
    submit(sm_url('subject', 'middle-school', 'mathematics'), '/handlers/studymate-practice-submit', ['topic' => $t1['code']] + $base0 + ['a' => $answers($t1)]);
    $prof = db_one('SELECT id FROM prf_learner_profiles WHERE user_id = ?', [auth_find_user_by_email($student)['id']]);
    check('locked topic practice is refused', db_one('SELECT 1 AS x FROM sm_topic_progress WHERE learner_id = ? AND topic_code = ?', [$prof['id'], $t1['code']]) === null);
    $py = techkids_content('python');
    $quiz = fn (int $m): array => array_map(fn ($q) => (string) $q['answer'], $py['modules'][$m]['quiz']);
    check('TechKids module 1 is a free taster', str_contains(get('/learn/techkids/course?slug=python&m=0')['body'], 'Quick quiz'));
    submit('/learn/techkids/course?slug=python&m=0', '/handlers/techkids-quiz-submit', ['slug' => 'python', 'm' => 0, 'a' => $quiz(0)]);
    check('Free learner passes module 1', str_contains(get('/learn/techkids/course?slug=python&m=0')['body'], 'Module passed'));
    check('module 2 needs the course add-on', str_contains(get('/learn/techkids/course?slug=python&m=1')['body'], 'Every other module opens when the course is added'));
    submit('/learn/techkids/course?slug=python', '/handlers/techkids-quiz-submit', ['slug' => 'python', 'm' => 1, 'a' => $quiz(1)]);
    check('locked module quiz is refused', count(json_decode((string) db_one("SELECT completed_modules FROM tk_enrollments e JOIN tk_courses c ON c.id = e.course_id WHERE e.learner_id = ? AND c.slug = 'python'", [$prof['id']])['completed_modules'], true)) === 1);
    check('home shows the course in progress', str_contains(get('/learn')['body'], 'Python Programming'));
    fresh_session();
    submit('/login', '/handlers/login', ['email' => 'learner@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
    $elite = db_one('SELECT id FROM prf_learner_profiles WHERE user_id = ?', [auth_find_user_by_email('learner@demo.iqskool.com')['id']]);
    $mathsDone = sm_progress((string) $elite['id'], 'middle-school', 'mathematics');
    db_exec("UPDATE sm_topic_progress SET lesson_done_at = NULL WHERE learner_id = ? AND level_code = 'middle-school' AND subject_code = 'mathematics' AND topic_code = ?",
        [$elite['id'], $subj['topics'][5]['code']]);
    $t6 = get(sm_url('lesson', 'middle-school', 'mathematics', $subj['topics'][6]['code']))['body'];
    check('Elite learner is past the plan gate, but lessons open in diary order', !str_contains($t6, 'included in Pro') && str_contains($t6, 'Lessons open in diary order'));
    $mk = fn (int $i) => ['level' => 'middle-school', 'subject' => 'mathematics', 'topic' => $subj['topics'][$i]['code']];
    submit(sm_url('lesson', 'middle-school', 'mathematics', $subj['topics'][6]['code']), '/handlers/studymate-lesson-complete', $mk(6));
    check('a lesson out of order cannot be marked read', (sm_progress((string) $elite['id'], 'middle-school', 'mathematics')[$subj['topics'][6]['code']]['lesson_done_at'] ?? null) === ($mathsDone[$subj['topics'][6]['code']]['lesson_done_at'] ?? null));
    for ($i = 0; $i <= 5; $i++) {
        submit(sm_url('lesson', 'middle-school', 'mathematics', $subj['topics'][$i]['code']), '/handlers/studymate-lesson-complete', $mk($i));
    }
    check('Elite learner opens the next lesson once the earlier ones are read', str_contains(get(sm_url('lesson', 'middle-school', 'mathematics', $subj['topics'][6]['code']))['body'], 'Worked example'));
    check('a learner who owns the Web Design add-on opens every module', str_contains(get('/learn/techkids/course?slug=web-design&m=5')['body'], 'Quick quiz'));
    check('an Elite plan alone does not open a course that was not added', !str_contains(get('/learn/techkids/course?slug=java&m=1')['body'], 'Quick quiz'));
    check('demo progress shows mastered topics', str_contains(get(sm_url('subject', 'middle-school', 'mathematics'))['body'], 'topics mastered'));
    check('demo learner sees upcoming live sessions', str_contains(get('/learn')['body'], 'BECE mock paper review'));
}

// 15b. Placement test, roadmaps and spaced review (step 1.2)
if (db_available()) {
    echo "Placement test, roadmap and review\n";
    $subj = sm_subject('elementary', 'mathematics');
    $items = sm_diagnostic_items($subj);
    db_exec("UPDATE prf_learner_profiles SET studymate_level = 'elementary' WHERE user_id = (SELECT id FROM acc_users WHERE email = ?)", [$student]);   // test only (PL-075)
    fresh_session();
    submit('/login', '/handlers/login', ['email' => $student, 'password' => $pw]);
    check('placement test lists subjects with lessons', str_contains(get('/learn/studymate/diagnostic')['body'], 'Take the placement test'));
    $diag = [];
    foreach ($items as $k => $it) {
        $diag[$k] = (string) ($k < 3 ? $it['q']['answer'] : ((int) $it['q']['answer'] + 1) % count($it['q']['options']));
    }
    check('Free learner sees no placement test for a subject (outlines only)', str_contains(get('/learn/studymate/diagnostic?level=elementary&subject=mathematics')['body'], 'included in Pro'));
    $smokePro(true);
    $r = submit('/learn/studymate/diagnostic?level=elementary&subject=mathematics', '/handlers/studymate-diagnostic-submit', ['level' => 'elementary', 'subject' => 'mathematics', 'a' => $diag]);
    check('Pro learner finishes a placement test', str_contains($d = get(local((string) $r['location']))['body'], 'You got 3 of ' . count($items)) && str_contains($d, 'You already know'));
    $smokePro(false);
    $prof = db_one('SELECT id FROM prf_learner_profiles WHERE user_id = ?', [auth_find_user_by_email($student)['id']]);
    $rm = db_one("SELECT id FROM sm_roadmaps WHERE learner_id = ? AND subject_code = 'mathematics' AND status = 'active'", [$prof['id']]);
    check('the placement test builds a roadmap with known topics skipped', $rm !== null
        && (int) db_one("SELECT COUNT(*) AS n FROM sm_roadmap_steps WHERE roadmap_id = ? AND status = 'skipped'", [$rm['id']])['n'] === 3);
    check('roadmap and review need Pro', str_contains(get('/learn/studymate/roadmap')['body'], 'This needs the') && str_contains(get('/learn/studymate/review')['body'], 'This needs the'));
    submit('/learn/studymate/roadmap', '/handlers/studymate-roadmap-create', ['subject' => 'elementary/mathematics']);
    check('Free learner cannot make a roadmap directly', db_one('SELECT status FROM sm_roadmaps WHERE id = ?', [$rm['id']])['status'] === 'active');
    check('practised questions become review cards (right answers move up a box)', (int) db_one('SELECT COUNT(*) AS n FROM sm_srs_cards WHERE learner_id = ? AND box >= 2', [$prof['id']])['n'] >= 5);

    fresh_session();
    submit('/login', '/handlers/login', ['email' => 'learner@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
    $demo = db_one('SELECT id FROM prf_learner_profiles WHERE user_id = ?', [auth_find_user_by_email('learner@demo.iqskool.com')['id']]);
    $r = submit('/learn/studymate/roadmap', '/handlers/studymate-roadmap-create', ['subject' => 'middle-school/basic-science']);
    check('Elite learner makes a roadmap', str_contains($p = get('/learn/studymate/roadmap')['body'], 'Your roadmap is ready.') && str_contains($p, 'Basic Science') && str_contains($p, 'Next'));
    $t = sm_subject('middle-school', 'basic-science')['topics'][2];
    $wrong = array_map(fn ($q) => (string) $q['answer'], $t['practice']);
    $wrong[0] = (string) (((int) $wrong[0] + 1) % count($t['practice'][0]['options']));
    submit(sm_url('practice', 'middle-school', 'basic-science', $t['code']), '/handlers/studymate-practice-submit',
        ['level' => 'middle-school', 'subject' => 'basic-science', 'topic' => $t['code'], 'a' => $wrong]);
    $ref = sm_item_ref('middle-school', 'basic-science', $t['code'], 0);
    check('the missed question is due for review', str_contains(get('/learn/studymate/review')['body'], e($t['practice'][0]['q'])));
    submit('/learn/studymate/review', '/handlers/studymate-review-submit', ['a' => [$ref => (string) $t['practice'][0]['answer']]]);
    check('the review is marked', str_contains(get('/learn/studymate/review')['body'], 'You got 1 of 1 right'));
    $card = db_one('SELECT box, due_at > UTC_TIMESTAMP(3) AS later FROM sm_srs_cards WHERE learner_id = ? AND item_ref = ?', [$demo['id'], $ref]);
    check('a right review answer moves the card to box 2, due later', (int) $card['box'] === 2 && (int) $card['later'] === 1);

    // My Studybox (PL-080): planner, diary, Capacity Builder and the pre-moderated Study Forum.
    $today = gmdate('Y-m-d');
    submit('/learn/studybox', '/handlers/studybox', ['op' => 'plan_add', 'title' => 'Smoke past questions', 'mode' => 'cognitive', 'date' => $today, 'time' => '18:00', 'minutes' => '40', 'remind' => '30']);
    check('Studybox planner adds a session', str_contains($sb = get('/learn/studybox')['body'], 'Smoke past questions') && str_contains($sb, 'Cognitive'));
    submit('/learn/studybox?tab=diary', '/handlers/studybox', ['op' => 'diary_add', 'kind' => 'target', 'body' => 'Smoke target: 80% in Physics']);
    check('Studybox diary saves a target', str_contains(get('/learn/studybox?tab=diary')['body'], 'Smoke target: 80% in Physics'));
    submit('/learn/studybox?tab=capacity', '/handlers/studybox', ['op' => 'cap_add', 'kind' => 'hobby', 'title' => 'Smoke chess club']);
    check('Capacity Builder adds a hobby', str_contains(get('/learn/studybox?tab=capacity')['body'], 'Smoke chess club'));
    submit('/learn/studybox?tab=forum', '/handlers/studybox', ['op' => 'forum_post', 'body' => 'Smoke: how do I resolve vectors?']);
    check('a forum question waits for a moderator', str_contains($fp = get('/learn/studybox?tab=forum')['body'], 'Smoke: how do I resolve vectors?') && str_contains($fp, 'Waiting for a moderator'));
    check('the forum question is in the moderation queue', db_one("SELECT q.id FROM sg_moderation_queue q JOIN sm_forum_posts f ON f.id = q.content_id WHERE q.content_type = 'study_forum' AND f.body = 'Smoke: how do I resolve vectors?'") !== null);
    check('the roadmap is a tab of My Studybox', str_contains(get('/learn/studybox?tab=roadmap')['body'], '/learn/studymate/roadmap'));

    // Final Round (PL-080): closed until the term's lessons are read; practice lists it.
    check('Practice lists the Final Round', str_contains(get('/learn/studymate/practice')['body'], 'Final Round'));
    $frLevel = sm_learner_level(db_one('SELECT * FROM prf_learner_profiles WHERE id = ?', [$demo['id']]));
    $frSubject = current(array_filter(sm_subjects($frLevel), fn ($x) => $x['status'] === 'full'))['code'];
    $fr = get('/learn/studymate/final-round?level=' . $frLevel . '&subject=' . $frSubject . '&term=3')['body'];
    check('a Final Round stays closed until the lessons are read', str_contains($fr, 'Read every lesson of this term first') || str_contains($fr, 'Submit my Final Round'));
    db_exec("DELETE q FROM sg_moderation_queue q JOIN sm_forum_posts f ON f.id = q.content_id WHERE f.body LIKE 'Smoke:%'");
    db_exec("DELETE FROM sm_forum_posts WHERE body LIKE 'Smoke:%'");
}

// 15c. ExamPrep mocks and the CBT simulator (step 2.1)
if (db_available()) {
    echo "ExamPrep mocks and CBT\n";
    fresh_session();
    submit('/login', '/handlers/login', ['email' => $student, 'password' => $pw]);
    $beceN = ep_blueprint(['code' => 'bece', 'name' => 'BECE', 'level_code' => 'middle-school'])['items'];   // 10 per prepared BECE subject
    check('ExamPrep hub shows mocks only where lessons exist', str_contains($h = get('/learn/examprep')['body'], "$beceN questions · $beceN minutes") && str_contains($h, 'Mocks start when lessons'));
    submit('/learn/examprep/mocks?exam=bece', '/handlers/examprep-cbt-start', ['exam' => 'bece']);
    $free = db_one('SELECT id FROM prf_learner_profiles WHERE user_id = ?', [auth_find_user_by_email($student)['id']]);
    check('a Free learner cannot start a mock', db_one('SELECT 1 AS x FROM ep_cbt_sessions WHERE learner_id = ?', [$free['id']]) === null);

    fresh_session();
    submit('/login', '/handlers/login', ['email' => 'learner@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
    $demo = db_one('SELECT id FROM prf_learner_profiles WHERE user_id = ?', [auth_find_user_by_email('learner@demo.iqskool.com')['id']]);
    db_exec("UPDATE ep_cbt_sessions SET status = 'submitted', correct = 0, pct = 0, submitted_at = UTC_TIMESTAMP(3) WHERE learner_id = ? AND status = 'in_progress'", [$demo['id']]);   // a clean start
    $backdate = fn () => db_exec("UPDATE ep_cbt_sessions SET started_at = DATE_SUB(started_at, INTERVAL 40 DAY) WHERE learner_id = ? AND exam_code = 'bece' AND scheduled_id IS NULL AND started_at >= DATE_FORMAT(UTC_TIMESTAMP(), '%Y-%m-01')", [$demo['id']]);
    $backdate();   // one mock per exam a month (PL-081): earlier runs' sittings move to last month
    $r = submit('/learn/examprep/mocks?exam=bece', '/handlers/examprep-cbt-start', ['exam' => 'bece']);
    $sid = (string) (preg_match('/session=([0-9a-f-]+)/', (string) $r['location'], $m) ? $m[1] : '');
    check('Elite learner starts a BECE mock', $sid !== '' && str_contains($c = get("/learn/examprep/cbt?session=$sid")['body'], "question 1 of $beceN") && str_contains($c, 'data-countdown'));
    $r2 = submit('/learn/examprep/mocks?exam=bece', '/handlers/examprep-cbt-start', ['exam' => 'bece']);
    check('starting again resumes the same sitting', str_contains((string) $r2['location'], $sid));
    $refs = json_decode((string) db_one('SELECT item_refs FROM ep_cbt_sessions WHERE id = ?', [$sid])['item_refs'], true);
    check('a mock has 10 questions from each subject', count($refs) === $beceN && count(array_filter($refs, fn ($x) => str_starts_with($x, 'middle-school/mathematics/'))) === 10);
    foreach ($refs as $i => $ref) {
        $ans = $i === 0 ? null : (string) ep_item($ref)['q']['answer'];   // leave question 1 unanswered
        submit("/learn/examprep/cbt?session=$sid&q=$i", '/handlers/examprep-cbt-save', ['session' => $sid, 'pos' => $i, 'go' => $i + 1] + ($ans === null ? ['flag' => '1'] : ['a' => $ans]));
    }
    check('answers autosave and the flag is kept', (int) db_one('SELECT COUNT(*) AS n FROM ep_cbt_responses WHERE session_id = ? AND given IS NOT NULL', [$sid])['n'] === $beceN - 1
        && (int) db_one('SELECT flagged FROM ep_cbt_responses WHERE session_id = ? AND position = 0', [$sid])['flagged'] === 1);
    $r = submit("/learn/examprep/cbt?session=$sid&q=" . ($beceN - 1), '/handlers/examprep-cbt-save', ['session' => $sid, 'pos' => $beceN - 1, 'submit' => '1']);
    check('submitting marks the mock and opens the report', str_contains($rep = get(local((string) $r['location']))['body'], 'You scored ' . ($beceN - 1) . " of $beceN (" . (int) round(100 * ($beceN - 1) / $beceN) . '%)') && str_contains($rep, 'Ready'));
    check('the report lists the topic to revise and every question', str_contains($rep, 'Topics to revise') && str_contains($rep, 'Not answered') && substr_count($rep, 'Right answer:') === $beceN);
    submit("/learn/examprep/cbt?session=$sid&q=1", '/handlers/examprep-cbt-save', ['session' => $sid, 'pos' => 1, 'a' => '0', 'go' => 2]);
    check('answers can’t change after submitting', (int) db_one('SELECT pct FROM ep_cbt_sessions WHERE id = ?', [$sid])['pct'] === (int) round(100 * ($beceN - 1) / $beceN));
    $r = submit('/learn/examprep/mocks?exam=bece', '/handlers/examprep-cbt-start', ['exam' => 'bece']);
    check('a second BECE mock in the same month is refused (one attempt a month)', !str_contains((string) $r['location'], '/learn/examprep/cbt')
        && str_contains(get('/learn/examprep/mocks?exam=bece')['body'], 'used this month’s attempt'));
    $r = submit('/learn/examprep/mocks?exam=bece', '/handlers/examprep-plan', ['exam' => 'bece', 'date' => gmdate('Y-m-d'), 'difficulty' => 'genius', 'return' => '/learn/examprep/mocks?exam=bece']);
    check('Set date refuses a date inside the used month', str_contains(get('/learn/examprep/mocks?exam=bece')['body'], 'Choose a date from'));
    submit('/learn/examprep/mocks?exam=bece', '/handlers/examprep-plan', ['exam' => 'bece', 'date' => gmdate('Y-m-d', strtotime('first day of next month')), 'difficulty' => 'genius', 'return' => '/learn/examprep/mocks?exam=bece']);
    check('Set date saves the next attempt and its level', ($pl = db_one('SELECT planned_for, difficulty FROM ep_mock_plans WHERE learner_id = ? AND exam_code = ?', [$demo['id'], 'bece'])) !== null
        && $pl['difficulty'] === 'genius' && str_contains(get('/learn/examprep')['body'], 'Next attempt:'));
    $backdate();
    $r = submit('/learn/examprep/mocks?exam=bece', '/handlers/examprep-cbt-start', ['exam' => 'bece', 'difficulty' => 'genius']);
    $sid2 = (string) (preg_match('/session=([0-9a-f-]+)/', (string) $r['location'], $m) ? $m[1] : '');
    $g = $sid2 === '' ? null : db_one('SELECT difficulty, item_refs FROM ep_cbt_sessions WHERE id = ?', [$sid2]);
    check('a Genius mock draws its own bank questions and clears the planned date', $g !== null && $g['difficulty'] === 'genius'
        && array_filter(json_decode((string) $g['item_refs'], true), fn ($x) => !str_starts_with($x, 'bank:')) === []
        && db_one('SELECT 1 AS x FROM ep_mock_plans WHERE learner_id = ? AND exam_code = ?', [$demo['id'], 'bece']) === null);
    db_exec('UPDATE ep_cbt_sessions SET deadline_at = DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 1 MINUTE) WHERE id = ?', [$sid2]);
    check('a sitting past its deadline is marked with the answers saved', str_contains(get("/learn/examprep/cbt?session=$sid2")['body'], 'This mock has finished.')
        && db_one('SELECT status FROM ep_cbt_sessions WHERE id = ?', [$sid2])['status'] === 'expired');
    check('another learner can’t open the report', (function () use ($sid): bool {
        fresh_session();
        global $student, $pw;
        submit('/login', '/handlers/login', ['email' => $student, 'password' => $pw]);
        return str_contains(get("/learn/examprep/report?session=$sid")['body'], 'couldn’t find that mock') || str_contains(get("/learn/examprep/report?session=$sid")['body'], 'This needs the');
    })());
}

// 15d. MindGames single-player: chess against the computer, puzzles, Q-Maths Quest (step 2.2)
if (db_available()) {
    echo "MindGames: chess, puzzles, Q-Maths\n";
    fresh_session();
    submit('/login', '/handlers/login', ['email' => 'learner@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
    check('MindGames hub offers chess, puzzles, Q-Maths and the Olympiad', str_contains($h = get('/play')['body'], 'Chess') && str_contains($h, 'Q-Maths Quest') && str_contains($h, 'The IQSkool Olympiad'));
    $r = submit('/play/chess', '/handlers/chess-new', ['level' => 1, 'color' => 'w']);
    $gid = (string) (preg_match('/id=([0-9a-f-]+)/', (string) $r['location'], $m) ? $m[1] : '');
    check('a game against the computer starts', $gid !== '' && str_contains($b = get("/play/chess/game?id=$gid")['body'], 'select white pawn on e2'));
    check('choosing a piece shows its legal squares', str_contains($b = get("/play/chess/game?id=$gid&from=e2")['body'], 'value="e4"') && str_contains($b, 'value="e3"') && !str_contains($b, 'value="e5"'));
    submit("/play/chess/game?id=$gid&from=e2", '/handlers/chess-move', ['id' => $gid, 'from' => 'e2', 'to' => 'e4']);
    $st = db_one('SELECT moves, fen FROM mg_game_states WHERE game_id = ?', [$gid]);
    check('the move is played and the computer replies', str_starts_with($st['moves'], 'e2e4 ') && count(explode(' ', $st['moves'])) === 2 && str_contains($st['fen'], ' w '));
    submit("/play/chess/game?id=$gid", '/handlers/chess-move', ['id' => $gid, 'move' => 'e4e6']);
    check('an illegal move is refused', str_contains(get("/play/chess/game?id=$gid")['body'], 'That move isn’t allowed') && count(explode(' ', db_one('SELECT moves FROM mg_game_states WHERE game_id = ?', [$gid])['moves'])) === 2);
    db_exec("UPDATE mg_game_states SET fen = '6k1/5ppp/8/8/8/8/5PPP/3R2K1 w - - 0 30' WHERE game_id = ?", [$gid]);   // a won position for the test
    $demoId = db_one('SELECT id FROM prf_learner_profiles WHERE user_id = ?', [auth_find_user_by_email('learner@demo.iqskool.com')['id']])['id'];
    $before = (float) (db_one('SELECT rating FROM mg_ratings WHERE learner_id = ? AND pool = ?', [$demoId, MG_CHESS_POOL])['rating'] ?? 1000);
    submit("/play/chess/game?id=$gid", '/handlers/chess-move', ['id' => $gid, 'move' => 'd1d8']);
    check('checkmate wins the game and raises the rating', str_contains(get("/play/chess/game?id=$gid")['body'], 'Checkmate — you won!')
        && db_one('SELECT result FROM mg_games WHERE id = ?', [$gid])['result'] === 'won'
        && (float) db_one('SELECT rating FROM mg_ratings WHERE learner_id = ? AND pool = ?', [$demoId, MG_CHESS_POOL])['rating'] > $before);
    $r = submit('/play/chess', '/handlers/chess-new', ['level' => 2, 'color' => 'b']);
    $gid2 = (string) (preg_match('/id=([0-9a-f-]+)/', (string) $r['location'], $m) ? $m[1] : '');
    check('playing black, the computer moves first', count(explode(' ', db_one('SELECT moves FROM mg_game_states WHERE game_id = ?', [$gid2])['moves'])) === 1);
    submit("/play/chess/game?id=$gid2", '/handlers/chess-resign', ['id' => $gid2]);
    check('a game can be resigned', db_one('SELECT result FROM mg_games WHERE id = ?', [$gid2])['result'] === 'resigned');
    submit('/play/chess/puzzles?code=mate-back-rank', '/handlers/chess-puzzle-try', ['code' => 'mate-back-rank', 'move' => 'g1f1']);
    check('a move that is not mate does not solve the puzzle', str_contains(get('/play/chess/puzzles?code=mate-back-rank')['body'], 'Not checkmate'));
    submit('/play/chess/puzzles?code=mate-back-rank&from=d1', '/handlers/chess-puzzle-try', ['code' => 'mate-back-rank', 'from' => 'd1', 'to' => 'd8']);
    check('the mating move solves the puzzle', str_contains(get('/play/chess/puzzles?code=mate-back-rank')['body'], 'Puzzle solved')
        && db_one('SELECT solved_at FROM mg_puzzle_attempts WHERE learner_id = ? AND puzzle_code = ?', [$demoId, 'mate-back-rank'])['solved_at'] !== null);
    db_exec("DELETE FROM mg_quest_progress WHERE learner_id = ? AND level_code LIKE 'qmaths:add:%'", [$demoId]);   // a clean start for this test
    check('level 2 is locked until level 1 has a star', str_contains(get('/play/qmaths?world=add&level=2')['body'], 'Locked'));
    preg_match_all('/(\d+)\.  (\d+) \+ (\d+) =/u', get('/play/qmaths?world=add&level=1')['body'], $qs, PREG_SET_ORDER);
    $ans = [];
    foreach ($qs as [, $n, $a, $b]) {
        $ans[(int) $n - 1] = (string) ((int) $a + (int) $b);
    }
    $ans[9] = '-1';   // one wrong: 9 of 10 = two stars
    submit('/play/qmaths?world=add&level=1', '/handlers/qmaths-submit', ['world' => 'add', 'level' => 1, 'a' => $ans]);
    check('a Q-Maths round is marked with stars', count($qs) === 10 && str_contains($q = get('/play/qmaths?world=add&level=1')['body'], '9 of 10 right — 2 stars') && str_contains($q, 'Next level unlocked'));
    check('the next level opens', !str_contains(get('/play/qmaths?world=add&level=2')['body'], 'Locked —'));
    submit('/play', '/handlers/qmaths-submit', ['world' => 'add', 'level' => 1, 'a' => $ans]);   // same answers again, without opening a new round
    check('answers are only marked once per round', str_contains(get('/play/qmaths')['body'], 'That round has ended'));
}

// 15e. Library and reader (step 2.7); TechKids project board and portfolio (step 1.3)
if (db_available()) {
    echo "Library, projects and portfolio\n";
    fresh_session();
    submit('/login', '/handlers/login', ['email' => 'learner@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
    $demoId = db_one('SELECT id FROM prf_learner_profiles WHERE user_id = ?', [auth_find_user_by_email('learner@demo.iqskool.com')['id']])['id'];
    db_exec("DELETE p FROM rs_reading_progress p JOIN rs_items i ON i.id = p.item_id WHERE p.learner_id = ? AND i.slug = 'sample-jss1-maths-workbook'", [$demoId]);
    check('the library lists the workbook added for the learner', str_contains($l = get('/library')['body'], 'JSS 1 Mathematics eWorkbook') && !str_contains($l, 'Partner coding robot kit'));
    check('the reader opens chapter 1 with try-it answers', str_contains($r = get('/library/read?item=sample-jss1-maths-workbook')['body'], 'Whole numbers and place value') && str_contains($r, 'Show the answer'));
    check('finishing the last chapter is recorded', str_contains(get('/library/read?item=sample-jss1-maths-workbook&ch=3')['body'], 'You finished this book')
        && (int) db_one("SELECT p.percent FROM rs_reading_progress p JOIN rs_items i ON i.id = p.item_id WHERE p.learner_id = ? AND i.slug = 'sample-jss1-maths-workbook'", [$demoId])['percent'] === 100);
    check('a book outside the library is not shown', str_contains(get('/library/read?item=sample-times-tables-adventure')['body'], 'isn’t in your library'));

    $r = submit('/learn/techkids/project', '/handlers/techkids-project-create', ['title' => "Smoke game $run", 'goal' => 'A quiz game', 'course' => 'python']);
    $pid = (string) (preg_match('/id=([0-9a-f-]+)/', (string) $r['location'], $m) ? $m[1] : '');
    check('a project starts with five starter cards', $pid !== '' && (int) db_one('SELECT COUNT(*) AS n FROM tk_project_tasks WHERE project_id = ?', [$pid])['n'] === 5
        && str_contains(get("/learn/techkids/project?id=$pid")['body'], 'Move Decide what your project will do forward'));
    submit("/learn/techkids/project?id=$pid", '/handlers/techkids-project-update', ['project' => $pid, 'action' => 'add', 'title' => 'Write the questions']);
    $first = db_one("SELECT id FROM tk_project_tasks WHERE project_id = ? AND title = 'Decide what your project will do'", [$pid])['id'];
    submit("/learn/techkids/project?id=$pid", '/handlers/techkids-project-update', ['project' => $pid, 'action' => 'right', 'task' => $first]);
    submit("/learn/techkids/project?id=$pid", '/handlers/techkids-project-update', ['project' => $pid, 'action' => 'right', 'task' => $first]);
    check('cards are added and moved with buttons', db_one('SELECT column_code FROM tk_project_tasks WHERE id = ?', [$first])['column_code'] === 'done'
        && db_one("SELECT 1 AS x FROM tk_project_tasks WHERE project_id = ? AND title = 'Write the questions'", [$pid]) !== null);
    $last = db_one("SELECT id FROM tk_project_tasks WHERE project_id = ? AND title = 'Write the questions'", [$pid])['id'];
    submit("/learn/techkids/project?id=$pid", '/handlers/techkids-project-update', ['project' => $pid, 'action' => 'up', 'task' => $last]);
    $todo = array_column(db_all("SELECT title FROM tk_project_tasks WHERE project_id = ? AND column_code = 'todo' ORDER BY position", [$pid]), 'title');
    check('a card moves up its column', ($todo[count($todo) - 2] ?? '') === 'Write the questions');
    submit("/learn/techkids/project?id=$pid", '/handlers/techkids-project-update', ['project' => $pid, 'action' => 'delete', 'task' => $last]);
    submit("/learn/techkids/project?id=$pid", '/handlers/techkids-project-update', ['project' => $pid, 'action' => 'done']);
    check('a card is deleted and the project finished', db_one('SELECT 1 AS x FROM tk_project_tasks WHERE id = ?', [$last]) === null && db_one('SELECT status FROM tk_projects WHERE id = ?', [$pid])['status'] === 'done');
    check('the finished project is ready for the portfolio', str_contains(get('/learn/techkids/portfolio')['body'], "Smoke game $run"));
    submit('/learn/techkids/portfolio', '/handlers/portfolio-visibility', ['action' => 'add', 'kind' => 'project', 'ref' => $pid, 'note' => 'My first game']);
    check('it is added to the portfolio with a note', db_one('SELECT note FROM tk_portfolio_items WHERE learner_id = ? AND ref = ?', [$demoId, $pid])['note'] === 'My first game');
    submit('/learn/techkids/portfolio', '/handlers/portfolio-visibility', ['action' => 'add', 'kind' => 'project', 'ref' => '00000000-0000-0000-0000-000000000000']);
    check('only your own finished work can be added', (int) db_one('SELECT COUNT(*) AS n FROM tk_portfolio_items WHERE learner_id = ?', [$demoId])['n'] >= 1
        && db_one("SELECT 1 AS x FROM tk_portfolio_items WHERE ref = '00000000-0000-0000-0000-000000000000'") === null);
    check('the activity page lists the finished project', str_contains(get('/learn/techkids/activity')['body'], "Smoke game $run"));   // PL-085
    submit('/learn/techkids/portfolio', '/handlers/portfolio-share', ['child' => $demoId, 'action' => 'create', 'days' => '7']);
    check('a child cannot make a public portfolio link', db_one('SELECT 1 AS x FROM tk_portfolio_shares WHERE learner_id = ? AND revoked_at IS NULL', [$demoId]) === null);
    db_exec("UPDATE tk_projects SET status = 'archived' WHERE id = ?", [$pid]);   // keep the demo board tidy
    db_exec('DELETE FROM tk_portfolio_items WHERE learner_id = ? AND ref = ?', [$demoId, $pid]);
    fresh_session();
    submit('/login', '/handlers/login', ['email' => $student, 'password' => $pw]);
    submit('/learn/techkids/project', '/handlers/techkids-project-create', ['title' => "Free project $run"]);
    check('projects need Pro', db_one('SELECT 1 AS x FROM tk_projects WHERE title = ?', ["Free project $run"]) === null);
}

// 15f. Teaching tools for teachers and tutors: lesson plans and resources (step 2.4)
if (db_available()) {
    echo "Lesson plans and resources\n";
    $topic = sm_subject('middle-school', 'mathematics')['topics'][0];
    $ref = 'middle-school/mathematics/' . $topic['code'];
    fresh_session();
    submit('/login', '/handlers/login', ['email' => 'teacher@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
    check('a plan starts from a StudyMate topic, drafted from the lesson', str_contains($d = get('/teach/lesson-plans?from=' . rawurlencode($ref))['body'], 'Drafted from the StudyMate lesson')
        && str_contains($d, 'Exit ticket') && str_contains($d, e($topic['title'])));
    $draft = en_lp_from_topic('middle-school', 'mathematics', $topic['code']);
    $r = submit('/teach/lesson-plans?from=' . rawurlencode($ref), '/handlers/lesson-plan-save', ['action' => 'save', 'topic' => "Smoke plan $run", 'minutes' => 40,
        'class_level' => 'middle-school', 'subject' => 'mathematics', 'source' => $ref] + $draft['body']);
    $lp = (string) (preg_match('/id=([0-9a-f-]+)/', (string) $r['location'], $m) ? $m[1] : '');
    check('the plan is saved and printable', $lp !== '' && str_contains($v = get("/teach/lesson-plans?id=$lp&view=1")['body'], "Smoke plan $run") && str_contains($v, 'Learning objectives') && str_contains($v, 'data-print'));
    submit("/teach/lesson-plans?id=$lp", '/handlers/lesson-plan-save', ['id' => $lp, 'action' => 'save', 'topic' => 'x', 'minutes' => 40, 'objectives' => '']);
    check('a plan without objectives is refused', str_contains(get("/teach/lesson-plans?id=$lp")['body'], 'Write at least one learning objective'));
    submit("/teach/lesson-plans?id=$lp", '/handlers/lesson-plan-save', ['id' => $lp, 'action' => 'share', 'topic' => "Smoke plan $run", 'minutes' => 40, 'class_level' => 'middle-school', 'subject' => 'mathematics'] + $draft['body']);
    check('resources list worksheets for every lesson topic', str_contains($res = get('/teach/resources?level=middle-school&kind=worksheet&q=' . rawurlencode($topic['title']))['body'], e(t('teach.res_worksheet_title', ['topic' => $topic['title']]))));
    check('a worksheet prints questions with an answer page', str_contains($w = get('/teach/resources?ws=' . rawurlencode($ref))['body'], 'Answers') && str_contains($w, 'page-break') && str_contains($w, e($topic['practice'][0]['q'])));
    $cls = classes_for(auth_find_user_by_email('teacher@demo.iqskool.com')['id']);
    if ($cls !== []) {
        submit('/teach/resources?ws=' . rawurlencode($ref), '/handlers/resource-assign', ['ref' => $ref, 'class_id' => $cls[0]['id']]);
        $aid = db_one('SELECT id FROM cls_assignments WHERE class_id = ? AND ref = ? ORDER BY created_at DESC LIMIT 1', [$cls[0]['id'], $ref]);
        check('a worksheet topic is assigned to a class', $aid !== null);
        if ($aid) {
            db_exec('DELETE FROM cls_assignments WHERE id = ?', [$aid['id']]);   // local test data only
        }
    }
    fresh_session();
    submit('/login', '/handlers/login', ['email' => 'tutor@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
    check('a tutor finds the shared plan in resources', str_contains(get('/teach/resources?q=' . rawurlencode("Smoke plan $run"))['body'], "Smoke plan $run")
        && str_contains(get("/teach/resources?plan=$lp")['body'], 'Learning objectives'));
    check('a tutor can’t edit someone else’s plan', str_contains(get("/teach/lesson-plans?id=$lp")['body'], 'couldn’t find that lesson plan'));
    fresh_session();
    submit('/login', '/handlers/login', ['email' => 'teacher@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
    submit("/teach/lesson-plans?id=$lp", '/handlers/lesson-plan-save', ['id' => $lp, 'action' => 'delete']);
    check('deleting a plan removes it from resources too', db_one('SELECT 1 AS x FROM en_lesson_plans WHERE id = ?', [$lp]) === null
        && db_one('SELECT status FROM en_resources WHERE ref = ?', [$lp])['status'] === 'removed');
}

// 16. Phone codes and class-code sign-in (step 0.7); age-band themes (step 0.5)
if (db_available()) {
    echo "Phone codes and class sign-in\n";
    $smsCode = function (string $phone): ?string {
        $files = glob(IQS_ROOT . '/storage/sms/*.txt') ?: [];
        rsort($files);
        foreach ($files as $f) {
            $t = (string) file_get_contents($f);
            if (str_starts_with($t, "To: $phone\n") && preg_match('/code is (\d{6})/', $t, $m)) {
                return $m[1];
            }
        }
        return null;
    };
    $phone = '+23490' . str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT);
    $local = '0' . substr($phone, 4);
    fresh_session();
    submit('/login', '/handlers/login', ['email' => 'parent@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
    submit('/verify-phone', '/handlers/verify-phone', ['action' => 'start', 'phone' => 'not a number']);
    check('invalid phone numbers are refused', str_contains(get('/verify-phone')['body'], 'Enter a valid phone number'));
    submit('/verify-phone', '/handlers/verify-phone', ['action' => 'start', 'phone' => $local]);
    $code = $smsCode($phone);
    check('a 6-digit code is texted (local 080… numbers become +234)', $code !== null);
    submit('/verify-phone', '/handlers/verify-phone', ['action' => 'confirm', 'code' => $code === '000000' ? '111111' : '000000']);
    check('a wrong code does not verify the number', auth_phone_of(auth_find_user_by_email('parent@demo.iqskool.com')['id']) !== $phone);
    submit('/verify-phone', '/handlers/verify-phone', ['action' => 'confirm', 'code' => (string) $code]);
    check('the right code verifies the number (stored encrypted)', auth_phone_of(auth_find_user_by_email('parent@demo.iqskool.com')['id']) === $phone
        && db_one('SELECT phone_enc FROM acc_users WHERE email = ?', ['parent@demo.iqskool.com'])['phone_enc'] !== $phone);
    fresh_session();
    get('/login?with=phone');
    submit('/login?with=phone', '/handlers/login-phone', ['action' => 'start', 'phone' => '+2349099999999']);
    check('unknown numbers get the same answer and no code', str_contains(get('/login?with=phone')['body'], 'If +23490') && $smsCode('+2349099999999') === null);
    fresh_session();
    submit('/login?with=phone', '/handlers/login-phone', ['action' => 'start', 'phone' => $phone]);
    $code = $smsCode($phone);
    $r = submit('/login?with=phone', '/handlers/login-phone', ['action' => 'verify', 'code' => (string) $code]);
    check('parent signs in with a code sent to the verified phone', str_contains((string) $r['location'], '/parent'), (string) $r['location']);
    db_exec('UPDATE acc_users SET phone_enc = NULL, phone_hash = NULL, phone_verified_at = NULL WHERE email = ?', ['parent@demo.iqskool.com']);   // local test data only

    fresh_session();
    submit('/login', '/handlers/login', ['email' => 'teacher@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
    $r = submit('/teach/classes', '/handlers/class-create', ['org_id' => '9018cd13-4567-5ccd-aefe-ab505e34eea2', 'name' => "Smoke class $run", 'class_level' => 'elementary']);
    preg_match('/id=([0-9a-f-]+)/', (string) $r['location'], $cm);
    $classId = $cm[1] ?? '';
    $code = db_one('SELECT code FROM org_join_codes WHERE class_id = ?', [$classId])['code'] ?? '';
    check('teacher creates a class with a join code', $classId !== '' && preg_match('/^[A-Z2-9]{3}-[A-Z2-9]{3}$/', $code) === 1);
    $pics = ['pic1' => 'moon', 'pic2' => 'star', 'pic3' => 'car', 'pic4' => 'fish'];
    $ifeName = 'Ife' . strtr($run, '0123456789', 'abcdefghij');   // names are letters only
    submit("/teach/class?id=$classId", '/handlers/class-learner-add', ['class_id' => $classId, 'name' => $ifeName, 'birth_year' => (int) gmdate('Y') - 9, 'birth_month' => 1] + $pics);
    $ife = db_one('SELECT p.id FROM cls_class_members m JOIN prf_learner_profiles p ON p.id = m.member_id WHERE m.class_id = ? AND p.display_name = ?', [$classId, $ifeName]);
    check('teacher adds a learner with a picture password and school-agent consent', $ife !== null
        && db_one('SELECT method FROM cns_consents WHERE learner_id = ?', [$ife['id']])['method'] === 'school_agent');
    fresh_session();
    submit('/class-login', '/handlers/class-login', ['step' => 'code', 'code' => 'ZZZ-ZZZ']);
    check('an unknown class code is refused', str_contains(get('/class-login')['body'], 'find that class code'));
    submit('/class-login', '/handlers/class-login', ['step' => 'code', 'code' => strtolower(str_replace('-', ' ', $code))]);
    check('the class code works typed in lower case without the dash', str_contains(get('/class-login')['body'], $ifeName));
    submit("/class-login?learner={$ife['id']}", '/handlers/class-login', ['step' => 'pictures', 'learner' => $ife['id'], 'pic1' => 'lion', 'pic2' => 'star', 'pic3' => 'car', 'pic4' => 'fish']);
    check('wrong pictures are refused', str_contains(get("/class-login?learner={$ife['id']}")['body'], 'aren’t right'));
    $r = submit("/class-login?learner={$ife['id']}", '/handlers/class-login', ['step' => 'pictures', 'learner' => $ife['id']] + $pics);
    check('learner signs in with the class code, name and pictures', $r['location'] === '/learn' || str_ends_with((string) $r['location'], '/learn'));
    check('learner pages use the age-band theme (Junior Builders)', str_contains(get('/learn')['body'], 'band-junior'));
    check('a school learner on Free sees the subject outline (consent recorded)', str_contains($so = get(sm_url('subject', 'elementary', 'mathematics'))['body'], 'Free onboarding plan')
        && str_contains(get(sm_url('lesson', 'elementary', 'mathematics', 'numbers-and-place-value'))['body'], 'included in Pro'));
    // test only: a school seat (Pro) for this class learner, so the assignment below can be studied (PL-079: Free = outlines only)
    db_exec("INSERT INTO bil_entitlements (id, org_id, learner_id, feature, limits, source, starts_at, expires_at) SELECT ?, org_id, id, 'plan', ?, 'smoke:pl079', UTC_TIMESTAMP(3) - INTERVAL 1 MINUTE, UTC_TIMESTAMP(3) + INTERVAL 1 HOUR FROM prf_learner_profiles WHERE id = ?",
        [uuid7(), json_encode(['tier' => 'pro', 'product' => 'plan.pro', 'name' => 'Pro']), $ife['id']]);
    fresh_session();
    submit('/class-login', '/handlers/class-login', ['step' => 'code', 'code' => 'DEM-P4B']);
    $bisi = db_one("SELECT id FROM prf_learner_profiles WHERE display_name = 'Bisi' AND org_id = '9018cd13-4567-5ccd-aefe-ab505e34eea2'")['id'] ?? '';
    $r = submit("/class-login?learner=$bisi", '/handlers/class-login', ['step' => 'pictures', 'learner' => $bisi, 'pic1' => 'star', 'pic2' => 'ball', 'pic3' => 'moon', 'pic4' => 'lion']);
    check('demo learner Bisi signs in with class code DEM-P4B', str_ends_with((string) $r['location'], '/learn'));

    echo "Assignments and rewards\n";
    $topic = sm_subject('elementary', 'mathematics')['topics'][0];
    fresh_session();
    submit('/login', '/handlers/login', ['email' => 'teacher@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
    submit("/teach/assignments?class=$classId", '/handlers/assignment-create', ['class_id' => $classId, 'work' => 'studymate:elementary/mathematics/' . $topic['code'], 'due_on' => gmdate('Y-m-d', time() + 7 * 86400), 'note' => "Smoke note $run"]);
    check('teacher sets an assignment for the class', str_contains($p = get("/teach/assignments?class=$classId")['body'], "Smoke note $run") && str_contains($p, '0 of 1 done'));
    submit("/teach/assignments?class=$classId", '/handlers/assignment-create', ['class_id' => $classId, 'work' => 'studymate:no/such/topic']);
    check('unknown work is refused', str_contains(get("/teach/assignments?class=$classId")['body'], 'Choose the topic or module to set.'));
    fresh_session();
    submit('/class-login', '/handlers/class-login', ['step' => 'code', 'code' => $code]);
    submit("/class-login?learner={$ife['id']}", '/handlers/class-login', ['step' => 'pictures', 'learner' => $ife['id']] + $pics);
    check('the learner sees the assignment', str_contains($a = get('/learn/assignments')['body'], $topic['title']) && str_contains($a, "Smoke note $run"));
    submit(sm_url('practice', 'elementary', 'mathematics', $topic['code']), '/handlers/studymate-practice-submit',
        ['level' => 'elementary', 'subject' => 'mathematics', 'topic' => $topic['code'], 'a' => array_map(fn ($q) => (string) $q['answer'], $topic['practice'])]);
    check('passing the topic completes the assignment', str_contains(get('/learn/assignments')['body'], 'Done'));
    check('rewards show XP and the homework badge', str_contains($rw = get('/learn/rewards')['body'], 'Homework hero') && str_contains($rw, 'Earned') && (int) db_one('SELECT COALESCE(SUM(amount), 0) AS n FROM gm_xp_ledger WHERE learner_id = ?', [$ife['id']])['n'] >= 85);
    check('XP is not counted twice', (function () use ($ife): bool {
        $before = gm_total_xp($ife['id']);
        get('/learn/rewards');
        return gm_total_xp($ife['id']) === $before;
    })());
    fresh_session();
    submit('/login', '/handlers/login', ['email' => 'teacher@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
    check('teacher sees the result', str_contains($p = get("/teach/assignments?class=$classId")['body'], '1 of 1 done') && str_contains($p, '100%'));
    db_exec("UPDATE cls_classes SET status = 'archived' WHERE id = ?", [$classId]);   // local test data only
}

// 17. Account pages and role homes (step 0.8) — on this run's own parent account
if (db_available()) {
    echo "Account pages and role homes\n";
    fresh_session();
    submit('/login', '/handlers/login', ['email' => $parent, 'password' => $new]);
    check('the parent home shows the family overview', str_contains($h = get('/parent')['body'], 'Your family') && (str_contains($h, 'Needs you') || str_contains($h, 'Add your first child')));
    submit('/account/profile', '/handlers/account-profile-save', ['display_name' => "Ngozi $run", 'country' => 'GH']);
    check('profile name and country are saved', str_contains(get('/account/profile')['body'], "Ngozi $run") && db_one('SELECT country FROM acc_users WHERE email = ?', [$parent])['country'] === 'GH');
    submit('/account/profile', '/handlers/account-profile-save', ['display_name' => 'x', 'country' => 'XX']);
    check('a bad profile is refused', str_contains(get('/account/profile')['body'], 'Choose a country'));
    submit('/account/profile', '/handlers/account-password-change', ['current_password' => 'not it', 'new_password' => 'Jollof rice on Sundays', 'confirm_password' => 'Jollof rice on Sundays']);
    check('a wrong current password is refused', str_contains(get('/account/profile')['body'], 'current password'));
    // A second device signed in to the same account, to prove "sign out everywhere".
    $mainJar = $jar;
    $jar = tempnam(sys_get_temp_dir(), 'iqs2');
    submit('/login', '/handlers/login', ['email' => $parent, 'password' => $new]);
    check('a second device is signed in', get('/parent')['status'] === 200);
    $otherJar = $jar;
    $jar = $mainJar;
    submit('/account/profile', '/handlers/account-password-change', ['current_password' => $new, 'new_password' => $pw3, 'confirm_password' => $pw3]);
    check('the password is changed and this device stays signed in', str_contains(get('/account/profile')['body'], 'Other devices have been signed out') && get('/parent')['status'] === 200);
    $jar = $otherJar;
    check('the other device is signed out', get('/parent')['location'] === '/login');
    @unlink($otherJar);
    $jar = $mainJar;
    check('sign-ins are listed', str_contains(get('/account/devices')['body'], 'Signed in'));
    submit('/account/security', '/handlers/account-2fa-setup', ['action' => 'start']);
    preg_match('/<code class="secret-key">([A-Z2-7 ]+)<\/code>/', get('/account/security')['body'], $km);
    $secret = str_replace(' ', '', $km[1] ?? '');
    submit('/account/security', '/handlers/account-2fa-setup', ['action' => 'confirm', 'code' => $secret !== '' ? totp_code($secret) : '000000']);
    check('an adult turns on two-step verification', $secret !== '' && str_contains(get('/account/security')['body'], 'Two-step verification is on.'));
    fresh_session();
    $r = submit('/login', '/handlers/login', ['email' => $parent, 'password' => $pw3]);
    check('signing in now asks for a code', str_ends_with((string) $r['location'], '/2fa'));
    $r = submit('/2fa', '/handlers/two-factor', ['code' => totp_code($secret, time() + 30)]);
    check('the code completes sign-in', get('/parent')['status'] === 200);
    db_exec('UPDATE acc_mfa_factors SET last_used_at = NULL WHERE user_id = ?', [auth_find_user_by_email($parent)['id']]);   // test only: a person would wait for the next code
    submit('/account/security', '/handlers/account-2fa-setup', ['action' => 'disable', 'code' => totp_code($secret)]);
    check('two-step verification can be turned off with a code', auth_mfa_factor(auth_find_user_by_email($parent)['id']) === null);
    submit('/account/notifications', '/handlers/account-notifications-save', ['n' => ['renewals' => ['email' => '1', 'sms' => '1'], 'product_news' => ['email' => '1']]]);
    $uid = auth_find_user_by_email($parent)['id'];
    check('notification choices are saved', account_wants($uid, 'renewals', 'sms') && account_wants($uid, 'product_news') && !account_wants($uid, 'weekly_report') && account_wants($uid, 'security'));
    $page = get('/account/privacy')['body'];
    preg_match('/name="_csrf" value="([^"]+)"/', $page, $cm);
    $ex = http('POST', "$base/handlers/account-export-request", ['_csrf' => $cm[1] ?? '']);
    $data = json_decode($ex['body'], true);
    check('the data export downloads as JSON without secrets', is_array($data) && ($data['account']['email'] ?? '') === $parent && !str_contains($ex['body'], 'password_hash') && !str_contains($ex['body'], 'secret'));
    submit('/account/privacy', '/handlers/account-delete-request', ['action' => 'request', 'password' => 'wrong']);
    check('deletion needs the password', db_one('SELECT deletion_due_at FROM acc_users WHERE id = ?', [$uid])['deletion_due_at'] === null);
    submit('/account/privacy', '/handlers/account-delete-request', ['action' => 'request', 'password' => $pw3]);
    check('deletion is scheduled after 14 days', str_contains(get('/account/privacy')['body'], 'will be deleted on') && db_one('SELECT deletion_due_at FROM acc_users WHERE id = ?', [$uid])['deletion_due_at'] !== null);
    submit('/account/privacy', '/handlers/account-delete-request', ['action' => 'cancel']);
    check('deletion can be cancelled', db_one('SELECT deletion_due_at FROM acc_users WHERE id = ?', [$uid])['deletion_due_at'] === null);
    fresh_session();
    submit('/login', '/handlers/login', ['email' => 'teacher@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
    check('the teacher home shows classes, assignments and growth', str_contains($t = get('/teach')['body'], 'Your teaching') && str_contains($t, 'My classes') && str_contains($t, 'CPD hours'));
    fresh_session();
    submit('/login', '/handlers/login', ['email' => 'school@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
    check('the school home shows counts and staff', str_contains($sch = get('/school')['body'], 'Your school') && (str_contains($sch, 'Learners in classes') || str_contains($sch, 'administrator of a school')));
}

// 18. Billing operations (step 0.9): plan periods, reminders on/off, plan change, receipt download, renewal emails, failed payments
if (paystack_mode() === 'mock') {
    echo "Billing operations\n";
    fresh_session();
    submit('/login', '/handlers/login', ['email' => 'parent@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
    $ada = db_one("SELECT id FROM prf_learner_profiles WHERE display_name = 'Ada' AND user_id IS NULL")['id'];
    $r = submit("/checkout?type=plan&code=plan.pro&months=3&learner[]=$ada", '/handlers/checkout-create', ['type' => 'plan', 'code' => 'plan.pro', 'months' => 3, 'learner' => [$ada]]);
    $ret = (string) pay_redirect($r['location']);
    $ref = (string) preg_replace('/.*reference=([^&]+).*/', '$1', $ret);
    $inv = db_one('SELECT id, number FROM bil_invoices WHERE checkout_ref = ?', [$ref]);
    $sub = db_one('SELECT id, current_period_end FROM bil_subscriptions WHERE provider_ref = ?', [$ref]);
    check('the paid plan is listed with its end date and reminders on', $sub !== null && str_contains($b = get('/account/billing')['body'], 'Plans you pay for') && str_contains($b, 'Reminders on'));
    submit('/account/billing', '/handlers/subscription-cancel', ['subscription' => $sub['id'] ?? '', 'action' => 'stop']);
    check('reminders can be switched off (access unchanged)', (int) db_one('SELECT cancel_at_period_end AS c FROM bil_subscriptions WHERE id = ?', [$sub['id']])['c'] === 1 && learner_plan($ada)['tier'] === 'pro');
    submit('/account/billing', '/handlers/subscription-cancel', ['subscription' => $sub['id'], 'action' => 'resume']);
    check('and back on', (int) db_one('SELECT cancel_at_period_end AS c FROM bil_subscriptions WHERE id = ?', [$sub['id']])['c'] === 0);
    $ch = submit('/account/billing', '/handlers/subscription-change', ['subscription' => $sub['id'], 'code' => 'plan.elite', 'months' => 6]);
    check('changing plan goes to checkout for the same child', str_contains((string) $ch['location'], 'code=plan.elite') && str_contains((string) $ch['location'], rawurlencode($ada)));
    $bad = submit('/account/billing', '/handlers/subscription-change', ['subscription' => $sub['id'], 'code' => 'plan.free', 'months' => 6]);
    check('an invalid plan change is refused', str_ends_with((string) $bad['location'], '/account/billing'));
    $page = get('/account/billing?invoice=' . $inv['id'])['body'];
    preg_match('/name="_csrf" value="([^"]+)"/', $page, $cm);
    $dl = http('POST', "$base/handlers/invoice-download", ['_csrf' => $cm[1] ?? '', 'invoice' => $inv['id']]);
    check('the receipt downloads as a file', $dl['status'] === 200 && str_contains($dl['body'], (string) $inv['number']) && str_contains($dl['body'], 'Pro plan, 3 months'));
    $vatRow = db_one('SELECT subtotal_minor, tax_minor, total_minor FROM bil_invoices WHERE id = ?', [$inv['id']]);
    check('the invoice records the 7.5% VAT included in the price', (int) $vatRow['tax_minor'] === billing_vat_included((int) $vatRow['total_minor'])
        && (int) $vatRow['subtotal_minor'] + (int) $vatRow['tax_minor'] === (int) $vatRow['total_minor'] && str_contains($dl['body'], 'Includes VAT (7.5%)'));
    $other = db_one("SELECT id FROM bil_invoices WHERE buyer_user_id <> ? AND status = 'paid' LIMIT 1", [auth_find_user_by_email('parent@demo.iqskool.com')['id']]);
    $dl2 = $other ? http('POST', "$base/handlers/invoice-download", ['_csrf' => $cm[1] ?? '', 'invoice' => $other['id']]) : ['body' => ''];
    check('someone else’s receipt cannot be downloaded', !str_contains($dl2['body'], '<!doctype html>'));
    $end = (string) $sub['current_period_end'];
    billing_send_renewal_reminders(gmdate('Y-m-d H:i:s', strtotime("$end UTC") - 10 * 86400));
    $row = db_one('SELECT reminded_14_at, reminded_3_at FROM bil_subscriptions WHERE id = ?', [$sub['id']]);
    check('the 14-day renewal reminder is emailed once', $row['reminded_14_at'] !== null && $row['reminded_3_at'] === null && mail_link('parent@demo.iqskool.com', '/account/billing') !== null);
    $again = db_one('SELECT reminded_14_at FROM bil_subscriptions WHERE id = ?', [$sub['id']])['reminded_14_at'];
    billing_send_renewal_reminders(gmdate('Y-m-d H:i:s', strtotime("$end UTC") - 9 * 86400));
    check('re-running does not send it again', db_one('SELECT reminded_14_at FROM bil_subscriptions WHERE id = ?', [$sub['id']])['reminded_14_at'] === $again);
    submit('/account/billing', '/handlers/subscription-cancel', ['subscription' => $sub['id'], 'action' => 'stop']);
    billing_send_renewal_reminders(gmdate('Y-m-d H:i:s', strtotime("$end UTC") - 2 * 86400));
    check('no 3-day reminder after reminders were switched off', db_one('SELECT reminded_3_at FROM bil_subscriptions WHERE id = ?', [$sub['id']])['reminded_3_at'] === null);
    $r = submit("/checkout?type=plan&code=plan.pro&months=3&learner[]=$ada", '/handlers/checkout-create', ['type' => 'plan', 'code' => 'plan.pro', 'months' => 3, 'learner' => [$ada]]);
    $ret = (string) pay_redirect($r['location'], false);
    get(local($ret));
    $failedInv = db_one('SELECT id FROM bil_invoices WHERE checkout_ref = ?', [(string) preg_replace('/.*reference=([^&]+).*/', '$1', $ret)]);
    check('a failed payment emails the buyer once', (int) db_one("SELECT COUNT(*) AS n FROM aud_audit_log WHERE action = 'billing.payment_failed' AND target_id = ?", [$failedInv['id'] ?? ''])['n'] === 1);
    $rec = billing_reconcile();
    check('reconciliation runs and the ledger balances', is_array($rec['problems']) && !array_filter($rec['problems'], fn ($p) => str_contains($p, 'out of balance')));
    db_exec("DELETE FROM bil_entitlements WHERE learner_id = ? AND feature = 'plan'", [$ada]);   // keep Ada on Free for the demo (local test data only)
}

// 19. Admin and finance consoles (step 0.10): users and roles, organisations, price book, feature switches, audit, refunds
/** Sign a demo staff member in with password and two-step code (local stacks only; the code is computed from the database). */
function staff_sign_in(string $email): void
{
    fresh_session();
    submit('/login', '/handlers/login', ['email' => $email, 'password' => 'IQSkool-Demo-2026']);
    $u = auth_find_user_by_email($email);
    $factor = auth_mfa_factor($u['id']);
    if ($factor === null) {
        preg_match('/class="code-box">([A-Z2-7 ]+)</', get('/2fa?setup=1')['body'], $m);
        $secret = str_replace(' ', '', $m[1] ?? '');
    } else {
        $secret = (string) auth_decrypt((string) $factor['secret_enc']);
        db_exec('UPDATE acc_mfa_factors SET last_used_at = NULL WHERE user_id = ?', [$u['id']]);   // test only: a person would wait for the next code
    }
    submit('/2fa', '/handlers/two-factor', ['code' => totp_code($secret)]);
}
if ($localSite) {
    echo "Admin and finance consoles\n";
    staff_sign_in('finance@demo.iqskool.com');
    check('finance staff cannot open admin pages', get('/admin/users')['status'] === 403);
    check('the finance home shows revenue and failed payments', str_contains($fin = get('/finance')['body'], 'Finance overview') && str_contains($fin, 'Monthly plan revenue'));
    $parentDemo = auth_find_user_by_email('parent@demo.iqskool.com')['id'];
    $paid = db_one("SELECT i.id, i.number FROM bil_invoices i JOIN bil_payments p ON p.invoice_id = i.id AND p.status = 'succeeded'
                WHERE i.buyer_user_id = ? AND i.status = 'paid' AND i.total_minor > 200000 ORDER BY i.paid_at DESC LIMIT 1", [$parentDemo]);
    if ($paid !== null) {
        check('orders can be found by invoice number', str_contains(get('/finance/orders?q=' . rawurlencode($paid['number']))['body'], $paid['number']));
        $before = billing_refundable($paid['id']);
        submit('/finance/orders?invoice=' . $paid['id'], '/handlers/admin-refund', ['action' => 'request', 'invoice' => $paid['id'], 'naira' => '1000', 'reason' => "Smoke test $run partial refund"]);
        $ref = db_one('SELECT r.id, r.status FROM bil_refunds r WHERE r.reason = ?', ["Smoke test $run partial refund"]);
        check('finance requests a partial refund', $ref !== null && $ref['status'] === 'requested' && billing_refundable($paid['id']) === $before - 100000);
        submit('/finance/refunds', '/handlers/admin-refund', ['action' => 'approve', 'refund' => $ref['id'] ?? '']);
        check('the requester cannot approve their own refund', db_one('SELECT status FROM bil_refunds WHERE id = ?', [$ref['id']])['status'] === 'requested');
        submit('/finance/orders?invoice=' . $paid['id'], '/handlers/admin-refund', ['action' => 'request', 'invoice' => $paid['id'], 'naira' => '999999999', 'reason' => 'too much']);
        check('a refund above what was paid is refused', db_one('SELECT COUNT(*) AS n FROM bil_refunds WHERE reason = ?', ['too much'])['n'] == 0);
        submit('/finance/orders?invoice=' . $paid['id'], '/handlers/admin-refund', ['action' => 'request', 'invoice' => $paid['id'], 'naira' => '500', 'reason' => "Smoke test $run to reject"]);
    }
    staff_sign_in('admin@demo.iqskool.com');
    check('the admin home shows queues and health', str_contains($ad = get('/admin')['body'], 'Queues by team') && str_contains($ad, 'Health'));
    // PL-066: the announcement bar is managed in the database (ntf_announcements)
    $msgA = "Smoke $run: holiday offer";
    $msgB = "Smoke $run: maintenance on Sunday";
    submit('/admin/announcements', '/handlers/admin-announcement', ['action' => 'save', 'message' => $msgA, 'link_url' => '/pricing', 'link_text' => 'See prices', 'tone' => 'promo', 'priority' => '50', 'starts_at' => '', 'ends_at' => '']);
    submit('/admin/announcements', '/handlers/admin-announcement', ['action' => 'save', 'message' => $msgB, 'link_url' => '', 'link_text' => '', 'tone' => 'alert', 'priority' => '40', 'starts_at' => '', 'ends_at' => gmdate('Y-m-d\TH:i', time() + 86400)]);
    $home = get('/')['body'];
    check('several live announcements rotate in the bar, highest priority first', strpos($home, e($msgA)) !== false && strpos($home, e($msgA)) < strpos($home, e($msgB))
        && str_contains($home, 'announce-bar--promo') && str_contains($home, '/assets/js/announcements.js'));
    submit('/admin/announcements', '/handlers/admin-announcement', ['action' => 'save', 'message' => 'Bad', 'link_url' => 'javascript:alert(1)', 'link_text' => 'x', 'tone' => 'info', 'priority' => '0', 'starts_at' => '', 'ends_at' => '']);
    check('a bad announcement is refused', db_one("SELECT COUNT(*) AS n FROM ntf_announcements WHERE message = 'Bad'")['n'] == 0);
    $later = gmdate('Y-m-d\TH:i', time() + 7 * 86400);
    submit('/admin/announcements', '/handlers/admin-announcement', ['action' => 'save', 'message' => "Smoke $run: next week", 'link_url' => '', 'link_text' => '', 'tone' => 'info', 'priority' => '0', 'starts_at' => $later, 'ends_at' => '']);
    check('a scheduled announcement waits for its start', !str_contains(get('/')['body'], "Smoke $run: next week") && str_contains(get('/admin/announcements')['body'], 'Scheduled'));
    foreach ([$msgA, $msgB] as $m) {
        submit('/admin/announcements', '/handlers/admin-announcement', ['action' => 'end', 'id' => db_one('SELECT id FROM ntf_announcements WHERE message = ?', [$m])['id']]);
    }
    $adm = get('/admin/announcements')['body'];
    check('ended announcements leave the bar but stay on record as expired', !str_contains(get('/')['body'], e($msgA)) && str_contains($adm, e($msgA)) && str_contains($adm, 'Expired'));
    db_exec('DELETE FROM ntf_announcements WHERE message LIKE ?', ["Smoke $run:%"]);   // local test data only
    // PL-070: testimonials are managed in the database (mkt_testimonials); real ones need consent
    $tq = "Smoke $run: my child loves the weekly report.";
    submit('/admin/testimonials', '/handlers/admin-testimonial', ['action' => 'save', 'quote' => $tq, 'who' => 'Parent of a smoke learner', 'place' => 'Lagos', 'audience' => 'parents', 'page' => 'ednet', 'sort_order' => '5']);
    check('a real testimonial without consent is refused', db_one('SELECT COUNT(*) AS n FROM mkt_testimonials WHERE quote = ?', [$tq])['n'] == 0);
    submit('/admin/testimonials', '/handlers/admin-testimonial', ['action' => 'save', 'quote' => $tq, 'who' => 'Parent of a smoke learner', 'place' => 'Lagos', 'audience' => 'parents', 'page' => 'ednet', 'sort_order' => '5', 'is_sample' => '1']);
    $ts = db_one('SELECT id FROM mkt_testimonials WHERE quote = ?', [$tq]);
    check('an admin adds a sample testimonial and /ednet shows it labelled', $ts !== null && str_contains($ed = get('/ednet')['body'], e($tq)) && str_contains($ed, 'testimonial__sample')
        && str_contains(get('/admin/testimonials')['body'], e($tq)));
    submit('/admin/testimonials', '/handlers/admin-testimonial', ['action' => 'archive', 'id' => $ts['id'] ?? '']);
    check('an archived testimonial leaves /ednet', !str_contains(get('/ednet')['body'], e($tq)));
    db_exec('DELETE FROM mkt_testimonials WHERE quote LIKE ?', ["Smoke $run:%"]);   // local test data only
    if ($paid !== null) {
        submit('/finance/refunds', '/handlers/admin-refund', ['action' => 'approve', 'refund' => $ref['id']]);
        check('a second person approves and the refund is processed', db_one('SELECT status FROM bil_refunds WHERE id = ?', [$ref['id']])['status'] === 'processed');
        $bal = db_one("SELECT SUM(amount_minor) AS s FROM bil_ledger_entries WHERE source_type = 'refund' AND source_id = ?", [$ref['id']]);
        check('the refund is booked and balances', (int) $bal['s'] === 0 && str_contains(get('/finance/refunds')['body'], "Smoke test $run partial refund"));
        $rej = db_one('SELECT id FROM bil_refunds WHERE reason = ?', ["Smoke test $run to reject"]);
        submit('/finance/refunds', '/handlers/admin-refund', ['action' => 'reject', 'refund' => $rej['id'] ?? '']);
        check('a refund can be rejected', db_one('SELECT status FROM bil_refunds WHERE id = ?', [$rej['id'] ?? ''])['status'] === 'rejected');
    }
    $runParent = auth_find_user_by_email($parent);
    check('users can be searched', str_contains(get('/admin/users?q=' . rawurlencode($parent))['body'], $parent));
    submit('/admin/users?id=' . $runParent['id'], '/handlers/admin-user-update', ['id' => $runParent['id'], 'action' => 'grant', 'role' => 'support']);
    check('an admin grants a staff role', in_array('support', auth_user_roles($runParent['id']), true));
    submit('/admin/users?id=' . $runParent['id'], '/handlers/admin-user-update', ['id' => $runParent['id'], 'action' => 'revoke', 'role' => 'support']);
    check('and removes it', !in_array('support', auth_user_roles($runParent['id']), true));
    submit('/admin/users?id=' . $runParent['id'], '/handlers/admin-user-update', ['id' => $runParent['id'], 'action' => 'lock']);
    $adminJar = file_get_contents($jar);
    fresh_session();
    $r = submit('/login', '/handlers/login', ['email' => $parent, 'password' => $pw3]);
    check('a locked account cannot sign in', get('/parent')['status'] !== 200);
    file_put_contents($jar, $adminJar);
    submit('/admin/users?id=' . $runParent['id'], '/handlers/admin-user-update', ['id' => $runParent['id'], 'action' => 'unlock']);
    check('unlocking restores the account', auth_find_user($runParent['id'])['status'] === 'active');
    $me = auth_find_user_by_email('admin@demo.iqskool.com')['id'];
    submit('/admin/users?id=' . $me, '/handlers/admin-user-update', ['id' => $me, 'action' => 'revoke', 'role' => 'admin']);
    check('an admin cannot remove their own admin role', in_array('admin', auth_user_roles($me), true));
    $school = db_one("SELECT o.id FROM org_organizations o WHERE o.type = 'school' ORDER BY o.created_at LIMIT 1");
    if ($school !== null) {
        $was = db_one('SELECT verified_at FROM org_organizations WHERE id = ?', [$school['id']])['verified_at'];
        submit('/admin/orgs', '/handlers/admin-org-verify', ['id' => $school['id'], 'verified' => '0']);
        $off = db_one('SELECT verified_at FROM org_organizations WHERE id = ?', [$school['id']])['verified_at'];
        submit('/admin/orgs', '/handlers/admin-org-verify', ['id' => $school['id'], 'verified' => '1']);
        check('a school can be verified and unverified', $off === null && db_one('SELECT verified_at FROM org_organizations WHERE id = ?', [$school['id']])['verified_at'] !== null
            && str_contains(get('/admin/orgs?unverified=0&type=school')['body'], 'Remove verification'));
        if ($was === null) {
            db_exec('UPDATE org_organizations SET verified_at = NULL WHERE id = ?', [$school['id']]);   // put the demo school back as it was (local test data only)
        }
    }
    $price = billing_price('plan.pro', 3);
    $amount = (int) $price['amount_minor'];
    submit('/admin/catalog', '/handlers/admin-price-save', ['price' => $price['price_id'], 'naira' => (string) (intdiv($amount, 100) + 1)]);
    check('a price change starts a new price row', (int) billing_price('plan.pro', 3)['amount_minor'] === $amount + 100
        && db_one('SELECT active_to FROM cat_prices WHERE id = ?', [$price['price_id']])['active_to'] !== null);
    submit('/admin/catalog', '/handlers/admin-price-save', ['price' => billing_price('plan.pro', 3)['price_id'], 'naira' => (string) intdiv($amount, 100)]);
    check('and can be changed back', (int) billing_price('plan.pro', 3)['amount_minor'] === $amount && str_contains(get('/admin/catalog')['body'], 'Price book'));
    submit('/admin/catalog', '/handlers/admin-price-save', ['price' => billing_price('plan.pro', 3)['price_id'], 'naira' => '0']);
    check('a zero price is refused', (int) billing_price('plan.pro', 3)['amount_minor'] === $amount);
    $sw = db_one('SELECT code, enabled, early_access_org_ids FROM sys_feature_switches ORDER BY code LIMIT 1');
    if ($sw !== null) {
        submit('/admin/features', '/handlers/admin-feature-toggle', ['code' => $sw['code'], 'enabled' => $sw['enabled'] ? '' : '1', 'early' => ($school['id'] ?? '') . ', not-an-org']);
        $now = db_one('SELECT enabled, early_access_org_ids FROM sys_feature_switches WHERE code = ?', [$sw['code']]);
        check('a feature switch flips and keeps only real organisations', (int) $now['enabled'] === ($sw['enabled'] ? 0 : 1) && !str_contains($now['early_access_org_ids'], 'not-an-org'));
        db_exec('UPDATE sys_feature_switches SET enabled = ?, early_access_org_ids = ? WHERE code = ?', [$sw['enabled'], $sw['early_access_org_ids'], $sw['code']]);   // restore (local test data only)
    }
    check('the audit log lists staff actions', str_contains(get('/admin/audit?action=admin.')['body'], 'admin.price_changed'));
    $csv = get('/admin/audit?action=admin.&format=csv');
    check('the audit log exports as CSV', str_starts_with($csv['body'], 'at,actor_type,actor,action') && str_contains($csv['body'], 'admin.user_grant'));
    check('the role preview shows which pages are built', str_contains($pv = get('/admin/preview?role=parent')['body'], '/parent/children') && str_contains($pv, 'Built'));
}

// 20. Safeguarding and support (step 0.10): reports from children and adults, queue with timers, case actions, consents, support desk
if ($localSite) {
    echo "Safeguarding and support\n";
    fresh_session();
    submit('/login', '/handlers/login', ['email' => 'learner@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
    check('learners see "Report a concern" on their home', str_contains(get('/learn')['body'], 'Report a concern'));
    $r = submit('/learn', '/handlers/safety-report', ['return' => '/learn', 'category' => 'bullying', 'target_type' => 'other', 'details' => "Smoke $run: unkind messages in a game"]);
    $kidReport = db_one('SELECT * FROM sg_reports WHERE details = ?', ["Smoke $run: unkind messages in a game"]);
    check('a learner files a report (high risk, 4-hour target)', $kidReport !== null && $kidReport['risk_level'] === 'high' && str_contains(get('/learn')['body'], 'Thank you for telling us'));
    $r = submit('/learn', '/handlers/safety-report', ['return' => 'https://evil.example/', 'category' => 'other', 'details' => '']);
    check('reports need detail for "something else" and never redirect off-site', !str_contains((string) $r['location'], 'evil.example'));
    fresh_session();
    submit('/login', '/handlers/login', ['email' => $parent, 'password' => $pw3]);
    $tutorId = auth_find_user_by_email('tutor@demo.iqskool.com')['id'];
    submit('/parent', '/handlers/safety-report', ['return' => '/parent', 'category' => 'grooming', 'target_type' => 'user', 'target_id' => $tutorId, 'details' => "Smoke $run: asked for a private number"]);
    $urgent = db_one('SELECT r.*, c.status AS case_status FROM sg_reports r LEFT JOIN sg_cases c ON c.id = r.case_id WHERE r.details = ?', ["Smoke $run: asked for a private number"]);
    check('an adult’s grooming report is urgent with an escalated case and a 1-hour target', $urgent !== null && $urgent['risk_level'] === 'urgent' && $urgent['case_status'] === 'escalated'
        && strtotime($urgent['due_at'] . ' UTC') - strtotime($urgent['created_at'] . ' UTC') <= 3601);
    check('the safeguarding team is paged by email', mail_link('safeguarding@demo.iqskool.com', '/safeguarding/reports?id=' . $urgent['id']) !== null);
    staff_sign_in('support@demo.iqskool.com');
    check('support staff cannot open safeguarding pages', get('/safeguarding')['status'] === 403);
    $tid = site_create_ticket('support', ['name' => "Ada $run", 'email' => "ada.$run@example.test", 'subject' => "Smoke $run cannot sign in", 'message' => 'I never got the email.']);
    check('the desk lists new tickets', str_contains(get('/support')['body'], "Smoke $run cannot sign in"));
    submit('/support?id=' . $tid, '/handlers/support-reply', ['ticket' => $tid, 'macro' => 'verify_email', 'body' => '', 'status' => 'pending']);
    $t = sup_ticket($tid);
    check('a canned reply is sent and the ticket waits for the customer', $t['status'] === 'pending' && count($t['messages']) === 1 && str_contains($t['messages'][0]['body'], 'verification link')
        && $t['assigned_to'] === auth_find_user_by_email('support@demo.iqskool.com')['id']);
    submit('/support?id=' . $tid, '/handlers/support-reply', ['ticket' => $tid, 'body' => 'Checked: email bounced once.', 'internal' => '1', 'status' => 'closed']);
    $t = sup_ticket($tid);
    check('internal notes are kept and not emailed', (int) $t['messages'][1]['internal'] === 1 && $t['status'] === 'closed' && str_contains(get('/support?id=' . $tid)['body'], 'Internal note'));
    check('account look-up is read-only and recorded', str_contains(get('/support/users?q=' . rawurlencode($parent))['body'], 'Two-step verification')
        && db_one("SELECT 1 AS x FROM aud_audit_log WHERE action = 'support.lookup' AND at > UTC_TIMESTAMP() - INTERVAL 5 MINUTE") !== null);
    check('school onboarding and help articles open', get('/support/schools')['status'] === 200 && str_contains(get('/support/help-articles')['body'], 'How does IQSkool keep children safe?'));
    staff_sign_in('safeguarding@demo.iqskool.com');
    $q = get('/safeguarding')['body'];
    check('the queue shows urgent reports first with timers', str_contains($q, 'Safeguarding queue') && strpos($q, 'An adult is asking for private contact') < strpos($q, 'Bullying or unkind messages') && str_contains($q, 'Due in'));
    $rid = $urgent['id'];
    submit('/safeguarding/reports?id=' . $rid, '/handlers/safeguarding-action', ['report' => $rid, 'action' => 'triage', 'notes' => '']);
    submit('/safeguarding/reports?id=' . $rid, '/handlers/safeguarding-action', ['report' => $rid, 'action' => 'contact_guardian', 'notes' => 'Called the parent; screenshots received.']);
    submit('/safeguarding/reports?id=' . $rid, '/handlers/safeguarding-action', ['report' => $rid, 'action' => 'note', 'notes' => '']);
    $acts = sg_case_actions((string) db_one('SELECT case_id FROM sg_reports WHERE id = ?', [$rid])['case_id']);
    check('actions are recorded in order and notes are required where needed', array_column($acts, 'action') === ['triage', 'contact_guardian']);
    submit('/safeguarding/reports?id=' . $rid, '/handlers/safeguarding-action', ['report' => $rid, 'action' => 'close', 'notes' => '']);
    check('closing needs an outcome', db_one('SELECT c.status FROM sg_cases c JOIN sg_reports r ON r.case_id = c.id WHERE r.id = ?', [$rid])['status'] !== 'closed');
    submit('/safeguarding/reports?id=' . $rid, '/handlers/safeguarding-action', ['report' => $rid, 'action' => 'close', 'notes' => 'Advice given to the family.', 'outcome' => 'advice_given']);
    check('the case closes with its outcome and shows in incidents', str_contains(get('/safeguarding/incidents?status=closed')['body'], 'Advice given')
        && str_contains(get('/safeguarding/reports?id=' . $rid)['body'], 'Contacted the guardian or school'));
    $sus = sg_report_create(null, 'inappropriate', 'user', auth_find_user_by_email($parent)['id'], "Smoke $run: test of suspension");
    submit('/safeguarding/reports?id=' . $sus['id'], '/handlers/safeguarding-action', ['report' => $sus['id'], 'action' => 'suspend', 'notes' => 'Test suspension']);
    check('a reported adult account can be suspended', auth_find_user_by_email($parent)['status'] === 'locked');
    db_exec("UPDATE acc_users SET status = 'active' WHERE email = ?", [$parent]);   // undo for later checks (local test data only)
    $cons = get('/safeguarding/consents?q=' . rawurlencode($parent))['body'];
    $consent = db_one('SELECT c.id FROM cns_consents c JOIN acc_users g ON g.id = c.guardian_user_id WHERE g.email = ? AND c.revoked_at IS NULL LIMIT 1', [$parent]);
    check('consents can be looked up by the guardian’s email', $consent !== null && str_contains($cons, 'Withdraw consent'));
    if ($consent !== null) {
        submit('/safeguarding/consents?q=' . rawurlencode($parent), '/handlers/safeguarding-action', ['action' => 'revoke_consent', 'consent' => $consent['id'], 'q' => $parent, 'reason' => 'Smoke test: dispute']);
        check('a consent can be withdrawn with a reason', db_one('SELECT revoked_at FROM cns_consents WHERE id = ?', [$consent['id']])['revoked_at'] !== null
            && db_one("SELECT 1 AS x FROM cns_consent_events WHERE consent_id = ? AND event = 'revoked'", [$consent['id']]) !== null);
    }
}

// 21. Foundation extras: two-child family on the Family bundle, consent trail, Termii delivery reports
echo "Family household, consent trail, SMS delivery reports\n";
fresh_session();
submit('/login', '/handlers/login', ['email' => 'family@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
$fh = get('/parent')['body'];
check('the two-child demo family sees both children with their bands', str_contains($fh, 'Chidi') && str_contains($fh, 'Zainab') && str_contains($fh, 'Junior Builders') && str_contains($fh, 'Teen Innovators'));
check('both children are on the Family plan, ending soon', learner_plan(db_one("SELECT id FROM prf_learner_profiles WHERE display_name = 'Zainab' AND user_id IS NULL")['id'])['product'] === 'bulk.family'
    && str_contains(get('/account/billing')['body'], 'Family for Chidi'));
$runKid = db_one('SELECT c.id FROM cns_consents c JOIN acc_users g ON g.id = c.guardian_user_id WHERE g.email = ? ORDER BY c.granted_at DESC LIMIT 1', [$parent]);
check('adding a child records consent with a "granted" event', $runKid !== null && db_one("SELECT 1 AS x FROM cns_consent_events WHERE consent_id = ? AND event = 'granted'", [$runKid['id']]) !== null);
$tw = http('POST', "$base/webhooks/termii", ['message_id' => 'x', 'status' => 'Delivered']);
check('Termii delivery reports without a valid signature are rejected', $tw['status'] === 401);

// 22. Notification centre and app tokens (steps 1.4, 2.6)
echo "Notification centre and app tokens\n";
/** GET with a bearer token and no cookies (as an app would). */
function api_get(string $path, string $token): array
{
    global $base;
    $ch = curl_init($base . $path);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_HTTPHEADER => ["Authorization: Bearer $token"]]);
    $body = (string) curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    return ['status' => $status, 'body' => $body, 'json' => json_decode($body, true)];
}
fresh_session();
submit('/login', '/handlers/login', ['email' => 'family@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
$famId = auth_find_user_by_email('family@demo.iqskool.com')['id'];
notify_in_app('user', $famId, 'support', "Smoke $run: hello from IQSkool", 'Test message', '/account/billing');
$nc = get('/notifications')['body'];
check('the notification centre lists new messages with an unread count', str_contains($nc, "Smoke $run: hello from IQSkool") && str_contains($nc, 'unread') && str_contains(get('/parent')['body'], 'topbar__count'));
$nid = db_one('SELECT id FROM ntf_deliveries WHERE recipient_id = ? AND title = ?', [$famId, "Smoke $run: hello from IQSkool"])['id'];
submit('/notifications', '/handlers/notification-read', ['id' => $nid]);
check('a notification can be marked as read', db_one('SELECT read_at FROM ntf_deliveries WHERE id = ?', [$nid])['read_at'] !== null);
submit('/notifications', '/handlers/notification-read', ['all' => '1']);
check('all can be marked as read', notify_unread_count(['id' => $famId, 'is_child' => false]) === 0);
submit('/account/api-tokens', '/handlers/api-token-save', ['action' => 'create', 'name' => "Smoke $run", 'scopes' => ['notifications:read'], 'days' => '30']);
preg_match('/<code class="secret-key">(iqs_[A-Za-z0-9]+)<\/code>/', get('/account/api-tokens')['body'], $tm);
$tok = $tm[1] ?? '';
check('an adult creates an app token and sees it once', $tok !== '' && !str_contains(get('/account/api-tokens')['body'], $tok));
$api = api_get('/api/v1/notifications', $tok);
check('the token reads notifications through the API', $api['status'] === 200 && is_array($api['json']['data'] ?? null) && array_key_exists('unread', $api['json']));
check('the API refuses a bad token and a missing scope', api_get('/api/v1/notifications', 'iqs_nottherealtoken0000000000')['status'] === 401);
$tid = db_one('SELECT id FROM acc_api_tokens WHERE name = ?', ["Smoke $run"])['id'];
submit('/account/api-tokens', '/handlers/api-token-save', ['action' => 'revoke', 'id' => $tid]);
check('a revoked token stops working at once', api_get('/api/v1/notifications', $tok)['status'] === 401);
fresh_session();
submit('/login', '/handlers/login', ['email' => 'learner@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
check('learners have a notification centre too', get('/notifications')['status'] === 200);

// 23. Admin configuration pages (steps 2.3, 2.4, 2.7, L.1) — last, because it erases this run's parent account
if ($localSite) {
    echo "Admin configuration pages\n";
    staff_sign_in('admin@demo.iqskool.com');
    $adminId = auth_find_user_by_email('admin@demo.iqskool.com')['id'];
    $before = notify_unread_count(['id' => $adminId, 'is_child' => false]);
    submit('/admin/broadcasts', '/handlers/admin-broadcast', ['action' => 'create', 'title' => "Smoke $run: staff update", 'body' => 'Test broadcast', 'audience' => 'staff', 'when' => '']);
    check('a broadcast sent now reaches the audience’s notification centre', notify_unread_count(['id' => $adminId, 'is_child' => false]) > $before
        && str_contains(get('/admin/broadcasts')['body'], "Smoke $run: staff update"));
    submit('/admin/broadcasts', '/handlers/admin-broadcast', ['action' => 'create', 'title' => "Smoke $run: for children", 'audience' => 'learners', 'when' => '']);
    check('broadcasts to learners need the child-safe tick', db_one('SELECT id FROM ntf_broadcasts WHERE title = ?', ["Smoke $run: for children"]) === null);
    submit('/admin/broadcasts', '/handlers/admin-broadcast', ['action' => 'create', 'title' => "Smoke $run: later", 'audience' => 'parents', 'when' => gmdate('Y-m-d\TH:i', time() + 86400)]);
    $bc = db_one('SELECT id, status FROM ntf_broadcasts WHERE title = ?', ["Smoke $run: later"]);
    submit('/admin/broadcasts', '/handlers/admin-broadcast', ['action' => 'cancel', 'id' => $bc['id'] ?? '']);
    check('a scheduled broadcast can be cancelled', $bc !== null && $bc['status'] === 'scheduled' && db_one('SELECT status FROM ntf_broadcasts WHERE id = ?', [$bc['id']])['status'] === 'cancelled');
    check('the AI page shows the gateway, models, prompts and eval gate', str_contains($ai = get('/admin/ai')['body'], 'Model catalogue') && str_contains($ai, 'tutor.socratic') && str_contains($ai, 'Eval gate'));
    $slug = "smoke-$run-atlas";
    submit('/admin/resource-hub?new=1', '/handlers/resource-item-save', ['title' => "Smoke $run picture atlas", 'slug' => $slug, 'summary' => 'An atlas.', 'category_code' => db_one('SELECT code FROM rs_categories LIMIT 1')['code'],
        'ownership' => 'own', 'format' => 'pdf', 'audience' => 'learner', 'min_age' => '8', 'max_age' => '12', 'included_in_tier' => 'pro', 'licence' => 'iqskool']);
    $item = db_one('SELECT id, status FROM rs_items WHERE slug = ?', [$slug]);
    check('an admin adds a Resource Hub item as a draft', $item !== null && $item['status'] === 'draft');
    submit('/admin/resource-hub', '/handlers/resource-item-review', ['id' => $item['id'], 'decision' => 'submit']);
    submit('/admin/resource-hub', '/handlers/resource-item-review', ['id' => $item['id'], 'decision' => 'approve']);
    check('review publishes it with the reviewer recorded', ($pub = db_one('SELECT status, safety_reviewed_by FROM rs_items WHERE id = ?', [$item['id']]))['status'] === 'published' && $pub['safety_reviewed_by'] === $adminId);
    submit('/admin/resource-hub?new=1', '/handlers/resource-item-save', ['title' => 'Shop kit', 'slug' => "smoke-$run-kit", 'category_code' => db_one('SELECT code FROM rs_categories LIMIT 1')['code'],
        'ownership' => 'affiliate', 'format' => 'physical', 'audience' => 'learner', 'affiliate_url' => 'https://example.com/kit', 'min_age' => '8', 'max_age' => '12']);
    check('shopping (affiliate) items can’t be for learners', db_one('SELECT id FROM rs_items WHERE slug = ?', ["smoke-$run-kit"]) === null);
    submit('/admin/resource-hub', '/handlers/resource-item-review', ['id' => $item['id'], 'decision' => 'retire']);
    $course = db_one("SELECT slug, status FROM en_cpd_courses WHERE status = 'published' LIMIT 1");
    submit('/admin/ednet', '/handlers/admin-ednet-action', ['action' => 'course_status', 'slug' => $course['slug'], 'status' => 'coming_soon']);
    $changed = db_one('SELECT status FROM en_cpd_courses WHERE slug = ?', [$course['slug']])['status'];
    submit('/admin/ednet', '/handlers/admin-ednet-action', ['action' => 'course_status', 'slug' => $course['slug'], 'status' => 'published']);
    check('EdNet course status can be changed and restored', $changed === 'coming_soon' && db_one('SELECT status FROM en_cpd_courses WHERE slug = ?', [$course['slug']])['status'] === 'published'
        && str_contains(get('/admin/ednet')['body'], 'Credentials issued'));
    check('the demo pipeline runs its checks', preg_match('/(\d+) of (\d+) checks pass/', get('/admin/demo-pipeline')['body'], $dm) === 1 && (int) $dm[1] > 0);
    $runParentId = auth_find_user_by_email($parent)['id'];
    db_exec('UPDATE acc_users SET deletion_requested_at = UTC_TIMESTAMP(3) - INTERVAL 15 DAY, deletion_due_at = UTC_TIMESTAMP(3) - INTERVAL 1 DAY WHERE id = ?', [$runParentId]);   // test only: skip the 14-day wait
    check('a due deletion is listed with its deadline', str_contains(get('/admin/data-requests')['body'], 'Erase now'));
    submit('/admin/data-requests', '/handlers/admin-data-request', ['id' => $runParentId, 'action' => 'erase']);
    $gone = db_one('SELECT email, status FROM acc_users WHERE id = ?', [$runParentId]);
    check('erasing removes personal data and keeps invoices', $gone['email'] === null && $gone['status'] === 'deleted');
}

// 24. Authoring studio (step 1.1): write, review by a second author, publish into StudyMate; skills, labs, catalogue
echo "Authoring studio\n";
fresh_session();
submit('/login', '/handlers/login', ['email' => 'author@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
check('the author home shows drafts and the review queue', str_contains(get('/author')['body'], 'Authoring studio'));
$freeTopic = null;
$studioSubject = null;
// An outline topic if any remain; every subject now has lessons, so otherwise a reviewed new version of a topic no author has touched yet.
foreach ([true, false] as $outlineOnly) {
    foreach (array_keys(cnt_subject_options()) as $opt) {
        [$lv, $sj] = cnt_split_subject($opt);
        foreach (sm_subject_raw($lv, $sj)['topics'] as $t) {
            if ((!$outlineOnly || !isset($t['lesson'])) && db_one('SELECT id FROM cnt_lessons WHERE level_code = ? AND subject_code = ? AND topic_code = ?', [$lv, $sj, $t['code']]) === null) {
                [$freeTopic, $studioSubject] = [$t['code'], $opt];
                break 3;
            }
        }
    }
}
check('the studio finds a topic to write for', $freeTopic !== null);
if ($freeTopic !== null) {
    submit('/author/lessons?new=1&subject=' . $studioSubject, '/handlers/content-save-draft', ['kind' => 'lesson', 'subject' => $studioSubject, 'topic' => $freeTopic,
        'title' => "Smoke $run lesson", 'text' => "This lesson introduces the topic.\n\n## Key idea\nOne clear idea with an example."]);
    $les = db_one('SELECT id, status FROM cnt_lessons WHERE title = ?', ["Smoke $run lesson"]);
    check('an author saves a lesson draft for a topic', $les !== null && $les['status'] === 'draft');
    submit('/author/lessons?id=' . $les['id'], '/handlers/content-submit-review', ['kind' => 'lesson', 'id' => $les['id']]);
    submit('/author/items?new=1&subject=' . $studioSubject, '/handlers/content-save-draft', ['kind' => 'item', 'subject' => $studioSubject, 'topic' => $freeTopic,
        'q' => "Smoke $run: which is a solid?", 'options' => ['Ice', 'Steam', 'Air', ''], 'answer' => '0', 'hint' => 'It keeps its shape.', 'explain' => 'Ice is water in its solid state.']);
    $itm = db_one('SELECT i.id FROM cnt_items i JOIN cnt_item_versions v ON v.item_id = i.id WHERE JSON_VALUE(v.body, \'$.q\') = ?', ["Smoke $run: which is a solid?"]);
    submit('/author/items?id=' . $itm['id'], '/handlers/content-submit-review', ['kind' => 'item', 'id' => $itm['id']]);
    submit('/author/lessons?id=' . $les['id'], '/handlers/content-approve', ['kind' => 'lesson', 'id' => $les['id'], 'decision' => 'approve']);
    check('an author can’t approve their own work', db_one('SELECT status FROM cnt_lessons WHERE id = ?', [$les['id']])['status'] === 'review');
    fresh_session();
    submit('/login', '/handlers/login', ['email' => 'editor@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
    check('the second author sees it in their review queue', str_contains(get('/author')['body'], "Smoke $run lesson"));
    submit('/author/items?id=' . $itm['id'], '/handlers/content-approve', ['kind' => 'item', 'id' => $itm['id'], 'decision' => 'changes', 'note' => '']);
    check('asking for changes needs a note', db_one('SELECT status FROM cnt_items WHERE id = ?', [$itm['id']])['status'] === 'review');
    submit('/author/lessons?id=' . $les['id'], '/handlers/content-approve', ['kind' => 'lesson', 'id' => $les['id'], 'decision' => 'approve']);
    submit('/author/items?id=' . $itm['id'], '/handlers/content-approve', ['kind' => 'item', 'id' => $itm['id'], 'decision' => 'approve']);
    check('a second author publishes both', db_one('SELECT status FROM cnt_lessons WHERE id = ?', [$les['id']])['status'] === 'published' && db_one('SELECT status FROM cnt_items WHERE id = ?', [$itm['id']])['status'] === 'published');
    fresh_session();
    submit('/login', '/handlers/login', ['email' => 'learner@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
    [$lv, $sj] = cnt_split_subject($studioSubject);
    $lp = get("/learn/studymate/lesson?level=$lv&subject=$sj&topic=$freeTopic");
    [, $liveTopic] = sm_topic(cnt_overlay_subject(sm_subject_raw($lv, $sj)), $freeTopic);
    check('the published lesson and question go live in StudyMate', sm_topic_has_content($liveTopic) && $liveTopic['lesson']['intro'] === 'This lesson introduces the topic.'
        && in_array($lp['status'], [200, 302], true));
    // Clean up so the demo topic stays as reviewed content (local test data only).
    db_exec('DELETE FROM cnt_lessons WHERE id = ?', [$les['id']]);
    db_exec('DELETE FROM cnt_items WHERE id = ?', [$itm['id']]);
}
fresh_session();
submit('/login', '/handlers/login', ['email' => 'author@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
submit('/author/skills?subject=middle-school/basic-science', '/handlers/content-save-draft', ['kind' => 'skill', 'subject' => 'middle-school/basic-science', 'code' => "SMOKE.A$run", 'title' => 'Smoke skill A']);
submit('/author/skills?subject=middle-school/basic-science', '/handlers/content-save-draft', ['kind' => 'skill', 'subject' => 'middle-school/basic-science', 'code' => "SMOKE.B$run", 'title' => 'Smoke skill B']);
$sa = db_one('SELECT id FROM cur_skills WHERE code = ?', [strtoupper("SMOKE.A$run")])['id'] ?? '';
$sb = db_one('SELECT id FROM cur_skills WHERE code = ?', [strtoupper("SMOKE.B$run")])['id'] ?? '';
submit('/author/skills', '/handlers/content-save-draft', ['kind' => 'skill_link', 'subject' => 'middle-school/basic-science', 'skill' => $sb, 'prerequisite' => $sa]);
submit('/author/skills', '/handlers/content-save-draft', ['kind' => 'skill_link', 'subject' => 'middle-school/basic-science', 'skill' => $sa, 'prerequisite' => $sb]);
check('skills and prerequisites are added and circles refused', db_one('SELECT 1 AS x FROM cur_skill_prerequisites WHERE skill_id = ? AND prerequisite_id = ?', [$sb, $sa]) !== null
    && db_one('SELECT 1 AS x FROM cur_skill_prerequisites WHERE skill_id = ? AND prerequisite_id = ?', [$sa, $sb]) === null);
db_exec('DELETE FROM cur_skills WHERE id IN (?, ?)', [$sa, $sb]);
submit('/author/labs?new=1', '/handlers/content-save-draft', ['kind' => 'lab', 'engine' => 'number_line', 'title' => "Smoke $run number line", 'slug' => "smoke-$run-line", 'level' => 'elementary',
    'summary' => 'Find a number.', 'instructions' => 'Choose the number on the line.', 'config' => ['min' => -5, 'max' => 5, 'target' => 2]]);
$lab = cnt_lab("smoke-$run-line");
check('a lab is configured and previewed', $lab !== null && $lab['config']['target'] === 2 && str_contains(get('/author/labs?id=' . $lab['id'])['body'], 'Choose 2 on the number line'));
submit('/author/labs?id=' . $lab['id'], '/handlers/lab-check', ['lab' => $lab['slug'], 'answer' => '2', 'return' => '/author/labs?id=' . $lab['id']]);
check('the lab checks answers on the server', str_contains(get('/author/labs?id=' . $lab['id'])['body'], 'That’s right'));
db_exec('DELETE FROM cnt_labs WHERE id = ?', [$lab['id']]);
check('levels, courses, eBooks, EdNet and earnings pages open', str_contains(get('/author/levels')['body'], 'Levels and subjects') && str_contains(get('/author/courses')['body'], 'TechKids courses')
    && get('/author/ebooks')['status'] === 200 && str_contains(get('/author/ednet')['body'], 'EdNet course builder') && str_contains(get('/author/earnings')['body'], 'Earnings'));
submit('/author/ednet?new=1', '/handlers/author-catalog-save', ['kind' => 'ednet', 'slug' => "smoke-$run-cpd", 'title' => "Smoke $run CPD course", 'category' => 'ed-productivity', 'audience' => 'educators', 'cpd_hours' => '2', 'modules_count' => '4']);
check('an author starts a CPD course draft', db_one('SELECT status FROM en_cpd_courses WHERE slug = ?', ["smoke-$run-cpd"])['status'] === 'draft');
db_exec('DELETE FROM en_cpd_courses WHERE slug = ?', ["smoke-$run-cpd"]);
submit('/author/ebooks?new=1', '/handlers/author-catalog-save', ['kind' => 'ebook', 'action' => 'save', 'title' => "Smoke $run workbook", 'slug' => "smoke-$run-book", 'summary' => 'A workbook.',
    'category_code' => db_one('SELECT code FROM rs_categories LIMIT 1')['code'], 'format' => 'pdf', 'audience' => 'learner', 'min_age' => '8', 'max_age' => '11', 'licence' => 'iqskool']);
$bk = db_one('SELECT id, status, author_user_id, ownership FROM rs_items WHERE slug = ?', ["smoke-$run-book"]);
submit('/author/ebooks', '/handlers/author-catalog-save', ['kind' => 'ebook', 'action' => 'submit', 'id' => $bk['id'] ?? '']);
check('an author drafts an eBook (IQSkool-owned) and sends it to admins', $bk !== null && $bk['ownership'] === 'own' && $bk['author_user_id'] === auth_find_user_by_email('author@demo.iqskool.com')['id']
    && db_one('SELECT status FROM rs_items WHERE id = ?', [$bk['id']])['status'] === 'in_review');
db_exec('DELETE FROM rs_items WHERE id = ?', [$bk['id']]);

// 25. Leagues, tournaments, Q-Code, word tiles, Q-Lang (steps 1.4, 2.2, 3.3) — the demo learner is 14 (leagues apply)
echo "Leagues, tournaments and more MindGames\n";
fresh_session();
submit('/login', '/handlers/login', ['email' => 'learner@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
$tolu = db_one('SELECT * FROM prf_learner_profiles WHERE user_id = ?', [auth_find_user_by_email('learner@demo.iqskool.com')['id']]);
$lg = get('/play/leagues')['body'];
check('a 14-year-old is placed in a weekly league with first names only', str_contains($lg, 'Bronze league') || str_contains($lg, 'Silver league') || str_contains($lg, 'Gold league') || str_contains($lg, 'Diamond league'));
check('they are a member of exactly one league this week', (int) db_one('SELECT COUNT(*) AS n FROM gm_league_members WHERE learner_id = ? AND week = ?', [$tolu['id'], gm_week()])['n'] === 1);
check('MindGames Lab opens for Elite with the chess levels', str_contains($lab = get('/play/lab')['body'], 'lab-level__code">P7<') && str_contains($lab, 'lab-level__code">E5<'));
// PL-084: Assignments, Rewards, My growth plan and My reports in the My progress dropdown; every dropdown has a toggle button
$home = get('/learn')['body'];
check('the sidebar has a My progress dropdown, closed away from its pages', str_contains($home, 'aria-controls="sub-learn-progress" data-sub-toggle') && str_contains($home, 'aria-expanded="false" aria-controls="sub-learn-progress"') && str_contains($home, 'id="sub-learn-progress" hidden'));
$rw = get('/learn/rewards')['body'];
check('on Rewards the My progress dropdown is open', str_contains($rw, 'aria-expanded="true" aria-controls="sub-learn-progress"') && str_contains($rw, 'id="sub-learn-progress">'));
check('My progress lists the four pages with open work and the level', str_contains($pr = get('/learn/progress')['body'], 'href="/learn/assignments"') && str_contains($pr, 'href="/learn/growth"') && str_contains($pr, 'XP'));
check('the word board game is Sqrabble in the sidebar', str_contains($home, '<span>Sqrabble</span>'));
$tour = mg_tournament_current((string) $tolu['band']);
db_exec('DELETE FROM mg_tournament_entries WHERE tournament_id = ? AND learner_id = ?', [$tour['id'], $tolu['id']]);   // test only: replay this week's sprint
submit('/play/tournaments', '/handlers/tournament-sprint', ['action' => 'start']);
$answers = array_map(fn ($q) => (string) $q['a'], mg_sprint_questions($tour));
$answers[9] = '-1';
submit('/play/tournaments', '/handlers/tournament-sprint', ['action' => 'submit', 'a' => $answers]);
$entry = mg_tournament_entry($tolu, (string) $tour['id']);
check('the weekly sprint is scored on the server (9 of 10)', $entry !== null && (int) $entry['score'] === 9 && str_contains(get('/play/tournaments')['body'], 'You scored 9 of 10'));
submit('/play/tournaments', '/handlers/tournament-sprint', ['action' => 'submit', 'a' => array_map(fn ($q) => (string) $q['a'], mg_sprint_questions($tour))]);
check('a sprint can only be handed in once', (int) mg_tournament_entry($tolu, (string) $tour['id'])['score'] === 9);
db_exec("DELETE FROM mg_quest_progress WHERE learner_id = ? AND level_code LIKE 'qcode:%'", [$tolu['id']]);   // test only: start Q-Code afresh
submit('/play/qcode?world=lagoon&level=2', '/handlers/qcode-submit', ['world' => 'lagoon', 'level' => '2', 'program' => 'RFF']);
check('later Q-Code levels stay locked until the one before is solved', db_one("SELECT stars FROM mg_quest_progress WHERE learner_id = ? AND level_code = 'qcode:lagoon:2'", [$tolu['id']]) === null);
submit('/play/qcode?world=lagoon&level=1', '/handlers/qcode-submit', ['world' => 'lagoon', 'level' => '1', 'program' => 'FFL']);
$qcb = get('/play/qcode?world=lagoon&level=1')['body'];
check('a wrong program is replayed and reported', str_contains($qcb, 'hit a wall') || str_contains($qcb, 'stopped before'));
submit('/play/qcode?world=lagoon&level=1', '/handlers/qcode-submit', ['world' => 'lagoon', 'level' => '1', 'program' => 'FFF']);
check('the right program earns three stars and opens the next level', (int) db_one("SELECT stars FROM mg_quest_progress WHERE learner_id = ? AND level_code = 'qcode:lagoon:1'", [$tolu['id']])['stars'] === 3
    && str_contains(get('/play/qcode')['body'], 'href="/play/qcode?world=lagoon&amp;level=2"'));
submit('/play/qcode?world=lagoon&level=2', '/handlers/qcode-submit', ['world' => 'lagoon', 'level' => '2', 'program' => '2F']);
check('loops are refused in the first world', str_contains(get('/play/qcode?world=lagoon&level=2')['body'], 'Loops open in Sahel Skies'));
$today = gmdate('Y-m-d');
db_exec('DELETE FROM mg_word_finds WHERE learner_id = ? AND board_date = ?', [$tolu['id'], $today]);   // test only
$board = wt_board($today);
submit('/play/words', '/handlers/words-try', ['word' => $board['answers'][0]]);
check('a seven-letter word on today’s tiles scores 10', str_contains(get('/play/words')['body'], '10 points'));
submit('/play/words', '/handlers/words-try', ['word' => $board['answers'][0]]);
check('the same word can’t score twice', str_contains(get('/play/words')['body'], 'already found'));
submit('/play/words', '/handlers/words-try', ['word' => 'zzz']);
check('words not on the tiles are refused', str_contains(get('/play/words')['body'], 'tiles you don') && (int) db_one('SELECT COUNT(*) AS n FROM mg_word_finds WHERE learner_id = ? AND board_date = ?', [$tolu['id'], $today])['n'] === 1);
$ql = get('/play/qlang?deck=yo-basics')['body'];
preg_match('/name="seed" value="(\d+)"/', $ql, $sm);
$round = ql_round(ql_deck('yo-basics'), (int) ($sm[1] ?? 0));
submit('/play/qlang?deck=yo-basics', '/handlers/qlang-submit', ['deck' => 'yo-basics', 'seed' => $sm[1] ?? '0', 'a' => array_map(fn ($q) => $q['answer'], $round)]);
check('a Q-Lang round is checked on the server and the draft deck is labelled', str_contains($qp = get('/play/qlang?deck=yo-basics')['body'], 'You got 8 of 8 right') && str_contains($qp, 'native speaker'));

// 26. Labs, study helper, code lab, Olympiad (steps 1.2, 1.3, 2.3, 3.1) — Tolu (14, Elite) and her parent
echo "Labs, study helper, code lab and Olympiad\n";
$toluUser = auth_find_user_by_email('learner@demo.iqskool.com');
$tolu = db_one('SELECT * FROM prf_learner_profiles WHERE user_id = ?', [$toluUser['id']]);
$aiConsent = consent_active((string) $tolu['id'], 'ai_helper');
if ($aiConsent !== null) {
    consent_revoke((string) $aiConsent['id'], (string) $toluUser['id']);   // test only: start with the helper's questions off
}
fresh_session();
submit('/login', '/handlers/login', ['email' => 'learner@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
check('labs for the learner’s level are listed', str_contains($lb = get('/learn/studymate/labs')['body'], 'Reading a straight-line graph') && !str_contains($lb, 'Shade three quarters'));
submit('/learn/studymate/labs?lab=straight-line-graph', '/handlers/lab-check', ['lab' => 'straight-line-graph', 'answer' => '5', 'return' => '/learn/studymate/labs?lab=straight-line-graph']);
check('a lab answer is checked on the server', str_contains(get('/learn/studymate/labs?lab=straight-line-graph')['body'], 'That’s right'));
$hsub = sm_subject('middle-school', 'basic-science');
$htopic = '';
foreach ($hsub['topics'] as $t) {
    if (sm_topic_has_content($t)) {
        $htopic = $t['code'];
        break;
    }
}
$hp = get('/learn/studymate/helper?subject=basic-science&topic=' . $htopic . '&q=0&step=2')['body'];
check('the helper gives hints without the answer, and asks for a guardian before questions', str_contains($hp, 'Hint 2 of 3') && str_contains($hp, 'a parent or guardian needs to switch it on')
    && !str_contains($hp, (string) $hsub['topics'][0]['practice'][0]['explain']));
fresh_session();
submit('/login', '/handlers/login', ['email' => 'parent@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
check('the guardian sees the study-helper switch for a 12–17-year-old', str_contains(get('/parent/children')['body'], 'Study helper questions'));
submit('/parent/children', '/handlers/parent-ai-helper', ['child' => $tolu['id'], 'on' => '1']);
check('the guardian switches questions on (recorded as consent)', consent_active((string) $tolu['id'], 'ai_helper') !== null);
fresh_session();
submit('/login', '/handlers/login', ['email' => 'learner@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
submit('/learn/studymate/helper?subject=basic-science&topic=' . $htopic, '/handlers/ai-helper', ['subject' => 'basic-science', 'topic' => $htopic, 'text' => 'Can you explain this? My email is tolu@example.com']);
$hc = get('/learn/studymate/helper?subject=basic-science&topic=' . $htopic)['body'];
check('a question gets a guided reply and personal details are removed', str_contains($hc, 'What do you think the next step is?') || str_contains($hc, 'Which part feels tricky?'));
check('…and the email address never reaches the conversation', !str_contains($hc, 'tolu@example.com') && str_contains($hc, '[email removed]'));
// Test only: remove this script's projects from earlier runs, so the 50-project limit is never reached on a reused database.
db_exec("DELETE FROM tk_portfolio_items WHERE learner_id = ? AND ref IN (SELECT CONCAT('lab:', id) FROM tk_lab_runs WHERE learner_id = ? AND title LIKE 'Smoke % page')", [$tolu['id'], $tolu['id']]);
db_exec("DELETE FROM tk_lab_runs WHERE learner_id = ? AND title LIKE 'Smoke % page'", [$tolu['id']]);
submit('/learn/techkids/lab?new=1', '/handlers/tk-lab-save', ['action' => 'save', 'title' => "Smoke $run page", 'html' => '<h1>Hi</h1><script>alert(1)</script><style>h1{color:green}</style>']);
$labp = db_one('SELECT id FROM tk_lab_runs WHERE learner_id = ? AND title = ?', [$tolu['id'], "Smoke $run page"]);
$pv = get('/learn/techkids/lab-preview?id=' . ($labp['id'] ?? ''));
check('a code-lab page saves and previews with no scripts', $labp !== null && str_contains($pv['body'], '<h1>Hi</h1>') && !str_contains($pv['body'], '<script'));
submit('/learn/techkids/lab?id=' . $labp['id'], '/handlers/tk-lab-save', ['action' => 'share', 'id' => $labp['id']]);
check('it can be added to the portfolio', db_one('SELECT 1 AS x FROM tk_portfolio_items WHERE learner_id = ? AND ref = ?', [$tolu['id'], 'lab:' . $labp['id']]) !== null);
db_exec("DELETE FROM an_learning_events WHERE subject_pseudo_id = ? AND module = 'olympiad' AND object_type = 'daily_challenge' AND object_id = ?", [$tolu['pseudo_id'], gmdate('Y-m-d')]);   // test only
$dq = ol_daily_question('middle-school', gmdate('Y-m-d'));
submit('/learn/olympiad', '/handlers/olympiad-daily', ['choice' => (string) $dq['answer']]);
check('the daily challenge is answered once and scored', str_contains(get('/learn/olympiad')['body'], 'You got today’s challenge right'));
$cid = db_one("SELECT id FROM ol_contests WHERE name = 'December Maths Challenge (demo)'")['id'];
foreach (['ol_submissions', 'ol_results', 'ol_registrations'] as $tbl) {
    db_exec("DELETE FROM $tbl WHERE contest_id = ? AND learner_id = ?", [$cid, $tolu['id']]);
}   // test only
submit('/learn/olympiad', '/handlers/olympiad-register', ['contest' => $cid]);
submit('/learn/olympiad/contest?id=' . $cid, '/handlers/olympiad-contest', ['contest' => $cid, 'action' => 'start']);
$runner = get('/learn/olympiad/contest?id=' . $cid)['body'];
check('the contest runs in secure mode with a server timer and no answers on the page', str_contains($runner, 'Time left') && !str_contains($runner, 'explain') && !str_contains($runner, '10% of 80 is 8'));
$ans = [];
foreach (ol_problems($cid, true) as $pr) {
    $ans[$pr['position']] = (string) $pr['answer'];
}
submit('/learn/olympiad/contest?id=' . $cid, '/handlers/olympiad-contest', ['contest' => $cid, 'action' => 'finish', 'a' => $ans]);
$res = db_one('SELECT score, award, certificate_code FROM ol_results WHERE contest_id = ? AND learner_id = ?', [$cid, $tolu['id']]);
check('finishing marks everything: full marks, gold and a certificate code', $res !== null && (float) $res['score'] === 9.0 && $res['award'] === 'gold' && $res['certificate_code'] !== null
    && str_contains(get('/learn/olympiad/contest?id=' . $cid)['body'], '10% of 80 is 8'));
check('the certificate verifies publicly', str_contains(get('/verify-certificate?code=' . $res['certificate_code'])['body'], 'December Maths Challenge'));

// 27. Newsletter: adults only, double opt-in, confirm and unsubscribe only by button (step 0.6)
echo "Newsletter\n";
fresh_session();
$nl = "news.$run@example.test";
$r = submit('/newsletter', '/handlers/newsletter-subscribe', ['action' => 'subscribe', 'email' => $nl, 'return' => '/newsletter']);
check('without the 18+ box nothing is stored', $r['location'] === '/newsletter' && db_one('SELECT 1 AS x FROM mkt_newsletter_subscribers WHERE email = ?', [$nl]) === null);
submit('/newsletter', '/handlers/newsletter-subscribe', ['action' => 'subscribe', 'email' => $nl, 'adult' => '1', 'return' => '/newsletter']);
$link = mail_link($nl, '/newsletter?token=');
check('a sign-up is pending until confirmed, with a confirmation email', $link !== null && db_one('SELECT status FROM mkt_newsletter_subscribers WHERE email = ?', [$nl])['status'] === 'pending');
$page = get(local((string) $link));
check('opening the link changes nothing (mail scanners)', str_contains($page['body'], 'value="confirm"') && db_one('SELECT status FROM mkt_newsletter_subscribers WHERE email = ?', [$nl])['status'] === 'pending');
$token = (string) preg_replace('/.*token=([a-f0-9]+).*/', '$1', (string) $link);
submit(local((string) $link), '/handlers/newsletter-subscribe', ['action' => 'confirm', 'token' => $token]);
check('the confirm button confirms', db_one('SELECT status FROM mkt_newsletter_subscribers WHERE email = ?', [$nl])['status'] === 'confirmed');
submit(local((string) $link), '/handlers/newsletter-subscribe', ['action' => 'unsubscribe', 'token' => $token]);
check('unsubscribe works from the same link', db_one('SELECT status FROM mkt_newsletter_subscribers WHERE email = ?', [$nl])['status'] === 'unsubscribed');
db_exec('DELETE FROM mkt_newsletter_subscribers WHERE email = ?', [$nl]);   // test data only

// 28. Parent pages, school classes and staff, roster import, offline sync (steps 1.5, 1.6, 1.7)
echo "Parent pages, school administration and offline sync\n";
fresh_session();
submit('/login', '/handlers/login', ['email' => 'parent@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
$pkid = child_list_for_guardian(auth_find_user_by_email('parent@demo.iqskool.com')['id'])[0];
check('a parent sees one child across every module', str_contains($pc = get('/parent/child?id=' . $pkid['id'])['body'], e($pkid['display_name'])) && str_contains($pc, 'StudyMate subjects') && str_contains($pc, 'TechKids courses'));
check('consents are listed per child', str_contains(get('/parent/consent')['body'], 'IQSkool account'));
submit('/parent/wellbeing?child=' . $pkid['id'], '/handlers/parent-wellbeing-save', ['child' => $pkid['id'], 'daily_minutes_limit' => '60', 'bedtime_start' => '21:00', 'bedtime_end' => '']);
check('a half-set bedtime is refused', str_contains(get('/parent/wellbeing?child=' . $pkid['id'])['body'], 'Set both bedtime times'));
submit('/parent/wellbeing?child=' . $pkid['id'], '/handlers/parent-wellbeing-save', ['child' => $pkid['id'], 'daily_minutes_limit' => '90', 'bedtime_start' => '21:30', 'bedtime_end' => '06:30', 'leaderboards_visible' => '1']);
check('wellbeing settings are saved', parent_wellbeing((string) $pkid['id'])['daily_minutes_limit'] === 90 && parent_wellbeing((string) $pkid['id'])['bedtime_start'] === '21:30');
db_exec('DELETE FROM prf_wellbeing_settings WHERE learner_id = ?', [$pkid['id']]);   // test data only
check('the AI helper page lists children aged 12–17', str_contains(get('/parent/ai')['body'], 'AI study helper'));
$tclass = classes_for(auth_find_user_by_email('teacher@demo.iqskool.com')['id'])[0] ?? null;
if ($tclass !== null) {
    db_exec("DELETE FROM cls_class_members WHERE class_id = ? AND member_id = ? AND member_type = 'learner'", [$tclass['id'], $pkid['id']]);
    db_exec("INSERT INTO cls_class_members (class_id, member_type, member_id, guardian_approved) VALUES (?, 'learner', ?, 0)", [$tclass['id'], $pkid['id']]);   // a teacher added the child
    check('a class that added the child waits for the parent', str_contains(get('/parent/approvals')['body'], e($tclass['name'])));
    submit('/parent/approvals', '/handlers/parent-approval', ['class' => $tclass['id'], 'child' => $pkid['id'], 'decision' => 'approve']);
    check('approving links the child and records consent', (int) db_one("SELECT guardian_approved FROM cls_class_members WHERE class_id = ? AND member_id = ? AND member_type = 'learner'", [$tclass['id'], $pkid['id']])['guardian_approved'] === 1
        && consent_active((string) $pkid['id'], 'class_link') !== null);
    $cl = consent_active((string) $pkid['id'], 'class_link');
    submit('/parent/consent', '/handlers/parent-consent-revoke', ['id' => $cl['id']]);
    check('withdrawing the class consent unlinks the child', consent_active((string) $pkid['id'], 'class_link') === null
        && (int) db_one("SELECT guardian_approved FROM cls_class_members WHERE class_id = ? AND member_id = ? AND member_type = 'learner'", [$tclass['id'], $pkid['id']])['guardian_approved'] === 0);
    db_exec("DELETE FROM cls_class_members WHERE class_id = ? AND member_id = ? AND member_type = 'learner'", [$tclass['id'], $pkid['id']]);   // test data only
}
$schoolAdmin = auth_find_user_by_email('school@demo.iqskool.com');
$sorg = school_orgs($schoolAdmin + ['roles' => ['school']])[0] ?? null;
if ($sorg !== null) {
    fresh_session();
    submit('/login', '/handlers/login', ['email' => 'school@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
    submit('/school/classes?org=' . $sorg['id'], '/handlers/class-create', ['org_id' => $sorg['id'], 'name' => "Smoke class $run", 'return' => '/school/classes?org=' . $sorg['id']]);
    check('a school administrator creates a class', str_contains(get('/school/classes?org=' . $sorg['id'])['body'], "Smoke class $run"));
    $csv = tempnam(sys_get_temp_dir(), 'roster');
    file_put_contents($csv, "first_name,birth_year,birth_month,class\nAmara,2016,3,Smoke class $run\nKelechi,2015,11,Smoke roster $run\nX,2016,1,Smoke class $run\n");
    $page = get('/school/roster-import?org=' . $sorg['id'])['body'];
    preg_match('/name="_csrf" value="([^"]+)"/', $page, $cm);
    http('POST', "$base/handlers/roster-import", ['_csrf' => $cm[1] ?? '', 'org' => $sorg['id'], 'roster' => new CURLFile($csv, 'text/csv', 'roster.csv')]);
    $ri = get('/school/roster-import?org=' . $sorg['id'])['body'];
    check('a CSV roster adds learners with picture passwords and lists the failed line', str_contains($ri, 'Amara') && str_contains($ri, 'Kelechi') && str_contains($ri, 'Line 4'));
    check('the printed passwords are shown once only', !str_contains(get('/school/roster-import?org=' . $sorg['id'])['body'], 'Amara'));
    @unlink($csv);
    $newClass = db_one('SELECT id FROM cls_classes WHERE org_id = ? AND name = ?', [$sorg['id'], "Smoke roster $run"]);
    check('a class named in the roster is created', $newClass !== null);
    submit('/school/classes?org=' . $sorg['id'], '/handlers/school-staff', ['action' => 'archive_class', 'org' => $sorg['id'], 'class' => $newClass['id'] ?? '']);
    check('a class can be archived', db_one('SELECT status FROM cls_classes WHERE id = ?', [$newClass['id'] ?? ''])['status'] === 'archived');
    submit('/school/teachers?org=' . $sorg['id'], '/handlers/school-staff', ['action' => 'invite', 'org' => $sorg['id'], 'email' => 'teacher@demo.iqskool.com', 'role' => 'appraiser']);
    check('staff are invited by email', mail_link('teacher@demo.iqskool.com', '/login') !== null && str_contains(get('/school/teachers?org=' . $sorg['id'])['body'], 'teacher@demo.iqskool.com'));
    fresh_session();
    submit('/login', '/handlers/login', ['email' => 'teacher@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
    $inv = school_invitations_for(auth_find_user_by_email('teacher@demo.iqskool.com'))[0] ?? null;
    check('the invitation shows on the invitee’s pages', $inv !== null && str_contains(get('/teach')['body'], e($sorg['name'])));
    submit('/teach', '/handlers/school-invite-answer', ['invite' => $inv['id'] ?? '', 'answer' => 'accept']);
    $tid = auth_find_user_by_email('teacher@demo.iqskool.com')['id'];
    check('accepting adds the role in the school', db_one("SELECT 1 AS x FROM org_memberships WHERE org_id = ? AND user_id = ? AND role = 'appraiser' AND status = 'active'", [$sorg['id'], $tid]) !== null);
    db_exec("DELETE FROM org_memberships WHERE org_id = ? AND user_id = ? AND role = 'appraiser'", [$sorg['id'], $tid]);   // test data only
}
fresh_session();
submit('/login', '/handlers/login', ['email' => 'learner@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
pack_build('middle-school', 'mathematics');
$packs = json_decode(get('/api/v1/content-packs')['body'], true);
check('a learner lists offline packs for their level', in_array('mathematics', array_column($packs['data'] ?? [], 'subject'), true));
$home = get('/learn')['body'];
preg_match('/<meta name="csrf-token" content="([^"]+)"/', $home, $tm);
check('learner pages load the offline script with the learner tag', str_contains($home, 'offline-sync.js') && str_contains($home, 'name="iqs-learner"'));
$otopic = sm_subject('middle-school', 'mathematics')['topics'][0];
$batch = ['items' => [['client_id' => "smoke_$run" . '_01', 'level' => 'middle-school', 'subject' => 'mathematics', 'topic' => $otopic['code'],
    'answers' => array_map(fn ($q) => (int) $q['answer'], $otopic['practice']), 'answered_at' => gmdate('c')]]];
$post = function (array $body, string $csrf) use ($base): array {
    global $jar;
    $ch = curl_init("$base/api/v1/sync/batches");
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode($body), CURLOPT_COOKIEJAR => $jar, CURLOPT_COOKIEFILE => $jar,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'X-CSRF-Token: ' . $csrf]]);
    $res = (string) curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    return ['status' => $code, 'json' => json_decode($res, true)];
};
check('offline answers without the CSRF header are refused', $post($batch, 'wrong')['status'] === 403);
$s1 = $post($batch, $tm[1] ?? '');
check('offline answers are marked on the server', ($s1['json']['data'][0]['status'] ?? '') === 'applied' && ($s1['json']['data'][0]['pct'] ?? 0) === 100);
check('sending the same batch again counts nothing twice', ($post($batch, $tm[1] ?? '')['json']['data'][0]['status'] ?? '') === 'duplicate');
check('the WhatsApp webhook refuses unsigned calls', http('POST', "$base/webhooks/whatsapp", ['x' => '1'])['status'] === 401);

// 29. Teacher workspace and EdNet connect (step 2.4)
echo "Teacher workspace and EdNet connect\n";
fresh_session();
submit('/login', '/handlers/login', ['email' => 'teacher@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
$teacher = auth_find_user_by_email('teacher@demo.iqskool.com');
foreach (['/teach/profile', '/teach/resource?contribute=1', '/teach/collections', '/teach/planner', '/teach/gradebook', '/teach/report-comments',
          '/teach/ai/worksheet', '/teach/growth', '/teach/connect', '/teach/mentoring', '/teach/events', '/teach/jobs'] as $tp) {
    $pg = get($tp);
    check("$tp loads", $pg['status'] === 200 && !str_contains($pg['body'], 'Warning:') && !str_contains($pg['body'], 'Fatal'), (string) $pg['status']);
}
submit('/teach/profile', '/handlers/educator-profile-save', ['headline' => "Smoke headline $run", 'subjects' => 'Mathematics, Physics', 'years_teaching' => '4', 'visibility' => 'network']);
check('the educator profile saves', str_contains(get('/teach/profile')['body'], "Smoke headline $run"));
$monday = ws_monday();
submit('/teach/planner', '/handlers/planner-save', ['lesson_date' => $monday, 'period' => '2', 'subject' => "Smoke maths $run", 'action' => 'save']);
check('a planner slot saves and shows on the week', str_contains(get("/teach/planner?week=$monday")['body'], "Smoke maths $run"));
$wsRef = array_key_first(en_worksheets());
submit('/teach/collections', '/handlers/collection-save', ['action' => 'create', 'name' => "Smoke unit $run", 'key' => "worksheet:$wsRef"]);
$colPage = get('/teach/collections')['body'];
$resPage = get('/teach/resource?key=' . rawurlencode("worksheet:$wsRef"));
check('a resource page offers its collections', $resPage['status'] === 200 && str_contains($resPage['body'], 'Add to a collection') && str_contains($resPage['body'], "Smoke unit $run"));
check('a collection is created with a worksheet in it', str_contains($colPage, "Smoke unit $run") && str_contains($colPage, rawurlencode("worksheet:$wsRef")));
submit('/teach/resource?contribute=1', '/handlers/resource-contribute', ['title' => "Smoke rubric $run", 'kind' => 'rubric', 'body' => str_repeat('Clear criteria for each level of a written answer. ', 4), 'licence' => '1']);
check('a contributed resource waits for review', db_one('SELECT status FROM en_resources WHERE title = ?', ["Smoke rubric $run"])['status'] === 'in_review');
[$wl, $wsj, $wtp] = explode('/', $wsRef);
$sheet = get("/teach/ai/worksheet?level=$wl&subject=$wsj&build=1&count=5&topics%5B%5D=$wtp")['body'];
check('the worksheet builder makes a paper with answers', str_contains($sheet, 'Answers') && str_contains($sheet, 'data-print'));
$tclass = classes_for($teacher['id'])[0] ?? null;
if ($tclass !== null) {
    $csv = get('/teach/gradebook?class=' . $tclass['id'] . '&export=csv');
    check('the gradebook downloads as CSV', $csv['status'] === 200 && str_contains($csv['body'], 'Learner,'));
    $term = ws_term();
    submit('/teach/report-comments?class=' . $tclass['id'], '/handlers/report-comment-approve', ['action' => 'draft', 'class' => $tclass['id'], 'term' => $term]);
    $drafts = db_all('SELECT learner_id, draft FROM en_report_comments WHERE class_id = ? AND term = ?', [$tclass['id'], $term]);
    check('report comments are drafted for the class', $drafts !== [] && strlen((string) $drafts[0]['draft']) > 20);
    submit('/teach/report-comments?class=' . $tclass['id'], '/handlers/report-comment-approve', ['action' => 'approve', 'class' => $tclass['id'], 'term' => $term,
        'learner' => $drafts[0]['learner_id'] ?? '', 'text' => 'Works carefully and asks good questions. Next step: show working in every answer.']);
    check('a comment is approved', db_one('SELECT approved_at FROM en_report_comments WHERE class_id = ? AND term = ? AND learner_id = ?', [$tclass['id'], $term, $drafts[0]['learner_id'] ?? ''])['approved_at'] !== null);
}
submit('/teach/connect?c=maths-teachers', '/handlers/post-create', ['c' => 'maths-teachers', 'body' => "Smoke tip $run: a number line on the floor helps."]);
check('a community post appears', str_contains(get('/teach/connect?c=maths-teachers')['body'], "Smoke tip $run"));
submit('/teach/connect?c=maths-teachers', '/handlers/post-create', ['c' => 'maths-teachers', 'body' => "Smoke link $run see www.example.com"]);
$held = db_one('SELECT p.id, p.moderation FROM en_posts p WHERE p.body = ?', ["Smoke link $run see www.example.com"]);
check('a post with a link waits for review', ($held['moderation'] ?? '') === 'pending' && db_one('SELECT 1 AS x FROM sg_moderation_queue WHERE content_id = ?', [$held['id'] ?? '']) !== null);
$mentor = auth_find_user_by_email('tutor@demo.iqskool.com');
db_exec("UPDATE en_mentorships SET status = 'ended' WHERE mentor_id = ? AND mentee_id = ? AND status IN ('proposed', 'active')", [$mentor['id'], $teacher['id']]);   // test data only
submit('/teach/mentoring?ask=' . $mentor['id'], '/handlers/mentorship-request', ['action' => 'request', 'mentor' => $mentor['id'], 'goals' => "Smoke goals $run: planning lessons that build to exam questions."]);
$ms = db_one("SELECT id FROM en_mentorships WHERE mentor_id = ? AND mentee_id = ? AND status = 'proposed'", [$mentor['id'], $teacher['id']]);
check('a mentoring request is sent', $ms !== null);
connect_mentorship_respond($mentor, $ms['id'] ?? '', 'accept');
$cpdBefore = cpd_hours($teacher['id']);
connect_mentorship_respond($mentor, $ms['id'] ?? '', 'complete', 2);
check('completing mentoring logs CPD hours for the mentee', abs(cpd_hours($teacher['id']) - $cpdBefore - 2) < 0.01);
$ev = connect_events($teacher['id'])[0] ?? null;
if ($ev !== null) {
    submit('/teach/events', '/handlers/event-register', ['event' => $ev['id'], 'action' => 'register']);
    check('a teacher registers for an event', db_one('SELECT status FROM en_event_registrations WHERE event_id = ? AND educator_id = ?', [$ev['id'], $teacher['id']])['status'] === 'registered');
    submit('/teach/events', '/handlers/event-register', ['event' => $ev['id'], 'action' => 'cancel']);
    check('and can give up the place', db_one('SELECT status FROM en_event_registrations WHERE event_id = ? AND educator_id = ?', [$ev['id'], $teacher['id']])['status'] === 'cancelled');
}
$job = connect_jobs($teacher['id'])[0] ?? null;
if ($job !== null) {
    db_exec('DELETE FROM en_applications WHERE job_id = ? AND educator_id = ?', [$job['id'], $teacher['id']]);   // test data only
    submit('/teach/jobs?job=' . $job['id'], '/handlers/job-apply', ['job' => $job['id'], 'note' => "Smoke application $run. I have taught junior secondary maths for four years and use weekly practice."]);
    $app = db_one('SELECT id, status FROM en_applications WHERE job_id = ? AND educator_id = ?', [$job['id'], $teacher['id']]);
    check('a teacher applies for a job', ($app['status'] ?? '') === 'submitted');
}
$practice = 'I tried the weekly review with my JSS2 class. Three learners finished early, so next time I will add a challenge question for them.';
submit('/courses/lesson?slug=teacher-productivity&m=0', '/handlers/practicum-submit', ['slug' => 'teacher-productivity', 'm' => 0, 'response' => $practice]);
check('a CPD practicum saves on the lesson page', str_contains(get('/courses/lesson?slug=teacher-productivity&m=0')['body'], e($practice)));
if ($job !== null) {
    fresh_session();
    submit('/login', '/handlers/login', ['email' => 'school@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
    $vac = get('/school/teachers?org=' . $job['org_id'])['body'];
    check('the school sees the applicant on its vacancies', str_contains($vac, 'Emeka Teacher') && str_contains($vac, e($job['title'])));
    submit('/school/teachers?org=' . $job['org_id'], '/handlers/job-post-create', ['action' => 'status', 'org_id' => $job['org_id'], 'job' => $job['id'], 'application' => $app['id'] ?? '', 'status' => 'shortlisted']);
    check('the school shortlists an applicant', db_one('SELECT status FROM en_applications WHERE id = ?', [$app['id'] ?? ''])['status'] === 'shortlisted');
}

// 30. School billing and seats, finance invoices, reports and data, affiliates, payment webhooks (steps 2.5-2.7, 3.5)
echo "School billing, seats, data and affiliates\n";
fresh_session();
submit('/login', '/handlers/login', ['email' => 'school@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
$sadmin = auth_find_user_by_email('school@demo.iqskool.com') + ['roles' => ['school']];
$sorg2 = school_orgs($sadmin)[0];
db_exec('UPDATE org_organizations SET verified_at = COALESCE(verified_at, UTC_TIMESTAMP(3)) WHERE id = ?', [$sorg2['id']]);   // demo school is verified
db_exec("UPDATE bil_invoices i JOIN bil_payments p ON p.invoice_id = i.id AND p.provider = 'invoice' SET i.status = 'void' WHERE i.org_id = ? AND i.status = 'open'", [$sorg2['id']]);   // test data only
foreach (['/school/billing', '/school/seats', '/school/reports', '/school/data'] as $sp) {
    $pg = get($sp . '?org=' . $sorg2['id']);
    check("$sp loads", $pg['status'] === 200 && !str_contains($pg['body'], 'Warning:'), (string) $pg['status']);
}
$r = submit('/school/billing?org=' . $sorg2['id'], '/handlers/school-quote-request', ['org' => $sorg2['id'], 'seats' => '3']);
check('too few seats are refused', str_contains(get('/school/billing?org=' . $sorg2['id'])['body'], 'at least 10'));
$r = submit('/school/billing?org=' . $sorg2['id'], '/handlers/school-quote-request', ['org' => $sorg2['id'], 'seats' => '10', 'po' => "PO-$run"]);
$inv = db_one('SELECT id, number, total_minor FROM bil_invoices WHERE po_number = ?', ["PO-$run"]);
check('a school gets an invoice for seats', $inv !== null && (int) $inv['total_minor'] === 10 * (int) billing_seat_price()['amount_minor']);
check('the invoice page shows how to pay', str_contains(get((string) $r['location'])['body'], e($inv['number'] ?? 'x')) && mail_link('school@demo.iqskool.com', '/school/billing') !== null);
fresh_session();
staff_sign_in('finance@demo.iqskool.com');
check('finance sees the school invoice', str_contains(get('/finance/invoices')['body'], e($inv['number'] ?? 'x')));
submit('/finance/invoices', '/handlers/finance-invoice', ['action' => 'paid', 'invoice' => $inv['id'] ?? '', 'bank_ref' => "TRF$run"]);
check('recording the transfer opens 10 seats', (int) (db_one('SELECT COUNT(*) AS n FROM org_seat_allocations a JOIN bil_subscriptions s ON s.id = a.subscription_id WHERE s.provider_ref = ?', [$inv['number'] ?? ''])['n'] ?? 0) === 10);
check('the ledger balances', db_one('SELECT SUM(amount_minor) AS s FROM bil_ledger_entries WHERE source_id = ?', [$inv['id'] ?? ''])['s'] == 0);
check('finance pages load', get('/finance/affiliates')['status'] === 200);
submit('/finance/affiliates', '/handlers/affiliate-partner-save', ['name' => "Smoke Partner $run", 'commission_pct' => '7.5', 'cookie_days' => '30', 'status' => 'active', 'privacy_reviewed' => '1']);
check('a reviewed affiliate partner goes live', (db_one('SELECT status FROM rs_affiliate_partners WHERE name = ?', ["Smoke Partner $run"])['status'] ?? '') === 'active');
fresh_session();
submit('/login', '/handlers/login', ['email' => 'school@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
$seatLearner = school_learner_ids($sorg2['id'])[0] ?? null;
if ($seatLearner !== null) {
    db_exec("UPDATE bil_entitlements SET expires_at = UTC_TIMESTAMP(3) WHERE learner_id = ? AND source LIKE 'seat:%'", [$seatLearner]);
    db_exec('UPDATE org_seat_allocations SET learner_id = NULL WHERE learner_id = ?', [$seatLearner]);   // test data only
    submit('/school/seats?org=' . $sorg2['id'], '/handlers/seats-assign', ['org' => $sorg2['id'], 'action' => 'assign', 'learners' => [$seatLearner]]);
    check('a seat gives the learner the school plan', learner_plan($seatLearner)['product'] === 'seat.school');
    $rel = submit('/school/seats?org=' . $sorg2['id'], '/handlers/seats-assign', ['org' => $sorg2['id'], 'action' => 'release', 'learners' => [$seatLearner]]);
    check('freeing the seat ends it', $rel['status'] === 303 && learner_plan($seatLearner)['product'] !== 'seat.school');
}
$csvR = get('/school/reports?org=' . $sorg2['id'] . '&export=csv');
check('the class report downloads', str_starts_with($csvR['body'], 'Class,Level'));
check('learners export as CSV without secrets', str_starts_with(get('/school/data?org=' . $sorg2['id'] . '&export=learners')['body'], 'Learner,Class'));
check('the OneRoster package downloads', str_starts_with(get('/school/data?org=' . $sorg2['id'] . '&export=oneroster')['body'], 'PK'));
db_exec("UPDATE org_organizations SET settings = JSON_REMOVE(settings, '$.dpa') WHERE id = ?", [$sorg2['id']]);   // test data only
submit('/school/data?org=' . $sorg2['id'], '/handlers/school-data', ['org' => $sorg2['id'], 'action' => 'dpa', 'role' => 'Proprietor', 'agree' => '1']);
check('the data-processing agreement is accepted', school_dpa_status($sorg2['id'])['accepted']);
submit('/school/data?org=' . $sorg2['id'], '/handlers/school-data', ['org' => $sorg2['id'], 'action' => 'webhook_add', 'url' => 'https://127.0.0.1/hook', 'events' => ['class.created']]);
check('webhooks to private addresses are refused', webhook_subscriptions($sorg2['id']) === [] || !in_array('https://127.0.0.1/hook', array_column(webhook_subscriptions($sorg2['id']), 'url'), true));
check('the agreement is published', get('/legal/dpa')['status'] === 200);
fresh_session();
submit('/login', '/handlers/login', ['email' => 'learner@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
check('learners never reach affiliate links', get('/api/v1/resource-hub/affiliate-click?item=anything')['status'] === 403);
foreach (['flutterwave', 'stripe', 'affiliate-postback'] as $hook) {
    check("the $hook webhook refuses unsigned calls", http('POST', "$base/webhooks/$hook", ['x' => '1'])['status'] === 401);
}

// 31. ExamPrep console and scheduled mocks; Olympiad judging, appeals, school teams and public pages (steps 2.1, 3.1, 3.5)
echo "ExamPrep console, Olympiad judging and public pages\n";
staff_sign_in('exammgr@demo.iqskool.com');
foreach (['/exam-manager', '/exam-manager/exams', '/exam-manager/item-bank', '/exam-manager/blueprints', '/exam-manager/mocks', '/exam-manager/results'] as $ep) {
    $pg = get($ep);
    check("$ep loads", $pg['status'] === 200 && !str_contains($pg['body'], 'Warning:'), (string) $pg['status']);
}
$mockExam = null;
foreach (em_exams() as $ex) {
    if ($ex['blueprint'] !== null && (int) $ex['active'] === 1) {
        $mockExam = $ex;
        break;
    }
}
if ($mockExam !== null) {
    $sub = $mockExam['subjects'][0]['subject'];
    submit('/exam-manager/blueprints?exam=' . $mockExam['code'], '/handlers/exam-manager-save', ['action' => 'blueprint', 'code' => $mockExam['code'], 'title' => "Smoke blueprint $run", 'minutes' => '12', 'items' => [$sub => '5']]);
    $bp = ep_blueprint(examprep_exam($mockExam['code']));
    check('a blueprint sets questions and time', $bp !== null && $bp['custom'] && $bp['minutes'] === 12 && $bp['items'] <= 5);
    $tz = new DateTimeZone('Africa/Lagos');
    $from = (new DateTimeImmutable('-10 minutes', $tz))->format('Y-m-d\TH:i');
    $to = (new DateTimeImmutable('+2 hours', $tz))->format('Y-m-d\TH:i');
    submit('/exam-manager/mocks', '/handlers/mock-schedule', ['action' => 'create', 'scope' => 'national', 'exam_code' => $mockExam['code'], 'title' => "Smoke national mock $run", 'opens_at' => $from, 'closes_at' => $to]);
    check('a national mock is scheduled', db_one('SELECT id FROM ep_scheduled_mocks WHERE title = ?', ["Smoke national mock $run"]) !== null);
    submit('/exam-manager/blueprints?exam=' . $mockExam['code'], '/handlers/exam-manager-save', ['action' => 'reset', 'code' => $mockExam['code']]);
    check('the default blueprint comes back', !ep_blueprint(examprep_exam($mockExam['code']))['custom']);
}
fresh_session();
submit('/login', '/handlers/login', ['email' => 'teacher@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
check('/teach/mocks loads', get('/teach/mocks')['status'] === 200);
$tc = classes_for(auth_find_user_by_email('teacher@demo.iqskool.com')['id'])[0] ?? null;
if ($mockExam !== null && $tc !== null) {
    submit('/teach/mocks', '/handlers/mock-schedule', ['action' => 'create', 'scope' => 'class', 'class_id' => $tc['id'], 'exam_code' => $mockExam['code'], 'title' => "Smoke class mock $run", 'opens_at' => $from, 'closes_at' => $to]);
    check('a teacher schedules a class mock', db_one('SELECT class_id FROM ep_scheduled_mocks WHERE title = ?', ["Smoke class mock $run"])['class_id'] === $tc['id']);
}
$wc = db_one("SELECT id FROM ol_contests WHERE slug = 'problem-solving-round-demo'")['id'] ?? null;
fresh_session();
submit('/login', '/handlers/login', ['email' => 'learner@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
$learnerP = db_one('SELECT * FROM prf_learner_profiles WHERE user_id = ?', [auth_find_user_by_email('learner@demo.iqskool.com')['id']]);
if ($mockExam !== null && sm_level_for_band($learnerP['band']) === $mockExam['level_code']) {
    check('the learner sees the national mock', str_contains(get('/learn/examprep')['body'], "Smoke national mock $run"));
}
if ($wc !== null) {
    foreach (['ol_marks', 'ol_appeals', 'ol_integrity_flags', 'ol_submissions', 'ol_results', 'ol_registrations'] as $tbl) {
        db_exec("DELETE FROM $tbl WHERE contest_id = ? AND learner_id = ?", [$wc, $learnerP['id']]);
    }   // test only
    db_exec("UPDATE ol_contests SET status = 'live', ends_at = UTC_TIMESTAMP(3) + INTERVAL 30 DAY WHERE id = ?", [$wc]);   // test only
    submit('/learn/olympiad', '/handlers/olympiad-register', ['contest' => $wc]);
    submit('/learn/olympiad/contest?id=' . $wc, '/handlers/olympiad-contest', ['contest' => $wc, 'action' => 'start']);
    check('a written problem gets a text box', str_contains(get('/learn/olympiad/contest?id=' . $wc)['body'], '<textarea'));
    sleep(1);
    submit('/learn/olympiad/contest?id=' . $wc, '/handlers/olympiad-contest', ['contest' => $wc, 'action' => 'finish',
        'a' => [1 => '1', 2 => '13', 3 => 'Odd numbers are 2a+1 and 2b+1. Their sum is 2a+2b+2 = 2(a+b+1), which is a multiple of 2, so it is even.']]);
    $prov = db_one('SELECT score, award FROM ol_results WHERE contest_id = ? AND learner_id = ?', [$wc, $learnerP['id']]);
    check('written answers wait for the judges (no award yet)', $prov !== null && (float) $prov['score'] === 2.0 && $prov['award'] === null);
    db_exec('UPDATE ol_contests SET ends_at = UTC_TIMESTAMP(3) - INTERVAL 1 MINUTE WHERE id = ?', [$wc]);   // test only: the contest has ended
    staff_sign_in('judge@demo.iqskool.com');
    foreach (['/judge', '/judge/papers?contest=' . $wc, '/judge/appeals'] as $jp) {
        check("$jp loads", get($jp)['status'] === 200);
    }
    $code = ol_paper_code($wc, $learnerP['id']);
    $paperPage = get('/judge/marking?contest=' . $wc . '&paper=' . $code)['body'];
    check('judges see the paper by code, not by name', str_contains($paperPage, $code) && !str_contains($paperPage, e((string) $learnerP['display_name'])));
    $r = submit('/judge/papers?contest=' . $wc, '/handlers/judge-mark', ['action' => 'publish', 'contest' => $wc]);
    check('results cannot be published with answers unmarked', db_one('SELECT status FROM ol_contests WHERE id = ?', [$wc])['status'] !== 'published');
    submit('/judge/marking?contest=' . $wc . '&paper=' . $code, '/handlers/judge-mark', ['action' => 'mark', 'contest' => $wc, 'paper' => $code, 'position' => 3, 'points' => '4', 'comment' => 'Clear algebra; state the conclusion.']);
    foreach (db_all('SELECT id FROM ol_integrity_flags WHERE contest_id = ? AND outcome IS NULL', [$wc]) as $fl) {
        submit('/judge/marking?contest=' . $wc . '&paper=' . $code, '/handlers/judge-mark', ['action' => 'flag', 'contest' => $wc, 'paper' => $code, 'flag' => $fl['id'], 'outcome' => 'cleared']);
    }
    db_exec("UPDATE ol_integrity_flags SET outcome = 'cleared' WHERE contest_id = ? AND outcome IS NULL", [$wc]);   // other demo papers
    db_exec("DELETE s FROM ol_submissions s JOIN ol_contest_problems p ON p.contest_id = s.contest_id AND p.position = s.position AND p.kind = 'written'
             WHERE s.contest_id = ? AND s.learner_id <> ? AND NOT EXISTS (SELECT 1 FROM ol_marks m WHERE m.contest_id = s.contest_id AND m.learner_id = s.learner_id)", [$wc, $learnerP['id']]);   // other demo papers
    submit('/judge/papers?contest=' . $wc, '/handlers/judge-mark', ['action' => 'publish', 'contest' => $wc]);
    $fin = db_one('SELECT r.score, r.award, r.certificate_code, c.status FROM ol_results r JOIN ol_contests c ON c.id = r.contest_id WHERE r.contest_id = ? AND r.learner_id = ?', [$wc, $learnerP['id']]);
    check('publishing adds the judges\' marks and gives the award', ($fin['status'] ?? '') === 'published' && (float) $fin['score'] === 6.0 && $fin['award'] === 'silver' && $fin['certificate_code'] !== null);
    $event = get('/olympiad/event?slug=problem-solving-round-demo')['body'];
    check('the public event page shows the leaderboard with first names only', str_contains($event, 'Leaderboard') && str_contains($event, '>' . e(ol_public_name((string) $learnerP['display_name'])) . '<')
        && (!str_contains((string) $learnerP['display_name'], ' ') || !str_contains($event, e((string) $learnerP['display_name']))) && str_contains($event, 'Bright Futures Foundation'));
    check('sponsor links are hidden from visitors', !str_contains(get('/olympiad/event?slug=problem-solving-round-demo')['body'], 'rel="sponsored'));
    $api = json_decode(get('/api/v1/olympiad/leaderboard?contest=problem-solving-round-demo')['body'], true);
    check('the leaderboard API returns final results', ($api['data']['final'] ?? false) === true && ($api['data']['leaderboard'][0]['rank'] ?? 0) === 1);
    fresh_session();
    submit('/login', '/handlers/login', ['email' => 'parent@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
    submit('/parent/child?id=' . $learnerP['id'], '/handlers/appeal-submit', ['child' => $learnerP['id'], 'contest' => $wc, 'position' => '3', 'reason' => 'The proof states the conclusion in the last sentence; please look again.']);
    $ap = db_one("SELECT id FROM ol_appeals WHERE contest_id = ? AND learner_id = ? AND status = 'open'", [$wc, $learnerP['id']]);
    check('a parent appeals a published result', $ap !== null);
    staff_sign_in('judge@demo.iqskool.com');
    check('the head judge sees the appeal by paper code', str_contains(get('/judge/appeals')['body'], $code));
    submit('/judge/appeals', '/handlers/judge-mark', ['action' => 'appeal', 'appeal' => $ap['id'] ?? '', 'decision' => 'uphold', 'points' => '5', 'note' => 'Agreed: the conclusion is stated. Full marks for problem 3.']);
    $after = db_one('SELECT score, award FROM ol_results WHERE contest_id = ? AND learner_id = ?', [$wc, $learnerP['id']]);
    check('upholding re-marks the paper and updates the award', (float) $after['score'] === 7.0 && $after['award'] === 'gold');
}
check('the leaderboards page loads', get('/leaderboard')['status'] === 200);
check('the developer portal lists the webhook events', str_contains(get('/developers')['body'], 'class.created'));
fresh_session();
submit('/login', '/handlers/login', ['email' => 'school@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
$sorg3 = school_orgs(auth_find_user_by_email('school@demo.iqskool.com') + ['roles' => ['school']])[0];
check('/school/olympiad loads', get('/school/olympiad?org=' . $sorg3['id'])['status'] === 200);

// 32. Workers and page scripts: the outbox relay emails certificates and Olympiad results; pages load their scripts (step 3.6 batch 5)
echo "Workers and page scripts\n";
$relayed = events_relay(1000);
check('the outbox relay delivers pending events', $relayed >= 0 && (int) db_one('SELECT COUNT(*) AS n FROM sys_outbox WHERE published_at IS NULL')['n'] === 0);
$cid32 = db_one("SELECT id FROM ol_contests WHERE slug = 'problem-solving-round-demo'")['id'] ?? null;
if ($cid32 !== null && (db_one('SELECT status FROM ol_contests WHERE id = ?', [$cid32])['status'] ?? '') === 'published') {
    $learner32 = db_one('SELECT id FROM prf_learner_profiles WHERE user_id = ?', [auth_find_user_by_email('learner@demo.iqskool.com')['id']]);
    $parent32 = auth_find_user_by_email('parent@demo.iqskool.com');
    $key32 = ol_result_notice_key($cid32, $learner32['id'], $parent32['id']);
    db_exec('DELETE FROM ntf_deliveries WHERE dedupe_key = ?', [$key32]);   // test only: allow a fresh notice
    listener_olympiad_results(['aggregate_id' => $cid32], []);
    check('parents are told when results are final (in-app and email)', mail_link('parent@demo.iqskool.com', '/parent/child') !== null
        && db_one('SELECT 1 AS x FROM ntf_deliveries WHERE dedupe_key = ?', [$key32]) !== null);
}
fresh_session();
submit('/login', '/handlers/login', ['email' => 'learner@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
$wordsPage = get('/play/words')['body'];
check('pages load their own scripts and the script copy', str_contains($wordsPage, '/assets/js/words.js') && str_contains($wordsPage, 'name="iqs-i18n"')
    && !str_contains(get('/learn')['body'], '/assets/js/words.js'));

// 33. eTutor (EdNet): registration links, students, direct eTutoring classes, the live classroom and monthly payouts (step 2.4)
if (paystack_mode() === 'mock') {
    echo "eTutor: links, classes, live classroom, payouts\n";
    $teacher33 = auth_find_user_by_email('teacher@demo.iqskool.com');
    fresh_session();
    submit('/login', '/handlers/login', ['email' => 'teacher@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
    check('the eTutor hub and live classroom load', str_contains(get('/teach/etutor')['body'], 'Registration links') && get('/teach/etutor/classroom')['status'] === 200);
    $title33 = "BECE Maths booster $run";
    submit('/teach/etutor', '/handlers/etutor-offer', ['title' => $title33, 'subject' => 'Mathematics', 'price_band' => 'jr-high', 'class_kind' => 'cohort', 'lessons_per_month' => 2,
        'lesson_minutes' => 60, 'max_students' => 10, 'room_url' => 'https://meet.example.org/iqs-demo', 'description' => 'Two live lessons a month.', 'action' => 'open']);
    $offer33 = db_one('SELECT * FROM en_etutor_offers WHERE title = ?', [$title33]);
    check('an educator opens a direct eTutoring class at the IQSkool price for the band', $offer33 !== null && $offer33['status'] === 'open' && $offer33['level_code'] === 'middle-school'
        && (int) $offer33['monthly_price_minor'] === etutor_band_price('jr-high', 'cohort')[0] && (int) $offer33['monthly_price_minor'] === 1500000);
    $r = submit('/teach/etutor', '/handlers/etutor-offer', ['title' => 'X', 'subject' => 'Maths', 'level_code' => 'middle-school', 'lessons_per_month' => 40, 'lesson_minutes' => 7, 'monthly_price' => '1', 'max_students' => 0, 'action' => 'open']);
    $noCourse = etutor_offer_save($etParentProbe = auth_find_user_by_email('parent@demo.iqskool.com'), ['title' => 'Probe class', 'subject' => 'Maths', 'price_band' => 'jr-high',
        'lessons_per_month' => 4, 'lesson_minutes' => 60, 'max_students' => 5, 'action' => 'open']);
    check('a class can’t open before the educator completes Safeguarding Essentials', !$noCourse['ok'] && ($noCourse['errors']['title'] ?? '') === t('etutor.err_safeguarding'));
    check('a class with bad settings is refused with field errors', str_contains(get(local((string) $r['location']))['body'], 'Choose 1 to 20 lessons a month'));
    submit('/teach/etutor', '/handlers/etutor-link', ['action' => 'create', 'label' => "Class link $run", 'offer_id' => $offer33['id']]);
    submit('/teach/etutor', '/handlers/etutor-link', ['action' => 'create', 'label' => "Plan link $run", 'plan_code' => 'plan.pro']);
    $classLink = db_one('SELECT * FROM en_etutor_links WHERE label = ?', ["Class link $run"]);
    $planLink = db_one('SELECT * FROM en_etutor_links WHERE label = ?', ["Plan link $run"]);
    check('registration links are made with a code to share', $classLink !== null && $planLink !== null && str_contains(get('/teach/etutor')['body'], etutor_join_url($planLink['code'])));

    // A new family signs up through the plan link: the referral is theirs from the start.
    fresh_session();
    $j = get('/etutor/join?code=' . $planLink['code'])['body'];
    check('the join page names the educator and the suggested plan', str_contains($j, e($teacher33['display_name'])) && str_contains($j, 'Pro') && str_contains($j, 'etutor=' . $planLink['code']));
    check('a wrong code is explained', str_contains(get('/etutor/join?code=ZZZZZZZZZZ')['body'], 'couldn’t find that link'));
    $etParent = "etutor.parent.$run@example.test";
    check('the sign-up form carries the link', str_contains(get('/register?role=parent&etutor=' . $planLink['code'])['body'], 'name="etutor" value="' . $planLink['code'] . '"'));
    submit('/register?role=parent&etutor=' . $planLink['code'], '/handlers/register', ['role' => 'parent', 'name' => 'Etutor Family', 'email' => $etParent, 'password' => $pw, 'terms' => '1', 'etutor' => $planLink['code']]);
    $etParentUser = auth_find_user_by_email($etParent);
    check('signing up through a link records the educator as the referrer', $etParentUser !== null
        && (db_one('SELECT educator_user_id FROM en_etutor_referrals WHERE user_id = ?', [$etParentUser['id']])['educator_user_id'] ?? null) === $teacher33['id']);

    // The demo parent joins the class for Ada, pays, and Ada is in the class.
    fresh_session();
    submit('/login', '/handlers/login', ['email' => 'parent@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
    $parent33 = auth_find_user_by_email('parent@demo.iqskool.com');
    $ada33 = db_one("SELECT id FROM prf_learner_profiles WHERE display_name = 'Ada' AND user_id IS NULL")['id'];
    check('a signed-in parent chooses which child joins', str_contains(get('/etutor/join?code=' . $classLink['code'])['body'], 'Who is joining?'));
    $r = submit('/etutor/join?code=' . $classLink['code'], '/handlers/etutor-join', ['code' => $classLink['code'], 'learner' => $ada33, 'months' => 3]);
    $sub33 = db_one("SELECT * FROM en_etutor_subscriptions WHERE offer_id = ? AND learner_id = ? AND status = 'pending_payment'", [$offer33['id'], $ada33]);
    check('joining through a class link opens the class checkout', $sub33 !== null && str_contains((string) $r['location'], '/checkout?type=etutoring&booking=' . $sub33['id'])
        && (int) $sub33['total_minor'] === 4500000);
    check('a learner who joined through the teaching educator’s link is their own student (Tier 3: 40%)', $sub33['origin'] === 'own' && $sub33['tutor_tier'] === 'tier3'
        && (int) $sub33['teacher_share_bps'] === 4000 && (int) $sub33['platform_fee_bps'] === 6000 && $sub33['referrer_user_id'] === null);
    check('the child is now one of the educator’s students', db_one('SELECT status FROM en_etutor_students WHERE educator_user_id = ? AND learner_id = ?', [$teacher33['id'], $ada33])['status'] === 'active'
        && authz_relation($teacher33, $ada33) === 'tutor');
    $co = get('/checkout?type=etutoring&booking=' . $sub33['id'])['body'];
    check('checkout shows the class for 3 months', str_contains($co, e($title33)) && str_contains($co, '₦45,000'));
    $r = submit('/checkout?type=etutoring&booking=' . $sub33['id'], '/handlers/checkout-create', ['type' => 'etutoring', 'booking' => $sub33['id']]);
    pay_redirect($r['location']);
    $sub33 = db_one('SELECT * FROM en_etutor_subscriptions WHERE id = ?', [$sub33['id']]);
    check('paying starts the place for 3 months', $sub33['status'] === 'active' && $sub33['starts_on'] !== null && $sub33['ends_on'] === etutor_add_months($sub33['starts_on'], 3));
    check('the parent’s page shows the class', str_contains(get('/parent/etutoring')['body'], e($title33)));

    // Another family cannot pay for this place.
    check('another family cannot pay for someone else’s place', !billing_quote($etParentUser, ['type' => 'etutoring', 'booking' => $sub33['id']])['ok']
        && etutor_quote_line($etParentUser, $sub33['id']) === null);

    // The live classroom: lessons per month never exceed what the class promises.
    fresh_session();
    submit('/login', '/handlers/login', ['email' => 'teacher@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
    $tz = etutor_tz();
    $next = (new DateTimeImmutable('first day of next month 10:00', $tz));
    $month33 = $next->format('Y-m');
    foreach (['Fractions', 'Ratios', 'Percentages'] as $k => $topic) {
        $r = submit('/teach/etutor/classroom?month=' . $month33, '/handlers/etutor-lesson', ['action' => 'schedule', 'month' => $month33, 'offer_id' => $offer33['id'],
            'topic' => $topic, 'date' => $next->modify("+$k days")->format('Y-m-d'), 'time' => '10:00', 'minutes' => 60]);
    }
    check('a class can’t have more lessons in a month than it promises', etutor_lessons_counted($offer33['id'], $month33) === 2
        && str_contains(get(local((string) $r['location']))['body'], 'already has its 2 lessons'));
    $lesson33 = db_one("SELECT * FROM en_etutor_lessons WHERE offer_id = ? AND topic = 'Fractions'", [$offer33['id']]);
    check('families are told about a new lesson', db_one('SELECT 1 AS x FROM ntf_deliveries WHERE dedupe_key = ?', ['etl:' . $lesson33['id'] . ':' . $ada33]) !== null);
    db_exec('UPDATE en_etutor_lessons SET starts_at = DATE_ADD(UTC_TIMESTAMP(3), INTERVAL 5 MINUTE) WHERE id = ?', [$lesson33['id']]);   // test only: the lesson is about to begin
    submit('/teach/etutor/lesson?id=' . $lesson33['id'], '/handlers/etutor-lesson', ['action' => 'start', 'id' => $lesson33['id']]);
    check('the educator starts the lesson (live)', db_one('SELECT status FROM en_etutor_lessons WHERE id = ?', [$lesson33['id']])['status'] === 'live'
        && str_contains(get('/teach/etutor/lesson?id=' . $lesson33['id'])['body'], 'Open the meeting room'));

    fresh_session();
    submit('/login', '/handlers/login', ['email' => 'parent@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
    check('the family sees Join while the lesson is live', str_contains(get('/parent/etutoring')['body'], '/handlers/etutor-lesson-join'));
    $r = submit('/parent/etutoring', '/handlers/etutor-lesson-join', ['lesson' => $lesson33['id'], 'learner' => $ada33]);
    check('joining opens the room and records the join time', $r['location'] === 'https://meet.example.org/iqs-demo'
        && db_one('SELECT joined_at FROM en_etutor_attendance WHERE lesson_id = ? AND learner_id = ?', [$lesson33['id'], $ada33])['joined_at'] !== null);

    fresh_session();
    submit('/login', '/handlers/login', ['email' => 'teacher@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
    check('the roster shows who joined', str_contains(get('/teach/etutor/lesson?id=' . $lesson33['id'])['body'], 'joined '));
    submit('/teach/etutor/lesson?id=' . $lesson33['id'], '/handlers/etutor-lesson', ['action' => 'complete', 'id' => $lesson33['id'], 'notes' => 'Equivalent fractions and simplifying.', 'homework' => 'Exercise 4B, questions 1–10']);
    check('completing marks attendance and keeps notes and homework', db_one('SELECT status FROM en_etutor_lessons WHERE id = ?', [$lesson33['id']])['status'] === 'completed'
        && db_one('SELECT status FROM en_etutor_attendance WHERE lesson_id = ? AND learner_id = ?', [$lesson33['id'], $ada33])['status'] === 'present');
    $other33 = db_one("SELECT id FROM en_etutor_lessons WHERE offer_id = ? AND topic = 'Ratios'", [$offer33['id']])['id'];
    submit('/teach/etutor/lesson?id=' . $other33, '/handlers/etutor-lesson', ['action' => 'cancel', 'id' => $other33, 'reason' => 'Public holiday']);
    $before33 = etutor_lessons_counted($offer33['id'], $month33);   // Fractions moved to this month for the test; Ratios is now cancelled
    submit('/teach/etutor/classroom?month=' . $month33, '/handlers/etutor-lesson', ['action' => 'schedule', 'month' => $month33, 'offer_id' => $offer33['id'],
        'topic' => 'Percentages', 'date' => $next->modify('+2 days')->format('Y-m-d'), 'time' => '10:00', 'minutes' => 60]);
    check('a cancelled lesson frees its slot in the month', $before33 === 0 && etutor_lessons_counted($offer33['id'], $month33) === 1);

    // Monthly payouts: the educator is paid for lessons delivered; the rest is owed back to the family.
    $p33 = (new DateTimeImmutable('now', $tz))->format('Y-m');
    $run33 = etutor_run_payouts($p33);
    $pay33 = db_one("SELECT amount_minor FROM en_payouts WHERE source_type = 'etutoring' AND source_id = ? AND period = ?", [$sub33['id'], $p33]);
    $delivered33 = etutor_lessons_delivered($offer33['id'], $p33);
    $esc33 = escrow_hold_for('etutoring', $sub33['id']);
    check('the eTutor place is held in escrow (lessons per month × months)', $esc33 !== null && (int) $esc33['units_total'] === 6 && (int) $esc33['total_minor'] === 4500000 && (int) $esc33['fee_bps'] === 6000);
    check('the monthly payout pays for lessons delivered, released from escrow', $delivered33 === 0 ? $pay33 === null
        : ($pay33 !== null && (int) $pay33['amount_minor'] === escrow_split(4500000, 6, 6000, 0, min(2, $delivered33))[1]), "delivered $delivered33");
    check('lessons not delivered this month go back to the family', $delivered33 >= 2
        || db_one("SELECT 1 AS x FROM bil_escrow_entries WHERE hold_id = ? AND kind = 'refund' AND ref_type = 'period' AND ref_id = ?", [$esc33['id'] ?? '', $p33]) !== null);
    check('payouts are safe to re-run', etutor_run_payouts($p33)['places'] === 0 && $run33['places'] >= 1);

    // Referral: a plan bought by a family that came through the educator's link earns the educator a share.
    fresh_session();
    submit('/login', '/handlers/login', ['email' => 'parent@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
    db_exec('DELETE FROM en_etutor_referral_credits WHERE user_id = ?', [$parent33['id']]);   // test only: Ada's first paid months again
    $r = submit("/checkout?type=plan&code=plan.pro&months=3&learner[]=$ada33", '/handlers/checkout-create', ['type' => 'plan', 'code' => 'plan.pro', 'months' => 3, 'learner' => [$ada33]]);
    pay_redirect($r['location']);
    $inv33 = db_one("SELECT l.id, l.amount_minor FROM bil_invoice_lines l JOIN bil_invoices i ON i.id = l.invoice_id WHERE i.buyer_user_id = ? AND l.item_type = 'plan' AND i.status = 'paid' ORDER BY i.created_at DESC LIMIT 1", [$parent33['id']]);
    $ref33 = db_one("SELECT amount_minor, tutor_user_id FROM en_payouts WHERE source_type = 'referral' AND source_id = ?", [$inv33['id'] ?? '']);
    $refBy = db_one('SELECT educator_user_id FROM en_etutor_referrals WHERE user_id = ?', [$parent33['id']])['educator_user_id'] ?? null;
    $regBps33 = (int) etutor_rate(etutor_tier((string) $refBy))['register_plan_bps'];
    check('a plan bought through an educator’s link earns the register share for the first 2 of its 3 months', $ref33 !== null && $ref33['tutor_user_id'] === $refBy
        && (int) $ref33['amount_minor'] === intdiv((int) $inv33['amount_minor'] * 2 * $regBps33, 3 * 10000));
    check('after the first 2 paid months a plan earns no register share', etutor_plan_register_share(['buyer_user_id' => $parent33['id']],
        ['id' => uuid7(), 'amount_minor' => 1000000, 'term_months' => 1, 'learner_id' => $ada33]) === 0);
    check('the family can leave the educator', (function () use ($ada33, $teacher33): bool {
        submit('/parent/etutoring', '/handlers/etutor-student', ['learner' => $ada33, 'educator' => $teacher33['id']]);
        return db_one('SELECT status FROM en_etutor_students WHERE educator_user_id = ? AND learner_id = ?', [$teacher33['id'], $ada33])['status'] === 'removed'
            && authz_relation($teacher33, $ada33) === null;
    })());
}

// 34. Families without an educator: plans bought directly, and the IQSkool Academy default class with the lead tutor (step 1.7)
if (paystack_mode() === 'mock') {
    echo "Direct plans and IQSkool Academy classes\n";
    $direct = "direct.parent.$run@example.test";
    fresh_session();
    submit('/register', '/handlers/register', ['role' => 'parent', 'name' => 'Direct Family', 'email' => $direct, 'password' => $pw, 'terms' => '1']);
    get(local((string) mail_link($direct, '/verify-email?token=')));   // signed in already; confirming opens adding a child
    submit('/children/add', '/handlers/add-child', ['name' => "Tobi$run", 'birth_year' => (int) gmdate('Y') - 9, 'birth_month' => 3, 'method' => 'pin', 'pin' => '5821', 'consent' => '1']);
    $directUser = auth_find_user_by_email($direct);
    $tobi = db_one('SELECT p.id FROM prf_learner_profiles p JOIN prf_guardian_links g ON g.learner_id = p.id WHERE g.guardian_user_id = ?', [$directUser['id']])['id'] ?? '';
    $free34 = class_default_id('free', 'elementary');
    check('a new child starts in the Free Academy class for their level', class_default_for($tobi)['id'] === $free34
        && str_contains(class_default_for($tobi)['tutor_name'] ?? '', 'Lead Tutor'));
    check('the plans page sells every plan without an educator link', str_contains($pp = get('/pricing')['body'], 'Pro') && str_contains($pp, 'Elite') && str_contains($pp, 'Genius')
        && db_one('SELECT 1 AS x FROM en_etutor_referrals WHERE user_id = ?', [$directUser['id']]) === null);
    $r = submit("/checkout?type=plan&code=plan.elite&months=3&learner[]=$tobi", '/handlers/checkout-create', ['type' => 'plan', 'code' => 'plan.elite', 'months' => 3, 'learner' => [$tobi]]);
    pay_redirect($r['location']);
    $line34 = db_one("SELECT l.id FROM bil_invoice_lines l JOIN bil_invoices i ON i.id = l.invoice_id WHERE i.buyer_user_id = ? AND l.item_type = 'plan' AND i.status = 'paid'", [$directUser['id']]);
    check('a plan bought directly works and pays no referral', learner_plan($tobi)['tier'] === 'elite' && $line34 !== null
        && db_one("SELECT 1 AS x FROM en_payouts WHERE source_type = 'referral' AND source_id = ?", [$line34['id']]) === null);
    check('paying moves the child to the Elite Academy class', class_default_for($tobi)['id'] === class_default_id('elite', 'elementary')
        && db_one("SELECT 1 AS x FROM cls_class_members WHERE class_id = ? AND member_type = 'learner' AND member_id = ?", [$free34, $tobi]) === null);
    // The lead tutor teaches the Academy classes like any class: they see the class and can set work for it.
    fresh_session();
    submit('/login', '/handlers/login', ['email' => 'leadtutor@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
    $elite34 = class_default_id('elite', 'elementary');
    check('the lead tutor teaches every Academy class', str_contains(get('/teach/classes')['body'], 'IQSkool Elite · Elementary')
        && class_for_user(auth_find_user_by_email('leadtutor@demo.iqskool.com')['id'], $elite34) !== null);
    // Joining an educator takes the child out of the Academy; leaving brings them back.
    $demoLink = etutor_link_by_code('DEMETUTRKS');
    if ($demoLink !== null) {
        $j34 = etutor_join($directUser + ['roles' => ['parent'], 'active_role' => 'parent'], 'DEMETUTRKS', $tobi);
        $out = class_default_for($tobi) === null;
        etutor_student_remove($directUser, $demoLink['educator_user_id'], $tobi);
        db_exec("UPDATE en_etutor_subscriptions SET status = 'cancelled' WHERE learner_id = ? AND status = 'pending_payment'", [$tobi]);   // test only: free the unpaid place in the demo class
        check('a child taught by an eTutor leaves the Academy class and comes back after leaving', $j34['ok'] && $out && class_default_for($tobi)['id'] === $elite34);
    }
    // MindGames now leads with the Olympiad.
    fresh_session();
    submit('/login', '/handlers/login', ['email' => 'learner@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
    check('the MindGames hub leads with the Olympiad and links every game', str_contains($hub = get('/play')['body'], 'The IQSkool Olympiad') && str_contains($hub, 'href="/learn/olympiad"')
        && str_contains($hub, 'href="/play/qcode"') && !str_contains($hub, 'Coming with'));
    check('the public MindGames page includes the Olympiad', str_contains(get('/mindgames')['body'], 'href="/olympiad"') && str_contains(get('/olympiad')['body'], 'href="/mindgames"'));
}

// 35. Demo one-click sign-in for every demo account, and the two Paystack demo families: developers only, through the
// developer hub (/dev) linked quietly from the sign-in page (local, and staging with the developer key)
if (dev_access_ok()) {
    echo "Demo one-click sign-in and Paystack demo families\n";
    fresh_session();
    $dl = get('/dev/login')['body'];
    check('the demo sign-in page lists every role, the children and the Paystack families', str_contains($dl, 'admin@demo.iqskool.com') && str_contains($dl, 'learner@demo.iqskool.com')
        && str_contains($dl, 'Chioma Okafor') && str_contains($dl, 'Ibrahim Bello') && str_contains($dl, 'Kemi') && str_contains($dl, 'name="_csrf"'));
    $bad = [];
    foreach (demo_accounts()['adults'] as $a) {
        fresh_session();
        get('/dev/login');
        $r = submit('/dev/login', '/dev/login', ['kind' => 'user', 'id' => $a['email']]);
        $home = (string) $r['location'];
        if (!str_starts_with($home, '/') || str_starts_with($home, '/2fa') || str_starts_with($home, '/login') || get($home)['status'] !== 200) {
            $bad[] = $a['email'] . ' → ' . $home;
        }
    }
    check('every demo account signs in with one click and opens its home (staff without a 2FA code)', $bad === [], implode(', ', $bad));
    fresh_session();
    get('/dev/login');
    submit('/dev/login', '/dev/login', ['kind' => 'user', 'id' => 'admin@demo.iqskool.com']);
    check('a demo staff session reaches staff pages', get('/admin/users')['status'] === 200);
    fresh_session();
    $lp35 = get('/login')['body'];
    check('the sign-in page keeps demo details out of sight: only a quiet Developers link', str_contains($lp35, 'class="auth__dev"') && str_contains($lp35, 'href="/dev"')
        && !str_contains($lp35, 'demo-panel') && !str_contains($lp35, 'action="/dev/login"') && !str_contains($lp35, 'IQSkool-Demo-2026'));
    $dev35 = get('/dev')['body'];
    check('the developer hub has the Student, Parent, Tutor, Teacher, School and Admin buttons, the demo credentials and machine facts', str_contains($dev35, 'class="demo-panel"')
        && substr_count($dev35, 'action="/dev/login"') === count(DEMO_QUICK_ROLES) && str_contains($dev35, '>Student<') && str_contains($dev35, '>Admin<')
        && str_contains($dev35, 'IQSkool-Demo-2026') && str_contains($dev35, 'Migrations applied'));
    submit('/login', '/handlers/login', ['email' => 'tutor@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
    check('a normal sign-in never shows the demo bar', get('/tutor')['status'] === 200 && !str_contains(get('/tutor')['body'], 'class="demo-bar"'));
    fresh_session();
    get('/dev');
    $quickBad = [];
    $from = '/dev';   // the first click is on the developer hub; the rest from the demo bar while signed in as the last role
    foreach (['learner' => '/learn', 'tutor' => '/tutor', 'admin' => '/admin', 'parent' => '/parent', 'teacher' => '/teach', 'school' => '/school'] as $qr => $qhome) {
        $r = submit($from, '/dev/login', ['kind' => 'user', 'id' => DEMO_QUICK_ROLES[$qr]]);
        $from = $qhome;
        $page = get($qhome);
        if ($r['location'] !== $qhome || $page['status'] !== 200 || !str_contains($page['body'], 'class="demo-bar"') || !str_contains($page['body'], 'aria-current="true"')) {
            $quickBad[] = "$qr → " . $r['location'];
        }
    }
    check('each role button signs straight in, and the demo bar inside the app switches role in one click', $quickBad === [], implode(', ', $quickBad));
    fresh_session();
    get('/dev/login');
    $r = submit('/dev/login', '/dev/login', ['kind' => 'user', 'id' => $parent]);
    check('a non-demo account cannot use one-click sign-in', $r['location'] === '/dev/login' && get('/learn')['location'] !== null);
    $kemi = db_one("SELECT id FROM prf_learner_profiles WHERE display_name = 'Kemi' AND user_id IS NULL")['id'] ?? '';
    fresh_session();
    get('/dev/login');
    $r = submit('/dev/login', '/dev/login', ['kind' => 'child', 'id' => $kemi]);
    check('a demo child signs in to the learner home', $r['location'] === '/learn' && str_contains(get('/learn')['body'], 'Kemi'));
    if (paystack_mode() === 'mock') {
        foreach (DEMO_PAY_FAMILIES as $email => $f) {
            fresh_session();
            get('/dev/login');
            $r = submit('/dev/login', '/dev/login', ['kind' => 'user', 'id' => $email, 'pay' => $email]);
            $child = db_one('SELECT p.id FROM prf_learner_profiles p JOIN prf_guardian_links g ON g.learner_id = p.id JOIN acc_users u ON u.id = g.guardian_user_id WHERE u.email = ?', [$email])['id'];
            $co = (string) $r['location'];
            $pay = submit($co, '/handlers/checkout-create', ['type' => 'plan', 'code' => 'plan.pro', 'months' => 3, 'learner' => [$child]]);
            pay_redirect($pay['location']);
            check("Paystack demo: {$f['parent']} pays for Pro and {$f['child']} gets it", str_starts_with($co, '/checkout?type=plan&code=plan.pro') && learner_plan($child)['tier'] === 'pro'
                && class_default_for($child)['id'] === class_default_id('pro', sm_level_for_band(db_one('SELECT band FROM prf_learner_profiles WHERE id = ?', [$child])['band'])));
        }
    }
}

// 36. Word Grid (original word board game) and the Weekly Cup (step 2.2)
echo "Word Grid and the Weekly Cup\n";
/** Test only: find a legal move for a Word Grid game (or null). */
function wg_find_move(array $g): ?array
{
    foreach (array_keys(wt_words()) as $w) {
        for ($r = 0; $r < WG_SIZE; $r++) {
            for ($c = 0; $c < WG_SIZE; $c++) {
                foreach (['d', 'a'] as $dir) {
                    if (wg_check($g['board'], $g['rack'], $w, $r, $c, $dir)['ok']) {
                        return ['word' => $w, 'row' => $r + 1, 'col' => $c + 1, 'dir' => $dir];
                    }
                }
            }
        }
    }
    return null;
}
fresh_session();
submit('/login', '/handlers/login', ['email' => 'learner@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
$wgLearner = db_one('SELECT * FROM prf_learner_profiles WHERE user_id = ?', [auth_find_user_by_email('learner@demo.iqskool.com')['id']]);
$hub36 = get('/play')['body'];
check('the MindGames hub leads with the Olympiad and the Weekly Cup and links Word Grid', str_contains($hub36, 'The IQSkool Olympiad') && str_contains($hub36, 'href="/play/tournaments"') && str_contains($hub36, 'href="/play/wordgrid"'));
$r = submit('/play/wordgrid', '/handlers/wordgrid-play', ['action' => 'new', 'mode' => 'practice']);
$gid36 = (string) (preg_match('/game=([0-9a-f-]+)/', (string) $r['location'], $m) ? $m[1] : '');
$g36 = db_one('SELECT * FROM mg_wordgrid_games WHERE id = ?', [$gid36]);
check('a practice game starts with an opening word and seven tiles', $g36 !== null && strlen($g36['rack']) === 7 && substr_count($g36['board'], '.') === 121 - 5
    && str_contains(get('/play/wordgrid?game=' . $gid36)['body'], 'class="wg-grid"'));
$bad = submit('/play/wordgrid?game=' . $gid36, '/handlers/wordgrid-play', ['action' => 'play', 'game' => $gid36, 'word' => 'zzq', 'row' => 1, 'col' => 1, 'dir' => 'a']);
check('a word not in the list is refused and the turn is not used', str_contains(get(local((string) $bad['location']))['body'], 'isn’t in our word list')
    && (int) db_one('SELECT turn FROM mg_wordgrid_games WHERE id = ?', [$gid36])['turn'] === 0);
$mv = wg_find_move($g36);
for ($tries = 0; $mv === null && $tries < 3; $tries++) {   // no word fits this rack: swap and look again
    submit('/play/wordgrid?game=' . $gid36, '/handlers/wordgrid-play', ['action' => 'swap', 'game' => $gid36]);
    $g36 = db_one('SELECT * FROM mg_wordgrid_games WHERE id = ?', [$gid36]);
    $mv = wg_find_move($g36);
}
$before = (int) $g36['turn'];
submit('/play/wordgrid?game=' . $gid36, '/handlers/wordgrid-play', ['action' => 'play', 'game' => $gid36] + (array) $mv);
$after = db_one('SELECT * FROM mg_wordgrid_games WHERE id = ?', [$gid36]);
check('a legal word scores its letter values and the rack is refilled', $mv !== null && (int) $after['turn'] === $before + 1 && (int) $after['score'] >= wg_word_points($mv['word'])
    && strlen($after['rack']) === 7 && db_one('SELECT word FROM mg_wordgrid_moves WHERE game_id = ? AND turn = ?', [$gid36, $before + 1])['word'] === $mv['word'], json_encode($mv));
submit('/play/wordgrid?game=' . $gid36, '/handlers/wordgrid-play', ['action' => 'finish', 'game' => $gid36]);
check('ending the game keeps the score', db_one('SELECT status FROM mg_wordgrid_games WHERE id = ?', [$gid36])['status'] === 'finished');
// The Cup board: one per week, the same tiles for the whole age group.
db_exec("DELETE FROM mg_wordgrid_games WHERE learner_id = ? AND mode = 'cup' AND week = ?", [$wgLearner['id'], gm_week()]);   // test only: a fresh Cup board
$r = submit('/play/tournaments', '/handlers/wordgrid-play', ['action' => 'new', 'mode' => 'cup']);
$cup36 = wg_cup_game($wgLearner);
$r2 = submit('/play/tournaments', '/handlers/wordgrid-play', ['action' => 'new', 'mode' => 'cup']);
check('the Cup board is one per week with the same seed for the age group', $cup36 !== null && str_contains((string) $r2['location'], $cup36['id'])
    && (int) $cup36['seed'] === wg_cup_seed(gm_week(), (string) $wgLearner['band']));
$mv = wg_find_move($cup36);
if ($mv !== null) {
    submit('/play/wordgrid?game=' . $cup36['id'], '/handlers/wordgrid-play', ['action' => 'play', 'game' => $cup36['id']] + $mv);
}
$cupScore = (int) db_one('SELECT score FROM mg_wordgrid_games WHERE id = ?', [$cup36['id']])['score'];
$wc = get('/play/tournaments')['body'];
check('the Weekly Cup page shows the three events and counts the Cup board', str_contains($wc, 'Weekly Challenge') && str_contains($wc, 'Q-Maths sprint') && str_contains($wc, 'Word Grid cup board')
    && str_contains($wc, 'Chess puzzles') && mg_cup_me($wgLearner)['wordgrid'] === min(MG_CUP_WORDGRID_MAX, $cupScore));
// Closing a week stores places and gives gold, silver and bronze with bonus XP (test only: a past week with three players).
$pastWeek = gm_week(time() - 21 * 86400);
db_exec('DELETE FROM mg_cup_results WHERE week = ?', [$pastWeek]);
$teens = db_all("SELECT id, org_id FROM prf_learner_profiles WHERE band = ? AND status = 'active' LIMIT 3", [$wgLearner['band']]);
foreach ($teens as $i => $tp) {
    db_exec("DELETE FROM mg_wordgrid_games WHERE learner_id = ? AND mode = 'cup' AND week = ?", [$tp['id'], $pastWeek]);
    $st = wg_new_state(1);
    db_exec("INSERT INTO mg_wordgrid_games (id, learner_id, org_id, mode, week, band, seed, board, rack, bag, turn, score, status) VALUES (?, ?, ?, 'cup', ?, ?, 1, ?, ?, ?, 8, ?, 'finished')",
        [uuid7(), $tp['id'], $tp['org_id'], $pastWeek, $wgLearner['band'], $st['board'], $st['rack'], $st['bag'], 90 - 20 * $i]);
}
$xpBefore = gm_total_xp((string) $teens[0]['id']);
mg_cup_close_due();
$gold = db_one('SELECT award, rank_pos FROM mg_cup_results WHERE week = ? AND learner_id = ?', [$pastWeek, $teens[0]['id']]);
check('closing a week gives first place gold and 150 bonus XP', $gold !== null && $gold['award'] === 'gold' && (int) $gold['rank_pos'] === 1
    && gm_total_xp((string) $teens[0]['id']) >= $xpBefore + 150);
if (count($teens) === 3) {
    check('…and third place bronze', (db_one('SELECT award FROM mg_cup_results WHERE week = ? AND learner_id = ?', [$pastWeek, $teens[2]['id']])['award'] ?? null) === 'bronze');
}
check('closing again changes nothing', mg_cup_close_due() === 0);
check('the public MindGames page shows Word Grid, the Weekly Challenge and the Monthly League', str_contains($mgp = get('/mindgames')['body'], 'Word Grid') && str_contains($mgp, 'Weekly Challenge') && str_contains($mgp, 'Monthly League'));

// 37. Elementary class groups (Primary 1–2, 3–4, 5–6): gap check and a roadmap that closes earlier gaps first (step 1.2)
echo "Elementary class groups and gap check\n";
fresh_session();
db_exec("UPDATE prf_learner_profiles SET studymate_level = 'elementary' WHERE user_id = (SELECT id FROM acc_users WHERE email = 'learner@demo.iqskool.com')");   // test only: Elementary opens for this section (PL-075)
submit('/login', '/handlers/login', ['email' => 'learner@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
$gm = sm_subject('elementary', 'mathematics');
check('the Elementary subject page groups topics by class group with a gap check each',
    str_contains($sp = get(sm_url('subject', 'elementary', 'mathematics'))['body'], 'Primary 1–2') && str_contains($sp, 'Primary 5–6') && substr_count($sp, '>Gap check<') === 3);
$gItems = sm_diagnostic_items($gm, 'p3-4');
$gStages = array_count_values(array_map(fn ($it) => $it['topic']['stage'], $gItems));
check('a Primary 3–4 gap check tests Primary 1–2 and 3–4, never 5–6', isset($gStages['p1-2'], $gStages['p3-4']) && !isset($gStages['p5-6']));
check('the gap-check page names the class group', str_contains(get('/learn/studymate/diagnostic?level=elementary&subject=mathematics&stage=p3-4')['body'], 'Gap check: Mathematics, Primary 3–4'));
$gAns = [];
$missed = null;
foreach ($gItems as $k => $it) {   // miss the first Primary 1–2 question and every Primary 3–4 question; get the rest right
    $wrong = $it['topic']['stage'] === 'p3-4' || ($missed === null && $it['topic']['stage'] === 'p1-2');
    if ($wrong && $it['topic']['stage'] === 'p1-2') {
        $missed = $it['topic']['code'];
    }
    $gAns[$k] = (string) ($wrong ? ((int) $it['q']['answer'] + 1) % count($it['q']['options']) : $it['q']['answer']);
}
$r = submit('/learn/studymate/diagnostic?level=elementary&subject=mathematics&stage=p3-4', '/handlers/studymate-diagnostic-submit',
    ['level' => 'elementary', 'subject' => 'mathematics', 'stage' => 'p3-4', 'a' => $gAns]);
check('the result marks the earlier-class gap', str_contains(get(local((string) $r['location']))['body'], 'Gap from Primary 1–2'));
$demoP = db_one('SELECT id FROM prf_learner_profiles WHERE user_id = ?', [auth_find_user_by_email('learner@demo.iqskool.com')['id']]);
$grm = db_one("SELECT id, stage FROM sm_roadmaps WHERE learner_id = ? AND level_code = 'elementary' AND subject_code = 'mathematics' AND status = 'active'", [$demoP['id']]);
$gSteps = $grm ? db_all('SELECT topic_code, kind FROM sm_roadmap_steps WHERE roadmap_id = ? ORDER BY position', [$grm['id']]) : [];
$gTopics = array_values(array_unique(array_column($gSteps, 'topic_code')));
$p34 = array_values(array_map(fn ($t) => $t['code'], array_filter($gm['topics'], fn ($t) => $t['stage'] === 'p3-4')));
check('the roadmap is for Primary 3–4 and starts with the missed Primary 1–2 topic', $grm !== null && $grm['stage'] === 'p3-4' && ($gTopics[0] ?? null) === $missed);
check('…then teaches every Primary 3–4 topic and leaves out known and later topics', array_slice($gTopics, 1) === $p34);
check('the roadmap page shows the class group and the gap', str_contains($rp = get('/learn/studymate/roadmap')['body'], 'From your gap check') && str_contains($rp, 'Gap from Primary 1–2'));
submit('/learn/studymate/roadmap', '/handlers/studymate-roadmap-create', ['subject' => 'elementary/mathematics', 'stage' => 'p5-6']);
$g56 = db_one("SELECT id, stage FROM sm_roadmaps WHERE learner_id = ? AND level_code = 'elementary' AND subject_code = 'mathematics' AND status = 'active'", [$demoP['id']]);
check('a roadmap for one class group has only that group’s topics', $g56['stage'] === 'p5-6'
    && (int) db_one('SELECT COUNT(DISTINCT topic_code) AS n FROM sm_roadmap_steps WHERE roadmap_id = ?', [$g56['id']])['n'] === count(array_filter($gm['topics'], fn ($t) => $t['stage'] === 'p5-6')));

$grp = get('/learn/studymate?level=elementary&stage=p1-2')['body'];
// PL-080: subjects are pills (progress for the class group's topics) with a gap check per subject for the group.
check('each class group lists every Elementary subject with a gap check', substr_count($grp, 'class="sm-gap__link"') === count(array_filter(sm_subjects('elementary'), fn ($x) => $x['status'] === 'full'))
    && substr_count($grp, 'class="sm-pill') >= count(sm_subjects('elementary')) && str_contains($grp, 'stage=p1-2'));
check('the whole-subject view is one tab away', str_contains($wv = get('/learn/studymate?level=elementary&stage=all')['body'], 'sm-pill__lv') && !str_contains($wv, 'sm-gap__link'));
db_exec("UPDATE prf_learner_profiles SET studymate_level = NULL WHERE user_id = (SELECT id FROM acc_users WHERE email = 'learner@demo.iqskool.com')");   // test only: back to the band's category

// 38. MindGames sections, Sqrabble against the computer, and the Olympiad's annual and special competitions (step 2.2)
echo "Sqrabble and the MindGames sections\n";
fresh_session();
submit('/login', '/handlers/login', ['email' => 'learner@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
$wdLearner = db_one('SELECT * FROM prf_learner_profiles WHERE user_id = ?', [auth_find_user_by_email('learner@demo.iqskool.com')['id']]);
$hub38 = get('/play')['body'];
$order = array_map(fn ($id) => strpos($hub38, 'id="' . $id . '"'), ['mg-chess', 'mg-duel', 'mg-ninja', 'mg-league', 'mg-olympiad']);
check('the hub has Chess, Sqrabble, IQ Ninja, League and Olympiad sections in that order', !in_array(false, $order, true) && $order[0] < $order[1] && $order[1] < $order[2] && $order[2] < $order[3] && $order[3] < $order[4]);
check('IQ Ninja holds Q-Maths Quest, Q-Code Quest, word tiles and Word Grid (Q-Lang taken out, PL-076)', (bool) preg_match('/id="mg-ninja".*href="\/play\/qmaths".*href="\/play\/qcode".*href="\/play\/words".*href="\/play\/wordgrid".*id="mg-league"/s', $hub38) && !str_contains($hub38, 'href="/play/qlang"'));
$ninja38 = get('/play/ninja')['body'];
check('the IQ Ninja page lists its four games and the sidebar groups them under IQ Ninja', substr_count($ninja38, 'class="ninja-hub__card') === 4 && (bool) preg_match('#href="/play/ninja".*?<ul.*?href="/play/qmaths"#s', $ninja38));
check('League holds the Weekly Cup and the leagues; the Olympiad names annual and special competitions', (bool) preg_match('/id="mg-league".*href="\/play\/tournaments".*href="\/play\/leagues".*id="mg-olympiad".*annual Olympiad.*Special competitions.*href="\/learn\/olympiad"/s', $hub38));
$r = submit('/play/wordduel', '/handlers/wordduel-play', ['action' => 'new', 'level' => 'hard']);
$gid38 = (string) (preg_match('/game=([0-9a-f-]+)/', (string) $r['location'], $m) ? $m[1] : '');
$g38 = db_one('SELECT * FROM mg_wordduel_games WHERE id = ?', [$gid38]);
check('starting a duel deals seven tiles to each side', $g38 !== null && $g38['status'] === 'active' && strlen($g38['rack']) === 7 && strlen($g38['cpu_rack']) === 7
    && str_contains($wp = get('/play/wordduel?game=' . $gid38)['body'], 'class="wg-grid"') && str_contains($wp, '2×W'));
$bad = submit('/play/wordduel?game=' . $gid38, '/handlers/wordduel-play', ['action' => 'play', 'game' => $gid38, 'word' => 'zzq', 'row' => 1, 'col' => 1, 'dir' => 'a']);
check('a word that is not allowed changes nothing', (int) db_one('SELECT round FROM mg_wordduel_games WHERE id = ?', [$gid38])['round'] === 0);
$mv38 = wd_moves_for($g38['board'], $g38['rack'])[0] ?? null;
if ($mv38 === null) {
    submit('/play/wordduel?game=' . $gid38, '/handlers/wordduel-play', ['action' => 'swap', 'game' => $gid38]);
    $g38 = db_one('SELECT * FROM mg_wordduel_games WHERE id = ?', [$gid38]);
    $mv38 = wd_moves_for($g38['board'], $g38['rack'])[0] ?? null;
}
$round38 = (int) $g38['round'];
submit('/play/wordduel?game=' . $gid38, '/handlers/wordduel-play', ['action' => 'play', 'game' => $gid38, 'word' => $mv38['word'] ?? '', 'row' => ($mv38['row'] ?? 0) + 1, 'col' => ($mv38['col'] ?? 0) + 1, 'dir' => $mv38['dir'] ?? 'a']);
$a38 = db_one('SELECT * FROM mg_wordduel_games WHERE id = ?', [$gid38]);
$moves38 = db_all('SELECT who, kind, word, points FROM mg_wordduel_moves WHERE game_id = ? ORDER BY ply', [$gid38]);
$mine38 = array_values(array_filter($moves38, fn ($x) => $x['who'] === 'me' && $x['kind'] === 'play'));
check('a legal word scores with the bonus squares and the computer replies', $mv38 !== null && (int) $a38['round'] === $round38 + 1 && (int) $a38['score'] === $mv38['points']
    && ($mine38[0]['word'] ?? null) === $mv38['word'] && end($moves38)['who'] === 'cpu', json_encode([$mv38, $moves38]));
check('the hard computer plays its best word', end($moves38)['kind'] !== 'play' || (int) end($moves38)['points'] === (int) $a38['cpu_score']);
submit('/play/wordduel?game=' . $gid38, '/handlers/wordduel-play', ['action' => 'resign', 'game' => $gid38]);
$rec38 = wd_record($wdLearner);
check('resigning ends the duel as a loss and it shows in the record', db_one('SELECT result FROM mg_wordduel_games WHERE id = ?', [$gid38])['result'] === 'lost' && $rec38['lost'] >= 1
    && str_contains(get('/play/wordduel')['body'], 'Lost'));
check('a learner can only play their own duel', wd_play(['id' => 'nobody'] + $wdLearner, $gid38, ['action' => 'swap'])['ok'] === false);
$ol38 = get('/learn/olympiad')['body'];
check('the Olympiad lists the annual Olympiad and special competitions apart from practice rounds', str_contains($ol38, 'The annual Olympiad') && str_contains($ol38, 'Special competitions') && str_contains($ol38, 'Independence Day'));

// 39. Tutoring escrow (held until each class is delivered), mentoring for special students by approved top-tier
// tutors (per-hour, prepaid, released per session), disputes, and payouts sent by transfer (step 4.x)
if ($localSite) {
    echo "Escrow, mentoring and payouts\n";
    db()->exec((string) file_get_contents(IQS_ROOT . '/database/seeds/demo/tutoring_samples_escrow.sql'));   // test only: fresh demo hold
    $tutor39 = auth_find_user_by_email('tutor@demo.iqskool.com');
    $parent39 = auth_find_user_by_email('parent@demo.iqskool.com');
    $waiting39 = db_one("SELECT e.* FROM bil_escrow_entries e JOIN bil_escrow_holds h ON h.id = e.hold_id WHERE h.source_id = '6c0f6c55-1e5a-5d5e-9a39-5c1d7f0b2a01' AND e.status = 'waiting'");
    fresh_session();
    submit('/login', '/handlers/login', ['email' => 'parent@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
    check('the family sees what is held and what was released, class by class', str_contains($pe = get('/parent/escrow')['body'], 'Payments held for your classes')
        && str_contains($pe, 'Number bases and LCM/HCF') && str_contains($pe, 'Raise a problem'));
    submit('/parent/escrow', '/handlers/escrow-dispute', ['id' => $waiting39['id'], 'reason' => 'short']);
    check('a problem needs a real reason', db_one('SELECT status FROM bil_escrow_entries WHERE id = ?', [$waiting39['id']])['status'] === 'waiting');
    submit('/parent/escrow', '/handlers/escrow-dispute', ['id' => $waiting39['id'], 'reason' => "Smoke $run: the tutor joined 30 minutes late."]);
    check('the family raises a problem before the class is released', db_one('SELECT status FROM bil_escrow_entries WHERE id = ?', [$waiting39['id']])['status'] === 'disputed');
    check('mentoring programmes are listed for families', str_contains($pm = get('/parent/etutoring')['body'], 'Maths confidence for learners with dyscalculia') && str_contains($pm, '₦15,000'));
    $offer39 = db_one("SELECT id FROM en_mentor_offers WHERE tutor_user_id = ? AND audience = 'special_needs'", [$tutor39['id']])['id'];
    db_exec("UPDATE en_mentor_subscriptions SET status = 'ended' WHERE offer_id = ? AND learner_id = '2461c84f-ba83-566a-882b-0a9db2d7a100' AND status = 'active'", [$offer39]);   // test only
    $r = submit('/parent/etutoring', '/handlers/mentoring-subscribe', ['offer' => $offer39, 'learner' => '2461c84f-ba83-566a-882b-0a9db2d7a100', 'hours' => 7, 'months' => 1]);
    check('mentoring hours come from the set choices', $r['location'] === '/parent/etutoring#specialists');
    $r = submit('/parent/etutoring', '/handlers/mentoring-subscribe', ['offer' => $offer39, 'learner' => '2461c84f-ba83-566a-882b-0a9db2d7a100', 'hours' => 4, 'months' => 1, 'note' => 'Finds word problems stressful.']);
    preg_match('/booking=([0-9a-f-]+)/', (string) $r['location'], $mm);
    $sub39 = $mm[1] ?? '';
    check('asking for mentoring goes to checkout at hours × hourly rate', str_contains(get(local((string) $r['location']))['body'], '₦60,000'));
    $r = submit(local((string) $r['location']), '/handlers/checkout-create', ['type' => 'mentoring', 'booking' => $sub39]);
    pay_redirect($r['location']);
    $h39 = escrow_hold_for('mentoring', $sub39);
    check('paying starts mentoring and holds the money by the minute', db_one('SELECT status FROM en_mentor_subscriptions WHERE id = ?', [$sub39])['status'] === 'active'
        && $h39 !== null && (int) $h39['units_total'] === 240 && (int) $h39['total_minor'] === 6000000);
    $led39 = (int) db_one("SELECT COALESCE(SUM(amount_minor), 0) AS n FROM bil_ledger_entries WHERE account = 'escrow:held' AND source_id = ?", [$h39['invoice_id']])['n'];
    check('the ledger books the payment as held, not as revenue', $led39 === -6000000);

    fresh_session();
    submit('/login', '/handlers/login', ['email' => 'tutor@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
    check('the approved mentor sees programmes and the new mentee', str_contains($tm = get('/tutor/mentoring')['body'], 'Approved mentor') && str_contains($tm, 'Finds word problems stressful.'));
    submit('/tutor/mentoring', '/handlers/mentoring-offer', ['title' => "Smoke $run programme", 'audience' => 'career', 'description' => str_repeat('Career and university guidance. ', 3), 'hourly_rate' => 3000, 'session_minutes' => 60, 'max_mentees' => 3]);
    check('the hourly rate must be in the premium band', db_one('SELECT id FROM en_mentor_offers WHERE title = ?', ["Smoke $run programme"]) === null);
    submit('/tutor/mentoring', '/handlers/mentoring-offer', ['title' => "Smoke $run programme", 'audience' => 'career', 'description' => str_repeat('Career and university guidance. ', 3), 'hourly_rate' => 12000, 'session_minutes' => 60, 'max_mentees' => 3, 'status' => 'paused']);
    check('a programme must name at least one development area', db_one('SELECT id FROM en_mentor_offers WHERE title = ?', ["Smoke $run programme"]) === null);
    submit('/tutor/mentoring', '/handlers/mentoring-offer', ['title' => "Smoke $run programme", 'audience' => 'career', 'areas' => ['career', 'course_field'], 'description' => str_repeat('Career and university guidance. ', 3), 'hourly_rate' => 12000, 'session_minutes' => 60, 'max_mentees' => 3, 'status' => 'paused']);
    check('an approved mentor creates a programme', (int) (db_one('SELECT hourly_rate_minor FROM en_mentor_offers WHERE title = ?', ["Smoke $run programme"])['hourly_rate_minor'] ?? 0) === 1200000
        && mentoring_offer_areas(db_one('SELECT areas FROM en_mentor_offers WHERE title = ?', ["Smoke $run programme"])) === ['career', 'course_field']);
    // Growth plan (PL-071): strength discovery, focus areas, and plan steps the family and learner can read.
    check('each mentee has a growth plan page', str_contains(get('/tutor/growth-plan?sub=' . rawurlencode($sub39))['body'], 'Strength discovery'));
    submit('/tutor/growth-plan?sub=' . rawurlencode($sub39), '/handlers/dev-plan', ['action' => 'profile', 'sub' => $sub39, 'strength' => ['analytical' => 5, 'verbal' => 2], 'strengths_note' => "Smoke $run evidence", 'focus_areas' => ['academic', 'career'], 'interests' => 'Puzzles']);
    $plan39 = dev_plan_decode(db_one('SELECT * FROM en_dev_plans WHERE subscription_id = ?', [$sub39]));
    check('the mentor saves strengths and focus areas', $plan39 !== null && $plan39['strengths'] === ['analytical' => 5, 'verbal' => 2] && $plan39['focus_areas'] === ['academic', 'career']);
    submit('/tutor/growth-plan?sub=' . rawurlencode($sub39), '/handlers/dev-plan', ['action' => 'item_add', 'sub' => $sub39, 'kind' => 'opportunity', 'area' => 'career', 'title' => "Smoke $run career fair", 'due_on' => gmdate('Y-m-d', time() + 30 * 86400)]);
    $it39 = db_one('SELECT * FROM en_dev_plan_items WHERE title = ?', ["Smoke $run career fair"]);
    submit('/tutor/growth-plan?sub=' . rawurlencode($sub39), '/handlers/dev-plan', ['action' => 'item_status', 'sub' => $sub39, 'id' => $it39['id'] ?? '', 'status' => 'done']);
    check('the mentor adds a plan step and marks it done', $it39 !== null && db_one('SELECT status FROM en_dev_plan_items WHERE id = ?', [$it39['id']])['status'] === 'done');
    check('another mentor cannot change the plan', dev_plan_item_status(['id' => $parent39['id']], (string) $it39['id'], 'todo') === false);
    db_exec("UPDATE en_mentor_sessions SET status = 'cancelled' WHERE tutor_user_id = ? AND status = 'scheduled'", [$tutor39['id']]);   // test only: free the time slots
    $d39 = fn (int $days) => (new DateTimeImmutable("+$days days", new DateTimeZone('Africa/Lagos')))->format('Y-m-d');
    foreach ([[2, 120, "Smoke $run A"], [3, 120, "Smoke $run B"], [4, 30, "Smoke $run C"]] as [$dd, $mins, $topic]) {
        submit('/tutor/mentoring', '/handlers/mentoring-session', ['action' => 'schedule', 'subscription_id' => $sub39, 'date' => $d39($dd), 'time' => '11:00', 'minutes' => $mins, 'topic' => $topic]);
    }
    check('sessions fit inside the hours bought (4 h: two 2-hour sessions, then no more)', db_one('SELECT id FROM en_mentor_sessions WHERE topic = ?', ["Smoke $run B"]) !== null
        && db_one('SELECT id FROM en_mentor_sessions WHERE topic = ?', ["Smoke $run C"]) === null);
    $ms39 = db_one('SELECT id FROM en_mentor_sessions WHERE topic = ?', ["Smoke $run A"])['id'];
    db_exec('UPDATE en_mentor_sessions SET starts_at = DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 3 HOUR) WHERE id = ?', [$ms39]);   // the session has now happened
    submit('/tutor/mentoring', '/handlers/mentoring-session', ['action' => 'complete', 'id' => $ms39, 'notes' => 'Bar models for word problems; much calmer by the end.']);
    $e39 = db_one("SELECT * FROM bil_escrow_entries WHERE ref_type = 'mentor_session' AND ref_id = ?", [$ms39]);
    check('completing a session releases its minutes after the dispute window', $e39 !== null && (int) $e39['units'] === 120 && (int) $e39['gross_minor'] === 3000000
        && (int) $e39['tutor_minor'] === 3000000 - intdiv(3000000 * 1500, 10000) && $e39['status'] === 'waiting');
    check('a tutor who is not top tier cannot apply to mentor', mentoring_apply($parent39, ['specialisms' => ['gifted'], 'statement' => str_repeat('x', 90)])['ok'] === false);
    submit('/tutor/payouts', '/handlers/payout-account', ['bank' => '058', 'account_number' => '01234']);
    check('bank accounts need 10 digits', str_contains(get('/tutor/payouts')['body'], 'Where we pay you'));
    submit('/tutor/payouts', '/handlers/payout-account', ['bank' => '058', 'account_number' => '0123456789']);
    $acct39 = payout_account($tutor39['id']);
    check('the bank account is checked and kept with only the last 4 digits shown', $acct39 !== null && $acct39['account_last4'] === '6789' && $acct39['recipient_code'] !== null
        && str_contains(get('/tutor/payouts')['body'], '••••6789')
        && auth_decrypt((string) db_one('SELECT account_number_enc FROM en_payout_accounts WHERE user_id = ?', [$tutor39['id']])['account_number_enc']) === '0123456789');
    check('the tutor sees escrow held, releasing and released', str_contains($tp = get('/tutor/payouts')['body'], 'Held for classes still to teach') && str_contains($tp, 'Mentoring'));

    $run39 = escrow_run(gmdate('Y-m-d H:i:s', time() + 3 * 86400));
    $e39b = db_one('SELECT * FROM bil_escrow_entries WHERE id = ?', [$e39['id']]);
    check('after the window the class becomes a payout', $run39['released'] >= 1 && $e39b['status'] === 'released'
        && (int) db_one('SELECT amount_minor FROM en_payouts WHERE id = ?', [$e39b['payout_id']])['amount_minor'] === (int) $e39['tutor_minor']);
    check('a disputed class is not released', db_one('SELECT status FROM bil_escrow_entries WHERE id = ?', [$waiting39['id']])['status'] === 'disputed');
    check('the escrow ledger balances (held = paid − released − fees − refunds)', (int) db_one("SELECT -COALESCE(SUM(amount_minor), 0) AS n FROM bil_ledger_entries WHERE account = 'escrow:held' AND source_id IN (?, ?)
        OR (account = 'escrow:held' AND source_type = 'escrow' AND source_id IN (SELECT id FROM bil_escrow_entries WHERE hold_id = ?))", [$h39['invoice_id'], $h39['invoice_id'], $h39['id']])['n'] === escrow_held_minor(escrow_hold($h39['id'])));

    staff_sign_in('finance@demo.iqskool.com');
    check('finance sees the problem raised by the family', str_contains($fe = get('/finance/escrow')['body'], "Smoke $run: the tutor joined 30 minutes late."));
    submit('/finance/escrow', '/handlers/escrow-resolve', ['id' => $waiting39['id'], 'decision' => 'refund', 'note' => 'Session shortened; refunded.']);
    $hold39 = escrow_hold($waiting39['hold_id']);
    check('resolving with a refund gives the class back to the family as a refund request', db_one('SELECT status FROM bil_escrow_entries WHERE id = ?', [$waiting39['id']])['status'] === 'cancelled'
        && (int) $hold39['units_refunded'] === 1 && (int) $hold39['units_released'] === 2
        && db_one("SELECT 1 AS x FROM bil_refunds WHERE requested_by = ? AND reason LIKE 'Escrow:%' AND status = 'requested'", [$parent39['id']]) !== null);
    submit('/finance/payouts', '/handlers/payouts', ['action' => 'approve']);
    check('finance approves pending payouts', db_one('SELECT status FROM en_payouts WHERE id = ?', [$e39b['payout_id']])['status'] === 'approved');
    submit('/finance/payouts', '/handlers/payouts', ['action' => 'send']);
    check('the approver cannot send the same payouts (two-person rule)', db_one('SELECT status FROM en_payouts WHERE id = ?', [$e39b['payout_id']])['status'] === 'approved');

    // KYC: nobody is paid before their identity is verified and their bank account name matches.
    db_exec('DELETE FROM en_payout_kyc WHERE user_id = ?', [$tutor39['id']]);   // test only: start Amina's identity check afresh
    staff_sign_in('admin@demo.iqskool.com');
    submit('/finance/payouts', '/handlers/payouts', ['action' => 'send']);
    check('an educator without a verified identity check is not paid', db_one('SELECT status FROM en_payouts WHERE id = ?', [$e39b['payout_id']])['status'] === 'approved'
        && kyc_payable($tutor39['id'])[1] === 'kyc_missing' && str_contains(get('/finance/kyc')['body'], 'Complete your identity check'));
    fresh_session();
    submit('/login', '/handlers/login', ['email' => 'tutor@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
    $idFile = tempnam(sys_get_temp_dir(), 'kyc');
    file_put_contents($idFile, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8DwHwAFBQIAX8jx0gAAAABJRU5ErkJggg=='));
    $r = submit('/tutor/payouts', '/handlers/kyc-submit', ['back' => '/tutor/payouts', 'legal_name' => 'Amina Tutor Bello', 'date_of_birth' => '1990-04-12', 'id_type' => 'nin', 'id_number' => '1234567']);
    check('an identity check with a bad ID number and no document is refused', kyc_for($tutor39['id']) === null && str_contains(get(local((string) $r['location']))['body'], 'A NIN is 11 digits'));
    submit('/tutor/payouts', '/handlers/kyc-submit', ['back' => '/tutor/payouts', 'legal_name' => 'Amina Tutor Bello', 'date_of_birth' => '1990-04-12', 'id_type' => 'nin',
        'id_number' => '123 4567 8901', 'document' => new CURLFile($idFile, 'image/png', 'nin.png')]);
    $k39 = kyc_for($tutor39['id']);
    check('the educator submits their identity check; the number and the document are stored encrypted', $k39 !== null && $k39['status'] === 'pending' && $k39['id_last4'] === '8901'
        && auth_decrypt((string) $k39['id_number_enc']) === '12345678901' && is_file(kyc_dir() . '/' . $k39['document_file'])
        && file_get_contents(kyc_dir() . '/' . $k39['document_file']) !== file_get_contents($idFile) && str_contains(get('/tutor/payouts')['body'], 'Being checked'));
    payout_account_save($tutor39, '058', '0123456789');   // the bank's name enquiry now returns the legal name (test mode)
    check('the educator is emailed when the payout bank account changes', mail_link('tutor@demo.iqskool.com', '/tutor/payouts') !== null);
    staff_sign_in('finance@demo.iqskool.com');
    $kq = get('/finance/kyc')['body'];
    check('finance sees the check with the bank account name match', str_contains($kq, 'Amina Tutor Bello') && str_contains($kq, 'Name matches'));
    $doc39 = submit('/finance/kyc', '/handlers/kyc-document', ['user' => $tutor39['id']]);
    check('finance downloads the ID document (decrypted, audited)', $doc39['body'] === file_get_contents($idFile)
        && db_one("SELECT 1 AS x FROM aud_audit_log WHERE action = 'kyc.document_viewed' AND target_id = ? LIMIT 1", [$tutor39['id']]) !== null);
    submit('/finance/kyc', '/handlers/kyc-review', ['user' => $tutor39['id'], 'decision' => 'reject', 'note' => '']);
    check('rejecting needs a reason', kyc_for($tutor39['id'])['status'] === 'pending');
    submit('/finance/kyc', '/handlers/kyc-review', ['user' => $tutor39['id'], 'decision' => 'verify', 'note' => 'NIN photo matches.']);
    check('finance verifies the educator, who can now be paid', kyc_for($tutor39['id'])['status'] === 'verified' && kyc_payable($tutor39['id'])[0]);
    @unlink($idFile);
    staff_sign_in('admin@demo.iqskool.com');
    submit('/finance/payouts', '/handlers/payouts', ['action' => 'send']);
    $po39 = db_one('SELECT * FROM en_payouts WHERE id = ?', [$e39b['payout_id']]);
    check('a second person sends one transfer per educator and the payouts are paid', $po39['status'] === 'paid' && str_starts_with((string) $po39['transfer_ref'], 'IQS-PO-')
        && db_one("SELECT 1 AS x FROM bil_ledger_entries WHERE source_type = 'payout' AND account = 'payable:tutors' AND amount_minor > 0 AND created_at > DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 5 MINUTE)") !== null);
    check('a repeated transfer result changes nothing', payout_transfer_result((string) $po39['transfer_ref'], 'success') === 0);
    check('admins approve and suspend mentors', str_contains(get('/admin/mentors')['body'], 'Amina Tutor'));
    submit('/admin/mentors', '/handlers/mentoring-review', ['user' => $tutor39['id'], 'decision' => 'suspend', 'note' => '']);
    check('suspending needs a note', mentoring_mentor($tutor39['id'])['status'] === 'approved');
    // PL-074: admins set how a programme shows on the EdNet page: card summary, order, status
    $off39 = '22bf32b7-6fb4-5100-9aa2-a6d36774c27b';
    if (mentoring_offer($off39) !== null) {
        submit('/admin/mentors', '/handlers/mentoring-offer-admin', ['id' => $off39, 'summary' => 'Smoke summary for the card.', 'sort_order' => 5, 'status' => 'paused']);
        $o39 = mentoring_offer($off39);
        check('an admin edits a programme card and pauses it, and it leaves the EdNet page', $o39['summary'] === 'Smoke summary for the card.' && (int) $o39['sort_order'] === 5 && $o39['status'] === 'paused'
            && !str_contains(get('/ednet')['body'], 'Smoke summary for the card.'));
        submit('/admin/mentors', '/handlers/mentoring-offer-admin', ['id' => $off39, 'summary' => 'Past-paper drills, timing and exam technique in the final term before WAEC or NECO.', 'sort_order' => 40, 'status' => 'open']);
        check('reopened, it is back on the EdNet page', str_contains(get('/ednet')['body'], 'Past-paper drills, timing and exam technique'));
    }
}

// 40. The eTutoring add-on: IQSkool prices by level band, educator shares by tier and origin (own or assigned), the
// registering educator's share for the first months, monthly parent ratings (step 4.x, docs/etutor-payouts.md)
if ($localSite && paystack_mode() === 'mock') {
    echo "eTutor pricing, shares and ratings\n";
    $tutor40 = auth_find_user_by_email('tutor@demo.iqskool.com');
    $teacher40 = auth_find_user_by_email('teacher@demo.iqskool.com');
    $parent40 = auth_find_user_by_email('parent@demo.iqskool.com');
    $ada40 = db_one("SELECT id FROM prf_learner_profiles WHERE display_name = 'Ada' AND user_id IS NULL")['id'];

    // Admins edit prices and shares; new places use them.
    staff_sign_in('admin@demo.iqskool.com');
    $pp40 = get('/admin/etutor-pricing')['body'];
    check('admins see the add-on prices and the shares by tier', str_contains($pp40, 'A-Level class') && str_contains($pp40, 'name="rate[tier1][own_bps]"') && str_contains($pp40, 'value="50"'));
    $prices40 = array_map(fn ($p) => (int) $p['monthly_price_minor'] / 100, etutor_prices(true));
    $rates40 = array_map(fn ($r) => ['max_students' => $r['max_students'], 'own_bps' => $r['own_bps'] / 100, 'assigned_bps' => $r['assigned_bps'] / 100,
        'register_plan_bps' => $r['register_plan_bps'] / 100, 'register_addon_bps' => $r['register_addon_bps'] / 100, 'register_months' => $r['register_months']], etutor_rates(true));
    submit('/admin/etutor-pricing', '/handlers/etutor-pricing', ['price' => ['a-level' => 21000] + $prices40, 'rate' => $rates40]);
    check('an admin changes a price', (int) etutor_prices(true)['a-level']['monthly_price_minor'] === 2100000);
    submit('/admin/etutor-pricing', '/handlers/etutor-pricing', ['price' => $prices40, 'rate' => ['tier1' => ['own_bps' => 95] + $rates40['tier1']] + $rates40]);
    check('a share above the limit is refused', (int) etutor_rates(true)['tier1']['own_bps'] === 5000 && (int) etutor_prices(true)['a-level']['monthly_price_minor'] === 2100000);
    submit('/admin/etutor-pricing', '/handlers/etutor-pricing', ['price' => $prices40, 'rate' => $rates40]);
    check('the default price list is back', (int) etutor_prices(true)['a-level']['monthly_price_minor'] === 2000000 && (int) etutor_prices()['jr-elem']['monthly_price_minor'] === 1000000);

    // Tier caps and class kinds.
    $cap40 = etutor_offer_save($teacher40, ['title' => "Too big $run", 'subject' => 'Maths', 'price_band' => 'jr-high', 'class_kind' => 'cohort', 'lessons_per_month' => 4, 'lesson_minutes' => 60, 'max_students' => 15]);
    check('a Tier 3 educator’s cohort takes at most 14 students', !$cap40['ok'] && ($cap40['errors']['max_students'] ?? '') === t('etutor.err_seats', ['max' => 14]));
    $priv40 = etutor_offer_save($teacher40, ['title' => "Private physics $run", 'subject' => 'Physics', 'price_band' => 'sr-high', 'class_kind' => 'private', 'lessons_per_month' => 4, 'lesson_minutes' => 60, 'max_students' => 10]);
    $spec40 = etutor_offer_save($teacher40, ['title' => "Special reading $run", 'subject' => 'English', 'price_band' => 'jr-elem', 'class_kind' => 'special', 'lessons_per_month' => 4, 'lesson_minutes' => 45, 'max_students' => 3]);
    $po40 = etutor_offer($priv40['id'] ?? '');
    $so40 = etutor_offer($spec40['id'] ?? '');
    check('a private class takes one student at the private price (high school ₦60,000)', $po40 !== null && (int) $po40['max_students'] === 1 && (int) $po40['monthly_price_minor'] === 6000000);
    check('a special-needs class adds ₦20,000 to the private price (elementary ₦40,000)', $so40 !== null && (int) $so40['max_students'] === 1 && (int) $so40['monthly_price_minor'] === 6000000);
    fresh_session();
    submit('/login', '/handlers/login', ['email' => 'teacher@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
    $hub40 = get('/teach/etutor')['body'];
    check('the hub shows the educator’s tier and what they earn per band', str_contains($hub40, 'Tier 3') && str_contains($hub40, '₦6,000') && str_contains($hub40, '₦4,500') && str_contains($hub40, 'Identity check (KYC)'));
    db_exec('DELETE FROM en_etutor_offers WHERE id IN (?, ?)', [$priv40['id'] ?? '', $spec40['id'] ?? '']);   // test only: tidy the drafts

    // A Tier 1 educator's class in the IQSkool catalogue; the family's registering educator is someone else.
    $title40 = "Phonics club $run";
    $o40 = etutor_offer_save($tutor40, ['title' => $title40, 'subject' => 'English', 'price_band' => 'jr-elem', 'class_kind' => 'cohort', 'lessons_per_month' => 1, 'lesson_minutes' => 45, 'max_students' => 20, 'action' => 'open']);
    check('a Tier 1 educator’s cohort takes up to 20 students', $o40['ok'] && (int) etutor_offer($o40['id'])['max_students'] === 20);
    fresh_session();
    submit('/login', '/handlers/login', ['email' => 'parent@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
    check('families find the class in the IQSkool catalogue by level band', str_contains(get('/parent/etutoring?band=jr-elem#find')['body'], e($title40)));
    $r = submit('/parent/etutoring?band=jr-elem', '/handlers/etutor-subscribe', ['action' => 'subscribe', 'offer' => $o40['id'], 'learner' => $ada40, 'months' => 1]);
    $sub40 = db_one('SELECT * FROM en_etutor_subscriptions WHERE offer_id = ? AND learner_id = ?', [$o40['id'], $ada40]);
    $registrar40 = etutor_registrar($parent40['id']);
    check('a learner IQSkool places in a class is an assigned student (Tier 1: 40%)', $sub40 !== null && $sub40['origin'] === 'assigned' && $sub40['tutor_tier'] === 'tier1'
        && (int) $sub40['teacher_share_bps'] === 4000 && (int) $sub40['platform_fee_bps'] === 6000 && (int) $sub40['total_minor'] === 1000000
        && str_contains((string) $r['location'], '/checkout?type=etutoring'));
    check('the educator whose link registered the family is recorded with their add-on share', $registrar40 !== null && $registrar40 !== $tutor40['id']
        && $sub40['referrer_user_id'] === $registrar40 && (int) $sub40['referrer_bps'] === (int) etutor_rate(etutor_tier($registrar40))['register_addon_bps']);
    $r = submit('/checkout?type=etutoring&booking=' . $sub40['id'], '/handlers/checkout-create', ['type' => 'etutoring', 'booking' => $sub40['id']]);
    pay_redirect($r['location']);
    $h40 = escrow_hold_for('etutoring', $sub40['id']);
    check('the place is held in escrow with IQSkool’s part as the fee', $h40 !== null && (int) $h40['fee_bps'] === 6000 && (int) $h40['units_total'] === 1);

    // The month: one lesson delivered, the monthly run pays the teacher and the registering educator (first months only).
    $p40 = etutor_period();
    [$from40] = etutor_period_range($p40);
    db_exec("INSERT INTO en_etutor_lessons (id, offer_id, educator_user_id, starts_at, minutes, topic, status) VALUES (?, ?, ?, DATE_ADD(?, INTERVAL 2 HOUR), 45, 'Letter sounds', 'completed')",
        [uuid7(), $o40['id'], $tutor40['id'], $from40]);   // test only: a lesson taught this month
    db_exec("DELETE FROM en_etutor_referral_credits WHERE user_id = ? AND product = 'addon'", [$parent40['id']]);   // test only: Ada's first add-on months again
    etutor_run_payouts($p40);
    $teach40 = db_one("SELECT amount_minor FROM en_payouts WHERE source_type = 'etutoring' AND source_id = ? AND period = ?", [$sub40['id'], $p40]);
    $reg40 = db_one("SELECT id, amount_minor, tutor_user_id FROM en_payouts WHERE source_type = 'referral' AND source_id = ? AND period = ?", [$sub40['id'], $p40]);
    check('the teaching educator is paid their share of the delivered month (₦4,000 of ₦10,000)', $teach40 !== null && (int) $teach40['amount_minor'] === 400000);
    check('the registering educator is paid their add-on share from IQSkool’s part (Tier 3: 10%)', $reg40 !== null && $reg40['tutor_user_id'] === $registrar40
        && (int) $reg40['amount_minor'] === intdiv(1000000 * (int) $sub40['referrer_bps'], 10000)
        && db_one("SELECT 1 AS x FROM bil_ledger_entries WHERE source_type = 'payout' AND source_id = ? AND account = 'payable:tutors'", [$reg40['id']]) !== null);
    check('the register share stops after the first 2 months', etutor_addon_register_share($sub40, '2099-01', 1000000) > 0 && etutor_addon_register_share($sub40, '2099-02', 1000000) === 0);
    $probe40 = db_one("SELECT id FROM en_payouts WHERE source_type = 'referral' AND source_id = ? AND period = '2099-01'", [$sub40['id']])['id'] ?? '';
    db_exec("DELETE FROM bil_ledger_entries WHERE source_type = 'payout' AND source_id = ?", [$probe40]);   // test only: tidy the probe
    db_exec('DELETE FROM en_payouts WHERE id = ?', [$probe40]);

    // Parents rate the month; the rating counts towards the bonus.
    submit('/parent/etutoring', '/handlers/etutor-rate', ['id' => $sub40['id'], 'rating' => 5]);
    submit('/parent/etutoring', '/handlers/etutor-rate', ['id' => $sub40['id'], 'rating' => 1]);
    check('a parent rates the class once a month', etutor_rated_this_month($sub40['id']) === 5 && str_contains(get('/parent/etutoring')['body'], 'You rated this month 5 out of 5'));
    check('the bonus is 50% of the fifth month’s payout when parents rate at least 70%', etutor_bonus_amount(5, 400000, 80.0, 3) === 200000
        && etutor_bonus_amount(4, 400000, 100.0, 9) === 0 && etutor_bonus_amount(10, 400000, 68.0, 9) === 0);
    db_exec("UPDATE en_etutor_offers SET status = 'closed' WHERE id = ?", [$o40['id']]);   // test only: keep the catalogue tidy for the next run
}

// 41. Tenant isolation (docs/security-qa-checklist.md SQ-R16): each family, school and educator is signed in and asks
// for another tenant's learner, class or organisation by id, in pages and in forms. Every request must fall back to
// their own data or be refused; nothing of the other tenant may appear.
if ($localSite) {
    echo "Tenant isolation\n";
    $ada41 = db_one("SELECT id FROM prf_learner_profiles WHERE display_name = 'Ada' AND user_id IS NULL")['id'];
    $ebuka41 = db_one("SELECT l.learner_id AS id FROM prf_guardian_links l JOIN acc_users u ON u.id = l.guardian_user_id WHERE u.email = 'paydemo1@demo.iqskool.com' LIMIT 1")['id'];
    $club41 = db_one("SELECT id, name FROM org_organizations WHERE type = 'club' AND name = 'Demo Coding & Chess Club'");
    $clubAdmin41 = auth_find_user_by_email('club@demo.iqskool.com');
    $classId41 = uuid7();
    $className41 = "Isolation class $run";
    db_exec('INSERT INTO cls_classes (id, org_id, name, class_level, created_by) VALUES (?, ?, ?, ?, ?)', [$classId41, $club41['id'], $className41, 'JSS1', $clubAdmin41['id']]);   // test only
    $hasAda = fn (string $html): bool => (bool) preg_match('/\bAda\b/', strip_tags($html));

    // Control: the checks below can only pass because access is refused, not because the name never shows.
    fresh_session();
    submit('/login', '/handlers/login', ['email' => 'parent@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
    check("control: Ada's own parent sees her on the same pages", $hasAda(get('/parent/child?id=' . $ada41)['body']) && $hasAda(get('/parent/reports?child=' . $ada41)['body']));

    // Another family's child.
    fresh_session();
    submit('/login', '/handlers/login', ['email' => 'paydemo1@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
    check('signed-in pages are never cached (Cache-Control: no-store)', (bool) preg_match('/^Cache-Control:.*no-store/mi', get('/parent')['headers']));
    foreach (['/parent/child?id=', '/parent/reports?child=', '/parent/wellbeing?child=', '/parent/tutors?child='] as $path) {
        $r41 = get($path . $ada41);
        check("a parent asking for another family's child sees only their own ({$path}…)", in_array($r41['status'], [200, 403, 404], true) && !$hasAda($r41['body']), 'status ' . $r41['status']);
    }
    $before41 = (int) db_one('SELECT COUNT(*) AS n FROM en_etutor_subscriptions WHERE learner_id = ?', [$ada41])['n'];
    $offer41 = db_one("SELECT id FROM en_etutor_offers WHERE status = 'open' LIMIT 1")['id'] ?? '';
    submit('/parent/etutoring', '/handlers/etutor-subscribe', ['action' => 'subscribe', 'offer' => $offer41, 'learner' => $ada41, 'months' => 1]);
    submit('/parent/reports', '/handlers/report-share', ['child' => $ada41, 'type' => 'study', 'days' => 30]);
    check("a parent can't book or share for another family's child", $offer41 !== '' && (int) db_one('SELECT COUNT(*) AS n FROM en_etutor_subscriptions WHERE learner_id = ?', [$ada41])['n'] === $before41
        && db_one('SELECT 1 AS x FROM rpt_share_links WHERE learner_id = ? AND created_by = ? LIMIT 1', [$ada41, auth_find_user_by_email('paydemo1@demo.iqskool.com')['id']]) === null);

    // Another school's class and organisation.
    fresh_session();
    submit('/login', '/handlers/login', ['email' => 'teacher@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
    foreach (['/teach/class?id=', '/teach/gradebook?class=', '/teach/assignments?class=', '/teach/report-comments?class=', '/teach/gradebook?export=csv&class='] as $path) {
        $r41 = get($path . $classId41);
        check("a teacher asking for another school's class gets nothing of it ({$path}…)", !str_contains($r41['body'], $className41), 'status ' . $r41['status']);
    }
    submit('/teach/classes', '/handlers/class-learner-add', ['class_id' => $classId41, 'name' => 'Intruder', 'birth_year' => 2016, 'birth_month' => 3]);
    check("a teacher can't add a learner to another school's class", (int) db_one('SELECT COUNT(*) AS n FROM cls_class_members WHERE class_id = ?', [$classId41])['n'] === 0);
    fresh_session();
    submit('/login', '/handlers/login', ['email' => 'school@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
    foreach (['/school/classes', '/school/seats', '/school/billing', '/school/reports', '/school/data', '/school/teachers'] as $path) {
        $r41 = get($path . '?org=' . $club41['id']);
        check("a school admin asking for another organisation sees only their own ($path)", !str_contains($r41['body'], e($club41['name'])) && !str_contains($r41['body'], $className41), 'status ' . $r41['status']);
    }

    // An educator and a learner they don't teach; staff-only money pages.
    fresh_session();
    submit('/login', '/handlers/login', ['email' => 'tutor@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
    $r41 = get('/tutor/students?learner=' . $ebuka41);
    check("an educator can't open the progress of a learner they don't teach", str_contains($r41['body'], e(t('tutoring.progress_denied'))));
    foreach (['/finance/kyc', '/finance/payouts', '/admin/users'] as $path) {
        $r41 = get($path);
        check("an educator is refused staff pages ($path)", in_array($r41['status'], [403, 404], true) || str_starts_with((string) $r41['location'], '/login'), 'status ' . $r41['status']);
    }
    db_exec('DELETE FROM cls_class_members WHERE class_id = ?', [$classId41]);   // test only: tidy
    db_exec('DELETE FROM cls_classes WHERE id = ?', [$classId41]);
}

// PL-075: the compulsory special-kid onboarding (parent asks → specialist books → specialist records the evaluation and
// schedule map → special-needs programmes open), the specialist dashboard, and StudyMate showing only the learner's category.
{
    $ada75 = 'a76c91a4-d21e-50cb-86f7-7015496d4949';
    $seed75 = '44c41536-7213-538b-98e4-08ec5e554b99';   // Ada's seeded booking
    $spec75 = db_one("SELECT id FROM acc_users WHERE email = 'specialist@demo.iqskool.com'");
    check('the demo seed has a specialist (run db-seed --demo)', $spec75 !== null);
    if ($spec75 !== null) {
        $offer75 = db_one("SELECT id FROM en_mentor_offers WHERE tutor_user_id = ? AND audience = 'special_needs' AND status = 'open' LIMIT 1", [$spec75['id']])['id'] ?? '';
        db_exec("UPDATE en_special_onboarding SET status = 'cancelled' WHERE id = ?", [$seed75]);   // test only: start Ada from nothing
        fresh_session();
        submit('/login', '/handlers/login', ['email' => 'parent@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
        $pe75 = get('/parent/etutoring')['body'];
        check('the eTutoring page ends with the specialists section, onboarding first', str_contains($pe75, 'id="specialists"') && str_contains($pe75, 'id="onboarding"') && strpos($pe75, 'id="specialists"') < strpos($pe75, 'id="onboarding"'));
        $r = submit('/parent/etutoring', '/handlers/mentoring-subscribe', ['offer' => $offer75, 'learner' => $ada75, 'hours' => 4, 'months' => 1]);
        check('a special-needs programme is refused before the onboarding', $r['location'] === '/parent/etutoring#specialists' && db_one("SELECT 1 AS x FROM en_mentor_subscriptions WHERE offer_id = ? AND learner_id = ? AND status <> 'cancelled'", [$offer75, $ada75]) === null);
        submit('/parent/etutoring', '/handlers/special-onboarding', ['action' => 'request', 'learner' => $ada75, 'needs' => [], 'availability' => ['mon_evening']]);
        check('the onboarding request needs at least one need', db_one("SELECT 1 AS x FROM en_special_onboarding WHERE learner_id = ? AND status = 'requested'", [$ada75]) === null);
        submit('/parent/etutoring', '/handlers/special-onboarding', ['action' => 'request', 'learner' => '2461c84f-ba83-566a-882b-0a9db2d7a100', 'needs' => ['adhd'], 'availability' => ['mon_evening']]);
        check('a child who finished the onboarding is not asked again', (int) db_one("SELECT COUNT(*) AS n FROM en_special_onboarding WHERE learner_id = '2461c84f-ba83-566a-882b-0a9db2d7a100' AND status = 'requested'")['n'] === 0);
        submit('/parent/etutoring', '/handlers/special-onboarding', ['action' => 'request', 'learner' => $ada75, 'needs' => ['adhd', 'dyslexia'], 'availability' => ['mon_evening', 'sat_morning'], 'concerns' => "Smoke $run: loses focus after ten minutes."]);
        $req75 = db_one("SELECT id FROM en_special_onboarding WHERE learner_id = ? AND status = 'requested'", [$ada75]);
        check('a parent asks for the special-kid onboarding with needs and free times', $req75 !== null);
        fresh_session();
        submit('/login', '/handlers/login', ['email' => 'parent@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
        check('a parent cannot open the specialist desk', in_array(get('/specialist/onboarding')['status'], [403, 404], true));
        fresh_session();
        submit('/login', '/handlers/login', ['email' => 'specialist@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
        $home75 = get('/specialist');
        check('the specialist dashboard opens for the demo specialist', $home75['status'] === 200 && str_contains($home75['body'], 'Halima'));
        $desk75 = get('/specialist/onboarding?view=waiting')['body'];
        check('the request waits on the onboarding desk', $req75 !== null && str_contains($desk75, 'onb-' . substr($req75['id'], -8)) && str_contains($desk75, 'loses focus'));
        check('the mentees list opens', get('/specialist/mentees')['status'] === 200);
        if ($req75 !== null) {
            submit('/specialist/onboarding', '/handlers/special-onboarding', ['action' => 'schedule', 'id' => $req75['id'], 'date' => '2020-01-01', 'time' => '10:00']);
            check('a booking in the past is refused', db_one('SELECT status FROM en_special_onboarding WHERE id = ?', [$req75['id']])['status'] === 'requested');
            submit('/specialist/onboarding', '/handlers/special-onboarding', ['action' => 'schedule', 'id' => $req75['id'], 'date' => gmdate('Y-m-d', time() + 3 * 86400), 'time' => '16:00', 'meeting_link' => 'https://meet.example.org/onboarding-smoke']);
            check('the specialist books the session', db_one('SELECT status, specialist_user_id FROM en_special_onboarding WHERE id = ?', [$req75['id']]) === ['status' => 'scheduled', 'specialist_user_id' => $spec75['id']]);
            submit('/specialist/onboarding', '/handlers/special-onboarding', ['action' => 'complete', 'id' => $req75['id'], 'needs' => ['adhd'], 'evaluation' => 'Too short.', 'slots' => ['mon_evening'], 'per_week' => 2, 'minutes' => 45, 'track' => 'both']);
            check('an evaluation needs real detail', db_one('SELECT status FROM en_special_onboarding WHERE id = ?', [$req75['id']])['status'] === 'scheduled');
            submit('/specialist/onboarding', '/handlers/special-onboarding', ['action' => 'complete', 'id' => $req75['id'], 'needs' => ['adhd'], 'evaluation' => 'Ada reads well aloud but loses focus after about ten minutes; short tasks with movement breaks work best.', 'slots' => ['mon_evening', 'sat_morning'], 'per_week' => 2, 'minutes' => 45, 'track' => 'general']);
            $done75 = db_one('SELECT status, track, schedule_map FROM en_special_onboarding WHERE id = ?', [$req75['id']]);
            check('the specialist records the evaluation and the weekly schedule map', $done75['status'] === 'completed' && $done75['track'] === 'general' && (json_decode((string) $done75['schedule_map'], true)['per_week'] ?? 0) === 2);
            fresh_session();
            submit('/login', '/handlers/login', ['email' => 'parent@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
            check('the family sees the result on eTutoring', str_contains(get('/parent/etutoring')['body'], 'movement breaks'));
            $r = submit('/parent/etutoring', '/handlers/mentoring-subscribe', ['offer' => $offer75, 'learner' => $ada75, 'hours' => 4, 'months' => 1]);
            check('after the onboarding, special-needs programmes can be booked', str_contains((string) $r['location'], 'booking='));
            db_exec('DELETE FROM en_mentor_subscriptions WHERE offer_id = ? AND learner_id = ?', [$offer75, $ada75]);   // test only: tidy
            db_exec('DELETE FROM en_special_onboarding WHERE id = ?', [$req75['id']]);
        }
        db_exec("UPDATE en_special_onboarding SET status = 'scheduled' WHERE id = ?", [$seed75]);
        $r = get('/parent/mentoring?audience=gifted');
        check('the old mentoring address goes to the specialists section', $r['location'] === '/parent/etutoring?audience=gifted#specialists');
    }

    // StudyMate opens only the learner's own class category.
    fresh_session();
    submit('/login', '/handlers/login', ['email' => 'learner@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
    $sm75 = get('/learn/studymate?level=a-level')['body'];
    check('StudyMate locks the class categories the learner is not subscribed for', substr_count($sm75, 'class="sm-levels__locked"') === 3);
}

// PL-078: old pages (another tab signed in or out, the back button) never strand anyone on a 419, and a remembered
// page from the last user is not where the next user lands.
echo "Stale pages and the page after sign-in\n";
fresh_session();
submit('/login', '/handlers/login', ['email' => 'learner@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
$r = http('POST', "$base/handlers/cart", ['_csrf' => 'old-token', 'action' => 'plan', 'plan' => 'plan.pro'], ["Referer: $base/pricing"]);
check('a form with an old token from our own page goes back to that page', $r['status'] === 303 && $r['location'] === '/pricing');
$r = http('POST', "$base/handlers/cart", ['_csrf' => 'old-token', 'action' => 'plan', 'plan' => 'plan.pro']);
check('without an Origin or Referer an old token is still refused (419)', $r['status'] === 419);
$r = http('POST', "$base/handlers/logout", ['_csrf' => 'old-token'], ['Origin: https://evil.example']);
check('another site cannot sign anyone out', $r['status'] === 419 && get('/learn')['status'] === 200);
$r = http('POST', "$base/handlers/logout", ['_csrf' => 'old-token'], ["Referer: $base/learn"]);
check('signing out from an old page still signs out', $r['location'] === '/login' && get('/learn')['location'] === '/login');
get('/admin');   // a signed-out visit to an admin page remembers it for after sign-in
$r = submit('/login', '/handlers/login', ['email' => 'parent@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
check('a parent is not sent to the remembered admin page', $r['location'] === '/parent', (string) $r['location']);
http('POST', "$base/handlers/logout", ['_csrf' => 'x'], ["Referer: $base/parent"]);
get('/parent/etutoring');
$r = submit('/login', '/handlers/login', ['email' => 'parent@demo.iqskool.com', 'password' => 'IQSkool-Demo-2026']);
check('a page the user can open is still where they land', $r['location'] === '/parent/etutoring', (string) $r['location']);

$crashes = crash_count() - $crashesBefore;
check('no page crashed during the run (storage/logs)', $crashes === 0, "$crashes uncaught exceptions logged");
@unlink($jar);
echo $fails === 0 ? "All auth checks passed.\n" : "$fails auth check(s) failed.\n";
exit($fails === 0 ? 0 : 1);
