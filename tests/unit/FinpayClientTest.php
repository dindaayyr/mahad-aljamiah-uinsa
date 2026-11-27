<?php

use App\Libraries\FinpayClient;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class FinpayClientTest extends CIUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        putenv('FINPAY_ENVIRONMENT=development');
        putenv('FINPAY_API_BASE_URL=https://devo.finnet.co.id');
        putenv('FINPAY_MERCHANT_ID=test-merchant');
        putenv('FINPAY_MERCHANT_KEY=test-merchant-key');
        putenv('FINPAY_CALLBACK_URL=https://payments.example.com/finpay/callback');
        putenv('FINPAY_REDIRECT_URL=http://localhost:8080/mahasantri/status-pembayaran');
    }

    public function testAcceptsMatchingFinpayCallbackSignature(): void
    {
        $fields = [
            'order' => ['id' => 'MHAD261127120000ABCDEF', 'amount' => '5000000', 'currency' => 'IDR'],
            'customer' => ['id' => 'test@example.com'],
            'result' => ['payment' => ['amount' => 5000000, 'status' => 'PAID']],
        ];
        $fields['signature'] = hash_hmac('sha512', json_encode($fields), 'test-merchant-key');

        $client = new FinpayClient();
        $this->assertTrue($client->verifyNotification(
            (string) json_encode($fields),
            '/finpay/callback'
        ));
    }

    public function testRejectsChangedCallbackPayloadAndWrongCallbackPath(): void
    {
        $fields = [
            'order' => ['id' => 'MHAD261127120000ABCDEF', 'amount' => '5000000', 'currency' => 'IDR'],
            'customer' => ['id' => 'test@example.com'],
            'result' => ['payment' => ['amount' => 5000000, 'status' => 'PAID']],
        ];
        $fields['signature'] = hash_hmac('sha512', json_encode($fields), 'test-merchant-key');

        $changed = $fields;
        $changed['order']['amount'] = '8000000';
        $client = new FinpayClient();

        $this->assertFalse($client->verifyNotification(
            (string) json_encode($changed),
            '/finpay/callback'
        ));
        $this->assertFalse($client->verifyNotification(
            (string) json_encode($fields),
            '/not-the-callback'
        ));
    }
}
