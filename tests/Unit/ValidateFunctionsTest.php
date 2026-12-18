<?php
/** IQSkool — Unit tests for includes/validate_functions.php. Rules-array validation. */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class ValidateFunctionsTest extends TestCase
{
    public function test_valid_input_is_cleaned(): void
    {
        [$clean, $errors] = validate(['name' => '  Ada  ', 'age' => '9', 'email' => 'a@b.ng', 'plan' => 'pro'],
            ['name' => 'required|min:2|max:40', 'age' => 'int', 'email' => 'email', 'plan' => 'in:pro,elite']);
        $this->assertSame([], $errors);
        $this->assertSame(['name' => 'Ada', 'age' => 9, 'email' => 'a@b.ng', 'plan' => 'pro'], $clean);
    }

    public function test_each_rule_reports_an_error(): void
    {
        [, $errors] = validate(['name' => '', 'age' => 'nine', 'email' => 'nope', 'plan' => 'gold', 'phone' => 'call me', 'bio' => 'x'],
            ['name' => 'required', 'age' => 'int', 'email' => 'email', 'plan' => 'in:pro,elite', 'phone' => 'phone', 'bio' => 'min:3']);
        $this->assertSame(['name', 'age', 'email', 'plan', 'phone', 'bio'], array_keys($errors));
    }

    public function test_optional_empty_fields_are_null(): void
    {
        [$clean, $errors] = validate([], ['note' => 'max:10']);
        $this->assertSame([], $errors);
        $this->assertNull($clean['note']);
    }
}
