<?php

namespace App\Services;

use Illuminate\Support\Str;
use Midtrans\Config;
use Midtrans\Snap;
use Midtrans\Transaction;
use Throwable;

class MidtransService
{
    /**
     * Configure Midtrans SDK from config/midtrans.php.
     */
    public function configure(): void
    {
        Config::$serverKey = trim((string) config('midtrans.server_key'));
        Config::$clientKey = trim((string) config('midtrans.client_key'));
        Config::$isProduction = (bool) config('midtrans.is_production');
        Config::$isSanitized = (bool) config('midtrans.is_sanitized');
        Config::$is3ds = (bool) config('midtrans.is_3ds');

        // Gunakan CA bundle Laragon pada Windows bila php.ini belum mengatur curl.cainfo
        if (! ini_get('curl.cainfo') && is_file('C:/laragon/etc/ssl/cacert.pem')) {
            Config::$curlOptions = [
                CURLOPT_CAINFO => 'C:/laragon/etc/ssl/cacert.pem',
                CURLOPT_HTTPHEADER => ['Accept: application/json'],
            ];
        }
    }

    /**
     * Generate a Midtrans Snap token for the given transaction payload.
     *
     * @param  array<string, mixed>  $params
     */
    public function getSnapToken(array $params): string
    {
        $this->configure();

        return Snap::getSnapToken($params);
    }

    /**
     * Retrieve authoritative transaction status from Midtrans API v2 when reachable.
     *
     * @return array<string, mixed>|null
     */
    public function fetchTransactionStatus(string $orderCode): ?array
    {
        $this->configure();

        try {
            $status = Transaction::status($orderCode);

            return is_object($status) || is_array($status)
                ? (array) json_decode((string) json_encode($status), true)
                : null;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Normalize Midtrans payment channel into a concise string (e.g. "qris", "bca", "bri", "mandiri").
     *
     * @param  array<string, mixed>  $payload
     */
    public function resolvePaymentMethod(array $payload): string
    {
        $vaNumbers = $payload['va_numbers'] ?? null;
        if (is_array($vaNumbers) && ! empty($vaNumbers[0]['bank'])) {
            return Str::lower(trim((string) $vaNumbers[0]['bank']));
        }

        if (! empty($payload['bca_va_number'])) {
            return 'bca';
        }

        if (! empty($payload['permata_va_number'])) {
            return 'permata';
        }

        $paymentType = Str::lower(trim((string) ($payload['payment_type'] ?? '')));

        if ($paymentType === 'echannel') {
            return 'mandiri';
        }

        if ($paymentType === 'cstore' && ! empty($payload['store'])) {
            return Str::lower(trim((string) $payload['store']));
        }

        if (Str::endsWith($paymentType, '_va')) {
            return Str::beforeLast($paymentType, '_va');
        }

        if ($paymentType === 'bank_transfer' && ! empty($payload['bank'])) {
            return Str::lower(trim((string) $payload['bank']));
        }

        return $paymentType !== '' ? Str::limit($paymentType, 50, '') : 'midtrans';
    }
}
