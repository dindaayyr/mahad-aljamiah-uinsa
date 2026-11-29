<?php

namespace App\Controllers;

use App\Libraries\MidtransPaymentService;

class MidtransCallbackController extends BaseController
{
    public function handle()
    {
        $rawBody = (string) $this->request->getBody();
        $result = (new MidtransPaymentService())->handleNotification($rawBody);

        $status = ! empty($result['ok'])
            ? 200
            : (! empty($result['retryable']) ? 503 : ($result['message'] === 'Signature callback tidak valid.' ? 401 : 422));

        return $this->response->setStatusCode($status)->setJSON([
            'status' => $status === 200 ? 'ok' : 'error',
            'message' => (string) ($result['message'] ?? 'Callback diproses.'),
        ]);
    }
}
