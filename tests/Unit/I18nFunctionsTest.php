<?php
/** IQSkool — Unit tests for includes/i18n_functions.php. Translations, lists, money and dates. */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class I18nFunctionsTest extends TestCase
{
    public function test_translation_with_variables(): void
    {
        $this->assertSame('Hi Ada', t('learner.hello', ['name' => 'Ada']));
        $this->assertSame('learner.no_such_key', t('learner.no_such_key'), 'missing keys show the key');
    }

    public function test_count_aware_translation(): void
    {
        $this->assertSame('1 place left', t_count('marketing.specialists.book.seats', 1));
        $this->assertSame('3 places left', t_count('marketing.specialists.book.seats', 3));
        $this->assertSame('0 places left', t_count('marketing.specialists.book.seats', 0));
        $this->assertSame('1 item', t_count('marketing.cart.count', 1));
        $this->assertSame('5 courses', t_count('marketing.techkids.tracks.n_courses', 5), 'a key without a _one form is used as it is');
        foreach (['lang/en/marketing.php', 'lang/en/common.php', 'lang/en/etutor.php'] as $f) {
            $this->assertStringNotContainsString('{n} place(s)', (string) file_get_contents(IQS_ROOT . '/' . $f));
        }
    }

    public function test_translation_lists(): void
    {
        $this->assertIsArray(t_list('marketing.studymate.how'));
        $this->assertSame([], t_list('learner.hello'), 'a string is not a list');
    }

    public function test_money_in_naira_from_minor_units(): void
    {
        $this->assertSame('₦4,500', format_money(450000));
        $this->assertSame('₦12.50', format_money(1250));
        $this->assertSame('£9', format_money(900, 'GBP'));
        $this->assertSame('XOF 1,000', format_money(100000, 'XOF'));
    }

    public function test_dates_are_shown_in_lagos_time(): void
    {
        $this->assertSame('1 Dec 2026', format_date('2026-12-01 10:00:00'));
        $this->assertSame('01:30', format_date('2026-12-01 00:30:00', 'H:i'));
    }

    public function test_money_html_marks_amounts_for_the_currency_menu(): void
    {
        $this->assertSame('<span data-money="450000">₦4,500</span>', money_html(450000));
        $this->assertSame('<span data-money="450000" data-money-keep>₦4,500</span>', money_html(450000, true));
    }

    public function test_t_money_escapes_the_sentence_and_keeps_the_spans(): void
    {
        $html = t_money('marketing.tutor.from', ['price' => 500000]);
        $this->assertStringContainsString('<span data-money="500000">₦5,000</span>', $html);
        $this->assertStringNotContainsString("\u{E000}", $html);
    }

    public function test_money_text_wraps_naira_amounts_in_fixed_copy(): void
    {
        $this->assertSame('Pro (<span data-money="450000">₦4,500</span>) &amp; <span data-money="0">₦0</span>', money_text('Pro (₦4,500) & ₦0'));
        $this->assertSame('<span data-money="1250050">₦12,500.50</span>', money_text('₦12,500.50'));
        $this->assertSame('&lt;b&gt;no price&lt;/b&gt;', money_text('<b>no price</b>'), 'text without amounts is only escaped');
    }

    public function test_currency_rates_are_listed_for_the_menu(): void
    {
        $rates = json_decode(currency_rates_json(), true);
        foreach (['USD', 'EUR', 'GHS', 'ZAR', 'KES', 'CAD', 'EGP'] as $code) {
            $this->assertArrayHasKey($code, $rates);
            $this->assertGreaterThan(0, $rates[$code][0]);
        }
    }
}
