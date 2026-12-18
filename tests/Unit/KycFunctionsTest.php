<?php
/** IQSkool — Unit tests for includes/kyc_functions.php: ID number formats and matching a bank account name to a legal name. No database needed. */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class KycFunctionsTest extends TestCase
{
    public function test_id_numbers_are_checked_by_type(): void
    {
        $this->assertTrue(kyc_id_valid('nin', '12345678901'));
        $this->assertFalse(kyc_id_valid('nin', '1234567890'));
        $this->assertTrue(kyc_id_valid('bvn', '22212345678'));
        $this->assertFalse(kyc_id_valid('bvn', '2221234567A'));
        $this->assertTrue(kyc_id_valid('passport', 'A12345678'));
        $this->assertFalse(kyc_id_valid('passport', '123456789'));
        $this->assertTrue(kyc_id_valid('drivers', 'ABC12345XY67'));
        $this->assertTrue(kyc_id_valid('voters', '90F5B1B2E1234567890'));
        $this->assertFalse(kyc_id_valid('other', '12345678901'));
    }

    public function test_bank_names_match_in_any_order(): void
    {
        $this->assertTrue(kyc_name_match('Chioma Ada Okafor', 'OKAFOR CHIOMA ADA'));
        $this->assertTrue(kyc_name_match('Chioma Ada Okafor', 'OKAFOR CHIOMA'), 'a middle name may be missing');
        $this->assertTrue(kyc_name_match('Ibrahim Bello', 'BELLO, IBRAHIM'));
        $this->assertTrue(kyc_name_match('Adébáyọ̀ Ògúnlésì', 'OGUNLESI ADEBAYO'), 'accents are ignored');
        $this->assertFalse(kyc_name_match('Chioma Ada Okafor', 'OKAFOR ENTERPRISES'), 'one shared word is not enough');
        $this->assertFalse(kyc_name_match('Chioma Okafor', 'DEMO ACCOUNT 6789'));
        $this->assertFalse(kyc_name_match('', 'OKAFOR CHIOMA'));
    }

    public function test_the_document_rules(): void
    {
        $this->assertSame(['nin', 'bvn', 'passport', 'drivers', 'voters'], KYC_ID_TYPES);
        $this->assertSame(['jpg', 'png', 'pdf'], array_values(KYC_MIMES));
        $this->assertSame(5 * 1024 * 1024, config('payments.kyc.max_bytes'));
        $this->assertSame(18, config('payments.kyc.min_age'));
    }
}
