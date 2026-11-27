<?php

namespace App\Controllers;

use App\Libraries\FinpayPaymentService;

class FinpayCallbackController extends BaseController
{
    public function handle()
    {
        $rawBody = (string) $this->request->getBody();
        $result = (new FinpayPaymentService())->handleNotification(
            $rawBody,
            '/' . trim($this->request->getUri()->getPath(), '/')
        );

        $status = ! empty($result['ok'])
            ? 200
            : (! empty($result['retryable']) ? 503 : ($result['message'] === 'Signature callback tidak valid.' ? 401 : 422));
        $responseCode = $status === 200 ? '2000000' : ($status === 401 ? '4010000' : ($status === 503 ? '5030000' : '4220000'));
        return $this->response->setStatusCode($status)->setJSON([
            'responseCode' => $responseCode,
            'responseMessage' => (string) ($result['message'] ?? 'Callback diproses.'),
        ]);
    }
}