<?php
/**
 * IQSkool — Unit tests for includes/mail_functions.php: header-injection and bad-address refusal, a valid MIME
 * message (plain and multipart, UTF-8 subject encoded), the log driver writing .eml files, the HTML layout escaping
 * its input, and every built email template returning a subject, text and HTML with its link. Step 0.7
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class MailFunctionsTest extends TestCase
{
    public function test_refuses_bad_addresses_and_header_injection(): void
    {
        $this->assertFalse(mail_send('not-an-email', 'Hi', 'Body'));
        $this->assertFalse(mail_send("a@example.com\r\nBcc: x@evil.test", 'Hi', 'Body'));
        $this->assertFalse(mail_send('a@example.com', "Hi\r\nBcc: x@evil.test", 'Body'));
    }

    public function test_plain_message(): void
    {
        $raw = mail_build_message('a@example.com', 'Héllo', "Line one\nLine two", null);
        [$head, $body] = explode("\r\n\r\n", $raw, 2);
        $this->assertStringContainsString('To: <a@example.com>', $head);
        $this->assertStringContainsString('Subject: =?UTF-8?', $head, 'non-ASCII subject is encoded');
        $this->assertStringContainsString('Content-Type: text/plain; charset=UTF-8', $head);
        $this->assertStringContainsString('Auto-Submitted: auto-generated', $head);
        $this->assertMatchesRegularExpression('/^Message-ID: <[a-f0-9]{32}@[^>]+>\r?$/m', $head);
        $this->assertSame("Line one\nLine two", quoted_printable_decode($body));
    }

    public function test_multipart_message(): void
    {
        $raw = mail_build_message('a@example.com', 'Hi', 'Text part', '<p>HTML part</p>');
        $this->assertMatchesRegularExpression('/boundary="(iqs[a-f0-9]{24})"/', $raw);
        preg_match('/boundary="([^"]+)"/', $raw, $m);
        $this->assertSame(3, substr_count($raw, '--' . $m[1]), 'two parts and the closing boundary');
        $this->assertStringContainsString('Content-Type: text/html; charset=UTF-8', $raw);
        $this->assertStringContainsString('<p>HTML part</p>', quoted_printable_decode($raw));
    }

    public function test_log_driver_writes_an_eml_file(): void
    {
        $dir = IQS_ROOT . '/storage/mail';
        $before = is_dir($dir) ? (glob("$dir/*.eml") ?: []) : [];
        $this->assertTrue(mail_log_send("Subject: unit\r\n\r\nbody"));
        $new = array_values(array_diff(glob("$dir/*.eml") ?: [], $before));
        $this->assertCount(1, $new);
        $this->assertStringContainsString('Subject: unit', (string) file_get_contents($new[0]));
        unlink($new[0]);
    }

    public function test_html_layout_escapes_input(): void
    {
        $html = mail_html_layout('<b>Hi</b>', ['Tom & <Jerry>'], 'https://iqskool.com/a?x=1&y=2', 'Go');
        $this->assertStringContainsString('&lt;b&gt;Hi&lt;/b&gt;', $html);
        $this->assertStringContainsString('Tom &amp; &lt;Jerry&gt;', $html);
        $this->assertStringContainsString('href="https://iqskool.com/a?x=1&amp;y=2"', $html);
        $this->assertStringContainsString('<html lang="en">', $html);
    }

    public function test_every_built_template_renders(): void
    {
        $vars = ['name' => 'Ada', 'child' => 'Tolu', 'learner' => 'Tolu', 'educator' => 'Mrs Bello', 'appraiser' => 'Mr Okafor',
                 'code' => '123456', 'cycle' => '2026/27', 'date' => '1 Dec 2026', 'closes' => '8 Dec 2026', 'days' => 3, 'minutes' => 10,
                 'exam' => 'WAEC', 'months' => 3, 'number' => 'IQS-0001', 'total' => '₦5,000', 'phone' => '+2348000000000',
                 'items' => ['StudyMate'], 'lines' => ['StudyMate — 3 months'], 'url' => 'https://iqskool.com/x',
                 'login_url' => 'https://iqskool.com/login', 'reset_url' => 'https://iqskool.com/reset-password?token=abc',
                 'title' => 'Fractions practice', 'class' => 'JSS 1A', 'due' => '5 Dec 2026', 'school' => 'Bright Stars School', 'inviter' => 'Mrs Bello',
                 'role' => 'Teacher', 'week' => '2026-W48', 'seats' => 120, 'po' => 'PO-2026-14',
                 'bank' => ['bank' => 'Example Bank', 'account_name' => 'IQSkool', 'account_number' => '0000000000'],
                 'course' => 'Assessment for Learning', 'hours' => 6, 'contest' => 'December Maths Challenge', 'score' => '7', 'rank' => 3,
                 'participants' => 120, 'award' => 'Gold', 'bank_name' => 'Example Bank', 'last4' => '6789', 'account_name' => 'AMINA BELLO',
                 'children' => [['name' => 'Tolu', 'totals' => ['minutes' => 45, 'active_days' => 3, 'accuracy' => 80, 'mastered' => 2], 'strengths' => ['Mathematics'], 'focus' => []],
                                ['name' => 'Ada', 'totals' => ['minutes' => 0, 'active_days' => 0, 'accuracy' => null, 'mastered' => 0], 'strengths' => [], 'focus' => []]]];
        $checked = 0;
        foreach (glob(IQS_ROOT . '/templates/emails/*.php') ?: [] as $file) {
            if (str_contains((string) file_get_contents($file), 'PLACEHOLDER')) {
                continue;
            }
            $name = basename($file, '.php');
            $msg = require_email_template($name, $vars);
            $this->assertNotSame('', trim($msg['subject']), "$name subject");
            $this->assertStringNotContainsString("\n", $msg['subject'], "$name subject is one line");
            $this->assertNotSame('', trim($msg['text']), "$name text");
            $this->assertStringContainsString('IQSkool', $msg['text'], "$name signs off");
            if (isset($msg['html'])) {
                $this->assertStringContainsString('<!doctype html>', $msg['html'], "$name html");
            }
            $checked++;
        }
        $this->assertGreaterThanOrEqual(10, $checked);
    }
}
