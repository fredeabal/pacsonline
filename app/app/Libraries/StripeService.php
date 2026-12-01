<?php

declare(strict_types=1);

namespace App\Libraries;

use Config\Services;

/**
 * Cliente ligero para Stripe API (Checkout Sessions, Webhooks firmados y Reembolsos).
 */
class StripeService
{
    private const API_BASE = 'https://api.stripe.com/v1';

    private string $secretKey;
    private string $publishableKey;
    private string $webhookSecret;
    private string $mode;

    public function __construct()
    {
        $settings             = service('settings');
        $this->mode           = (string) ($settings->get('SecondOpinion.stripeMode') ?? 'test');
        $this->publishableKey = trim((string) ($settings->get('SecondOpinion.stripePublishableKey') ?? ''));
        $this->secretKey      = trim((string) ($settings->get('SecondOpinion.stripeSecretKey') ?? ''));
        $this->webhookSecret  = trim((string) ($settings->get('SecondOpinion.stripeWebhookSecret') ?? ''));
    }

    public function isConfigured(): bool
    {
        return $this->secretKey !== '';
    }

    public function getPublishableKey(): string
    {
        return $this->publishableKey;
    }

    public function getWebhookSecret(): string
    {
        return $this->webhookSecret;
    }

    public function getMode(): string
    {
        return $this->mode;
    }

    /**
     * Crea una Stripe Checkout Session en modo pago único (EUR) con recibo automático.
     *
     * @param array<string, mixed> $soRequest
     * @param array<string, mixed> $tariff
     *
     * @return array{ok: bool, session_id?: string, url?: string, error?: string}
     */
    public function createCheckoutSession(array $soRequest, array $tariff, string $successUrl, string $cancelUrl): array
    {
        if (! $this->isConfigured()) {
            return ['ok' => false, 'error' => 'La pasarela Stripe no está configurada.'];
        }

        $currency = strtolower((string) ($soRequest['currency'] ?? $tariff['currency'] ?? 'EUR'));
        $amount   = (int) ($soRequest['amount_cents'] ?? $tariff['price_cents'] ?? 0);
        if ($amount <= 0) {
            return ['ok' => false, 'error' => 'Importe de tarifa inválido.'];
        }

        $productName = 'Informe Radiológico Online — ' . (string) ($tariff['label'] ?? $soRequest['declared_modality']);
        $description = sprintf(
            'Solicitud %s · Paciente: %s (1 estudio DICOM)',
            (string) $soRequest['tracking_code'],
            (string) $soRequest['patient_name']
        );

        $email = trim((string) ($soRequest['requester_email'] ?? ''));

        $params = [
            'mode'                                           => 'payment',
            'success_url'                                    => $successUrl,
            'cancel_url'                                     => $cancelUrl,
            'client_reference_id'                            => (string) $soRequest['tracking_code'],
            'customer_email'                                 => $email,
            'locale'                                         => 'es',
            'line_items[0][quantity]'                        => '1',
            'line_items[0][price_data][currency]'            => $currency,
            'line_items[0][price_data][unit_amount]'         => (string) $amount,
            'line_items[0][price_data][product_data][name]'  => $productName,
            'line_items[0][price_data][product_data][description]' => $description,
            'payment_intent_data[receipt_email]'             => $email,
            'payment_intent_data[description]'               => $description,
            'payment_intent_data[metadata][request_id]'      => (string) $soRequest['id'],
            'payment_intent_data[metadata][tracking_code]'   => (string) $soRequest['tracking_code'],
            'metadata[request_id]'                           => (string) $soRequest['id'],
            'metadata[tracking_code]'                        => (string) $soRequest['tracking_code'],
            'metadata[modality]'                             => (string) $soRequest['declared_modality'],
            'metadata[contrast]'                             => ! empty($soRequest['declared_contrast']) ? '1' : '0',
        ];

        $res = $this->request('POST', '/checkout/sessions', $params);
        if (! $res['ok']) {
            return ['ok' => false, 'error' => $res['error'] ?? 'Error al crear la sesión de pago en Stripe.'];
        }

        $data = $res['data'];
        if (empty($data['id']) || empty($data['url'])) {
            return ['ok' => false, 'error' => 'Respuesta incompleta de Stripe Checkout.'];
        }

        return [
            'ok'         => true,
            'session_id' => (string) $data['id'],
            'url'        => (string) $data['url'],
        ];
    }

    /**
     * Recupera una Checkout Session (incluyendo PaymentIntent y URL de recibo de Stripe).
     *
     * @return array{ok: bool, data?: array<string, mixed>, error?: string}
     */
    public function retrieveCheckoutSession(string $sessionId): array
    {
        if (! $this->isConfigured() || trim($sessionId) === '') {
            return ['ok' => false, 'error' => 'Sesión Stripe inválida o no configurada.'];
        }

        return $this->request(
            'GET',
            '/checkout/sessions/' . rawurlencode($sessionId) . '?expand[]=payment_intent.latest_charge'
        );
    }

