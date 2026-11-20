<?php
/**
 * IQSkool — email: a one-time sign-in code, sent when the SMS to the account's verified phone could not be delivered.
 * Vars: code, minutes, purpose, phone (masked). The code is never put in the subject (lock screens show subjects).
 * Step 0.7 · docs/auth-guide.md §6
 */
declare(strict_types=1);

return static function (array $v): array {
    $lines = ["We couldn’t send a text message to {$v['phone']}, so here is your IQSkool code by email:", $v['code'],
              "It works for {$v['minutes']} minutes and only once.", 'If you didn’t try to sign in, you can ignore this email — your account is safe. Never share this code with anyone, including IQSkool staff.'];
    return ['subject' => 'Your IQSkool sign-in code', 'text' => implode("\n\n", $lines) . "\n\n— IQSkool", 'html' => mail_html_layout('Your sign-in code', $lines)];
};
