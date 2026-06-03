<?php

namespace App\Services;

use App\Models\Payment;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class LabPayService
{
    public function initiate(Payment $payment, string $phoneNumber): array
    {
        $apiKey = config('services.labpay.api_key');
        $apiUrl = config('services.labpay.api_url');

        if (empty($apiKey) || config('services.labpay.mock', true)) {
            Log::info('LabPay mock: initiation paiement', ['ref' => $payment->transaction_ref]);

            return [
                'success' => true,
                'reference' => 'MOCK-'.Str::upper(Str::random(10)),
                'message' => 'Paiement initié (mode simulation). Confirmez pour valider.',
            ];
        }

        $response = Http::withToken($apiKey)->post("{$apiUrl}/payments/initiate", [
            'amount' => $payment->amount,
            'phone' => $phoneNumber,
            'reference' => $payment->transaction_ref,
            'description' => 'Achat module: '.$payment->trainingModule->title,
        ]);

        if ($response->successful()) {
            return [
                'success' => true,
                'reference' => $response->json('data.reference'),
                'message' => $response->json('message', 'Paiement initié.'),
            ];
        }

        return [
            'success' => false,
            'message' => $response->json('message', 'Erreur lors de l\'initiation du paiement.'),
        ];
    }

    public function confirm(Payment $payment): array
    {
        if (config('services.labpay.mock', true)) {
            Log::info('LabPay mock: confirmation paiement', ['ref' => $payment->transaction_ref]);

            return ['success' => true, 'status' => 'success'];
        }

        $response = Http::withToken(config('services.labpay.api_key'))
            ->get(config('services.labpay.api_url').'/payments/'.$payment->labpay_reference);

        if ($response->successful() && $response->json('data.status') === 'completed') {
            return ['success' => true, 'status' => 'success'];
        }

        return ['success' => false, 'status' => 'failed'];
    }
}
