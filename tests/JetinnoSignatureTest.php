<?php

declare(strict_types=1);

use LBHurtado\XApiJetinno\JetinnoSignatureService;
use PHPUnit\Framework\TestCase;

final class JetinnoSignatureTest extends TestCase
{
    public function test_vendor_document_signature_example(): void
    {
        $data = ['deviceNo' => '44401', 'orderAmount' => '1000', 'orderNo' => '201701041632542085957405', 'notifyUrl' => 'http://127.0.0.1'];
        self::assertSame('A682A6DCDAE3843FDF2107C033574E21', (new JetinnoSignatureService)->sign('testname', '20210203163138', $data, 'DBRW17YE7FHKR72T'));
    }

    public function test_optional_fields_do_not_participate(): void
    {
        $service = new JetinnoSignatureService;
        $required = ['deviceNo', 'orderNo'];
        $base = ['deviceNo' => 'device', 'orderNo' => 'order'];
        self::assertSame($service->sign('user', '20210203163138', $base, 'key', $required), $service->sign('user', '20210203163138', [...$base, 'payType' => '1002'], 'key', $required));
    }
}