    /**
     * Solicita un reembolso total o parcial en Stripe.
     *
     * @return array{ok: bool, data?: array<string, mixed>, error?: string}
     */
    public function createRefund(string $paymentIntentId, ?int $amountCents = null, string $reason = 'requested_by_customer'): array
    {
        if (! $this->isConfigured() || trim($paymentIntentId) === '') {
            return ['ok' => false, 'error' => 'PaymentIntent inválido o Stripe no configurado.'];
        }

        $params = [
            'payment_intent' => $paymentIntentId,
            'reason'         => $reason,
        ];
        if ($amountCents !== null && $amountCents > 0) {
            $params['amount'] = (string) $amountCents;
        }

        return $this->request('POST', '/refunds', $params);
    }

    /**
     * Comprueba conectividad y validez de la clave secreta consultando /v1/balance.
     *
     * @return array{ok: bool, message: string}
     */
    public function testConnection(): array
    {
        if (! $this->isConfigured()) {
            return ['ok' => false, 'message' => 'Introduce una Secret Key de Stripe antes de probar.'];
        }

        $res = $this->request('GET', '/balance');
        if (! $res['ok']) {
            return ['ok' => false, 'message' => $res['error'] ?? 'No se pudo conectar con Stripe.'];
        }

        $liveMode = ! empty($res['data']['livemode']);

        return [
            'ok'      => true,
            'message' => 'Conexión correcta con Stripe (' . ($liveMode ? 'Modo Producción / Live' : 'Modo Pruebas / Test') . ').',
        ];
    }

    /**
     * Valida la firma Stripe-Signature (HMAC-SHA256) con ventana de tolerancia de 5 minutos.
     */
    public function verifyWebhookSignature(string $rawPayload, string $sigHeader, int $toleranceSeconds = 300): bool
    {
        if ($this->webhookSecret === '' || $sigHeader === '') {
            return false;
        }

        $timestamp  = null;
        $signatures = [];

        foreach (explode(',', $sigHeader) as $part) {
            $kv = explode('=', trim($part), 2);
            if (count($kv) !== 2) {
                continue;
            }
            if ($kv[0] === 't') {
                $timestamp = (int) $kv[1];
            } elseif ($kv[0] === 'v1') {
                $signatures[] = $kv[1];
            }
        }

        if ($timestamp === null || $signatures === []) {
            return false;
        }

        if (abs(time() - $timestamp) > $toleranceSeconds) {
            return false;
        }

        $signedPayload = $timestamp . '.' . $rawPayload;
        $expected      = hash_hmac('sha256', $signedPayload, $this->webhookSecret);

        foreach ($signatures as $sig) {
            if (hash_equals($expected, $sig)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Extrae payment_intent_id y receipt_url de una Checkout Session expandida.
     *
     * @param array<string, mixed> $session
     * @return array{payment_intent_id: ?string, receipt_url: ?string, payment_status: string}
     */
    public static function extractPaymentDetails(array $session): array
    {
        $piId       = null;
        $receiptUrl = null;
        $pi         = $session['payment_intent'] ?? null;

        if (is_string($pi) && $pi !== '') {
            $piId = $pi;
        } elseif (is_array($pi)) {
            $piId       = isset($pi['id']) ? (string) $pi['id'] : null;
            $latestChg  = $pi['latest_charge'] ?? null;
            if (is_array($latestChg) && ! empty($latestChg['receipt_url'])) {
                $receiptUrl = (string) $latestChg['receipt_url'];
            }
        }

        return [
            'payment_intent_id' => $piId,
            'receipt_url'       => $receiptUrl,
            'payment_status'    => (string) ($session['payment_status'] ?? 'unpaid'),
        ];
    }

    /**
     * @param array<string, string> $formParams
     * @return array{ok: bool, status: int, data: array<string, mixed>, error: ?string}
     */
    private function request(string $method, string $path, array $formParams = []): array
    {
        try {
            $client  = Services::curlrequest(['timeout' => 20, 'http_errors' => false]);
            $options = [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->secretKey,
                    'Accept'        => 'application/json',
                ],
            ];

            if ($method === 'POST' && $formParams !== []) {
                $options['form_params'] = $formParams;
            }

            $response = $client->request($method, self::API_BASE . $path, $options);
            $status   = $response->getStatusCode();
            $body     = (string) $response->getBody();
            $decoded  = json_decode($body, true);
            $data     = is_array($decoded) ? $decoded : [];

            if ($status >= 200 && $status < 300) {
                return ['ok' => true, 'status' => $status, 'data' => $data, 'error' => null];
            }

            $errMsg = (string) ($data['error']['message'] ?? ('HTTP ' . $status . ' desde Stripe'));

            return ['ok' => false, 'status' => $status, 'data' => $data, 'error' => $errMsg];
        } catch (\Throwable $e) {
            return ['ok' => false, 'status' => 0, 'data' => [], 'error' => 'Error de conexión con Stripe: ' . $e->getMessage()];
        }
    }
}
