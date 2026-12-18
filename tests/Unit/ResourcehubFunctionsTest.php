<?php
/**
 * IQSkool — Unit tests for includes/resourcehub_functions.php: book content for the reader. No database needed.
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class ResourcehubFunctionsTest extends TestCase
{
    public function test_every_book_is_complete(): void
    {
        $files = glob(IQS_ROOT . '/content/resource-hub/*/*/book.json') ?: [];
        $this->assertNotEmpty($files);
        foreach ($files as $f) {
            $d = json_decode((string) file_get_contents($f), true);
            $name = basename(dirname($f));
            $this->assertSame($name, $d['slug'] ?? null, "$name: slug matches the folder");
            $this->assertNotEmpty($d['title'] ?? '', $name);
            $this->assertNotEmpty($d['chapters'] ?? [], "$name has chapters");
            foreach ($d['chapters'] as $i => $c) {
                $this->assertNotEmpty($c['title'] ?? '', "$name chapter $i title");
                $this->assertNotEmpty($c['body'] ?? [], "$name chapter $i text");
                foreach ($c['try'] ?? [] as $q) {
                    $this->assertNotEmpty($q['q'] ?? '', "$name chapter $i question");
                    $this->assertNotEmpty($q['a'] ?? '', "$name chapter $i answer");
                }
            }
        }
    }

    public function test_book_lookup_is_safe(): void
    {
        $this->assertSame('Times Tables Adventure', rh_book(['slug' => 'sample-times-tables-adventure', 'category_code' => 'ebooks'])['title']);
        $this->assertNull(rh_book(['slug' => '../../config', 'category_code' => 'ebooks']));
        $this->assertNull(rh_book(['slug' => 'sample-times-tables-adventure', 'category_code' => '../x']));
        $this->assertNull(rh_book(['slug' => 'no-such-book', 'category_code' => 'ebooks']));
    }
}
