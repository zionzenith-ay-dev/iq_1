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
}
