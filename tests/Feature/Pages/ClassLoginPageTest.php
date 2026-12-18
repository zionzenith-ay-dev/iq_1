<?php
/**
 * IQSkool — Feature test for /class-login: learners enter their class code first (step one); the form posts to the CSRF-protected handler with autocomplete off.
 * Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks. Step 0.7
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class ClassLoginPageTest extends PageTestCase
{
    public function test_class_code_step(): void
    {
        $html = $this->assertHtmlPage($this->page('/class-login'));
        $this->assertForm($html, '/handlers/class-login', ['step', 'code']);
        $this->assertMatchesRegularExpression('/<form[^>]*action="\/handlers\/class-login"[^>]*autocomplete="off"|<form[^>]*autocomplete="off"[^>]*action="\/handlers\/class-login"/', $html);
        $this->assertLabelsMatchFields($html);
    }
}
