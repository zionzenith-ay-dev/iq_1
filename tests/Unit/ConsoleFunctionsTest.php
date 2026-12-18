<?php
/** IQSkool — Unit tests for includes/console_functions.php (PL-071): small-count hiding for sponsors and readable labels. No database needed. */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class ConsoleFunctionsTest extends TestCase
{
    public function test_sponsor_counts_under_five_are_hidden(): void
    {
        $this->assertSame('0', sponsor_count(0));
        $this->assertSame(t('console.fewer_than', ['n' => 5]), sponsor_count(1));
        $this->assertSame(t('console.fewer_than', ['n' => 5]), sponsor_count(4));
        $this->assertSame('5', sponsor_count(5));
        $this->assertSame('1,250', sponsor_count(1250));
    }

    public function test_labels_come_from_copy_or_are_made_readable(): void
    {
        $this->assertSame('Contains a link', console_label('console.mod.reasons', 'contains_link'));
        $this->assertSame('Some new reason', console_label('console.mod.reasons', 'some_new_reason'));
        $this->assertSame('Math', console_label('console.none', 'MATH'));
    }
}
