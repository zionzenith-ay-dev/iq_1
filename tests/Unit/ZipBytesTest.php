<?php
/**
 * IQSkool — The OneRoster download zips files with ZipArchive when PHP's zip extension is loaded, and with a built-in
 * stored-zip writer when it is not (some XAMPP builds, PL-073). The fallback's output must open as a valid zip.
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class ZipBytesTest extends TestCase
{
    protected function setUp(): void
    {
        require_once __DIR__ . '/../../includes/partner_functions.php';
    }

    public function testStoredZipOpensWithEveryFileIntact(): void
    {
        if (!class_exists('ZipArchive')) {
            self::markTestSkipped('Needs the zip extension to read the archive back.');
        }
        $files = [
            'manifest.csv' => "propertyName,value\nmanifest.version,1.0\n",
            'orgs.csv' => "sourcedId,name\n1,Demo Académie\n",
            'users.csv' => str_repeat("u,Ada,Obi\n", 500),
            'empty.csv' => '',
        ];
        $tmp = (string) tempnam(sys_get_temp_dir(), 'zt');
        file_put_contents($tmp, zip_bytes_stored($files));
        $zip = new \ZipArchive();
        self::assertTrue($zip->open($tmp, \ZipArchive::CHECKCONS));
        self::assertSame(count($files), $zip->numFiles);
        foreach ($files as $name => $content) {
            self::assertSame($content, $zip->getFromName($name), $name);
        }
        $zip->close();
        @unlink($tmp);
    }

    public function testZipBytesReturnsAZip(): void
    {
        self::assertStringStartsWith("PK\x03\x04", zip_bytes(['a.csv' => "x\n"]));
    }
}
