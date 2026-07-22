<?php
/**
 * ShopKenya - Safaricom Daraja (M-Pesa) API Helper
 *
 * Minimal, dependency-free wrapper around the Lipa Na M-Pesa Online
 * (STK Push) endpoints using PHP's cURL extension.
 */

require_once __DIR__ . '/../config/mpesa_config.php';

class MpesaClient
{
    /** Fetch an OAuth access token from Safaricom */
    public function getAccessToken(): ?string
    {
        $credentials = base64_encode(MPESA_CONSUMER_KEY . ':' . MPESA_CONSUMER_SECRET);
        $url = MPESA_BASE_URL . '/oauth/v1/generate?grant_type=client_credentials';

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ["Authorization: Basic $credentials"]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        $response = curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error || !$response) {
            return null;
        }

        $data = json_decode($response, true);
        return $data['access_token'] ?? null;
    }

    /** Build the Lipa Na M-Pesa password required for STK push */
    private function generatePassword(string $timestamp): string
    {
        return base64_encode(MPESA_SHORTCODE . MPESA_PASSKEY . $timestamp);
    }

    /** Normalize a local Kenyan number (07xx/01xx) to the 2547xx/2541xx format Safaricom expects */
    public function normalizePhone(string $phone): string
    {
        $phone = preg_replace('/\D/', '', $phone);
        if (str_starts_with($phone, '0')) {
            $phone = '254' . substr($phone, 1);
        } elseif (str_starts_with($phone, '+254')) {
            $phone = substr($phone, 1);
        }
        return $phone;
    }

    /**
     * Trigger an STK push (Lipa Na M-Pesa Online) request.
     * Returns the decoded Safaricom response array, or an error array.
     */
    public function stkPush(string $phone, float $amount, string $accountRef, string $description): array
    {
        $token = $this->getAccessToken();
        if (!$token) {
            return ['error' => true, 'message' => 'Unable to authenticate with M-Pesa. Check API credentials.'];
        }

        $timestamp = date('YmdHis');
        $password = $this->generatePassword($timestamp);
        $normalizedPhone = $this->normalizePhone($phone);

        $payload = [
            'BusinessShortCode' => MPESA_SHORTCODE,
            'Password' => $password,
            'Timestamp' => $timestamp,
            'TransactionType' => 'CustomerPayBillOnline',
            'Amount' => (int)round($amount),
            'PartyA' => $normalizedPhone,
            'PartyB' => MPESA_SHORTCODE,
            'PhoneNumber' => $normalizedPhone,
            'CallBackURL' => MPESA_CALLBACK_URL,
            'AccountReference' => $accountRef,
            'TransactionDesc' => $description,
        ];

        $ch = curl_init(MPESA_BASE_URL . '/mpesa/stkpush/v1/processrequest');
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Authorization: Bearer $token",
            'Content-Type: application/json',
        ]);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        $response = curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error) {
            return ['error' => true, 'message' => "cURL error: $error"];
        }

        $decoded = json_decode($response, true);
        return $decoded ?? ['error' => true, 'message' => 'Invalid response from M-Pesa.'];
    }

    /** Query the status of an already-initiated STK push transaction */
    public function stkQuery(string $checkoutRequestId): array
    {
        $token = $this->getAccessToken();
        if (!$token) {
            return ['error' => true, 'message' => 'Unable to authenticate with M-Pesa.'];
        }

        $timestamp = date('YmdHis');
        $password = $this->generatePassword($timestamp);

        $payload = [
            'BusinessShortCode' => MPESA_SHORTCODE,
            'Password' => $password,
            'Timestamp' => $timestamp,
            'CheckoutRequestID' => $checkoutRequestId,
        ];

        $ch = curl_init(MPESA_BASE_URL . '/mpesa/stkpushquery/v1/query');
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Authorization: Bearer $token",
            'Content-Type: application/json',
        ]);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $response = curl_exec($ch);
        curl_close($ch);

        $decoded = json_decode($response, true);
        return $decoded ?? ['error' => true, 'message' => 'Invalid response from M-Pesa.'];
    }
}
