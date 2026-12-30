<?php

declare(strict_types=1);

namespace OpKit\Services;

use OpKit\Helpers;
use RuntimeException;

/**
 * Payment Service Terpadu untuk QRIS, GoPay, dan DANA.
 * Produksi Utama: Tripay Payment Gateway API (QRIS2/QRIS untuk QRIS & GoPay, serta channel DANA langsung)
 * Alternatif: Midtrans Core API (QRIS & GoPay) atau Mode Simulasi (khusus pengujian admin).
 */
class PaymentService
{
    public const METHODS = [
        'qris' => [
            'key' => 'qris',
            'label' => 'QRIS (Semua E-Wallet & Mobile Banking)',
            'short' => 'QRIS',
            'subtitle' => 'Scan dari GoPay, DANA, OVO, ShopeePay, BCA, BRI, Mandiri, BSI, dll. Verifikasi otomatis instan.',
            'badge' => 'Paling Cepat',
        ],
        'gopay' => [
            'key' => 'gopay',
            'label' => 'GoPay',
            'short' => 'GoPay',
            'subtitle' => 'Bayar praktis dari aplikasi Gojek / GoPay dengan scan QRIS otomatis tanpa biaya tambahan.',
            'badge' => 'Instan',
        ],
        'dana' => [
            'key' => 'dana',
            'label' => 'DANA',
            'short' => 'DANA',
            'subtitle' => 'Bayar langsung melalui dompet digital DANA dengan konfirmasi otomatis.',
            'badge' => 'Instan',
        ],
    ];

    public static function activeProvider(): string
    {
        $p = SettingsService::get('payment_provider', 'tripay');
        return in_array($p, ['doku', 'tripay', 'midtrans', 'simulation'], true) ? $p : 'tripay';
    }

    public static function isReady(): bool
    {
        $provider = self::activeProvider();
        if ($provider === 'doku') {
            return trim(SettingsService::get('doku_client_id')) !== ''
                && trim(SettingsService::get('doku_secret_key')) !== '';
        }
        if ($provider === 'tripay') {
            return trim(SettingsService::get('tripay_api_key')) !== ''
                && trim(SettingsService::get('tripay_private_key')) !== ''
                && trim(SettingsService::get('tripay_merchant_code')) !== '';
        }
        if ($provider === 'midtrans') {
            return trim(SettingsService::get('midtrans_server_key')) !== '';
        }
        return true;
    }

    public static function createTransaction(array $order, array $items): array
    {
        $provider = self::activeProvider();
        $method = $order['payment_method'];

        if ($provider === 'doku') {
            $clientId = trim(SettingsService::get('doku_client_id'));
            $secretKey = trim(SettingsService::get('doku_secret_key'));
            if ($clientId === '' || $secretKey === '') {
                throw new RuntimeException('Pembayaran otomatis DOKU belum dikonfigurasi oleh admin. Silakan isi Client ID dan Secret Key DOKU di /admin/settings, atau hubungi admin melalui WhatsApp.');
            }
            return self::createDokuTransaction($order, $items, $clientId, $secretKey);
        }

        if ($provider === 'tripay') {
            $apiKey = trim(SettingsService::get('tripay_api_key'));
            $privateKey = trim(SettingsService::get('tripay_private_key'));
            $merchantCode = trim(SettingsService::get('tripay_merchant_code'));
            if ($apiKey === '' || $privateKey === '' || $merchantCode === '') {
                throw new RuntimeException('Pembayaran otomatis Tripay belum dikonfigurasi oleh admin. Silakan isi API Key, Private Key, dan Merchant Code di /admin/settings, atau hubungi admin melalui WhatsApp.');
            }
            return self::createTripayTransaction($order, $items, $apiKey, $privateKey, $merchantCode);
        }

        if ($provider === 'midtrans') {
            $serverKey = trim(SettingsService::get('midtrans_server_key'));
            if ($serverKey === '') {
                throw new RuntimeException('Pembayaran otomatis Midtrans belum dikonfigurasi oleh admin. Silakan isi Server Key di /admin/settings, atau hubungi admin melalui WhatsApp.');
            }
            return self::createMidtransTransaction($order, $items, $serverKey);
        }

        return self::createSimulationTransaction($order, $method);
    }

    /**
     * Cek status transaksi langsung ke API Tripay (pelengkap webhook agar status tetap real-time)
     */
    public static function syncTripayStatus(array $order): ?string
    {
        if (($order['payment_provider'] ?? '') !== 'tripay' || ($order['status'] ?? '') !== 'PENDING') {
            return null;
        }
        $reference = trim((string) ($order['payment_reference'] ?? ''));
        $apiKey = trim(SettingsService::get('tripay_api_key'));
        if ($reference === '' || $apiKey === '') {
            return null;
        }

        $sandbox = SettingsService::get('payment_sandbox', '0') === '1';
        $base = $sandbox ? 'https://tripay.co.id/api-sandbox' : 'https://tripay.co.id/api';
        $url = $base . '/transaction/detail?reference=' . rawurlencode($reference);

        $res = self::httpGetJson($url, [
            'Accept: application/json',
            'Authorization: Bearer ' . $apiKey,
        ]);

        if (empty($res['body']['success']) || empty($res['body']['data']['status'])) {
            return null;
        }

        $remoteStatus = strtoupper((string) $res['body']['data']['status']);
        $paidAmount = (int) round((float) ($res['body']['data']['amount'] ?? 0));
        if ($remoteStatus === 'PAID') {
            if ($paidAmount <= 0 || $paidAmount < (int) $order['total_amount']) {
                OrderService::logWebhook('tripay_sync', $order['order_code'], 400, json_encode($res['body']), "Nominal tidak cocok: {$paidAmount} vs {$order['total_amount']}");
                return 'PENDING';
            }
            OrderService::markAsPaid($order['order_code'], 'tripay_sync', $reference);
            return 'PAID';
        }
        if ($remoteStatus === 'EXPIRED') {
            OrderService::markStatus($order['order_code'], 'EXPIRED');
            return 'EXPIRED';
        }
        if (in_array($remoteStatus, ['FAILED', 'REFUND'], true)) {
            OrderService::markStatus($order['order_code'], 'CANCELLED');
            return 'CANCELLED';
        }
        return 'PENDING';
    }

    /**
     * Cek status transaksi langsung ke Midtrans Core API (/v2/{order_id}/status)
     */
    public static function syncMidtransStatus(array $order): ?string
    {
        if (($order['payment_provider'] ?? '') !== 'midtrans' || ($order['status'] ?? '') !== 'PENDING') {
            return null;
        }
        $serverKey = trim(SettingsService::get('midtrans_server_key'));
        if ($serverKey === '') {
            return null;
        }

        $sandbox = SettingsService::get('payment_sandbox', '0') === '1';
        $base = $sandbox ? 'https://api.sandbox.midtrans.com' : 'https://api.midtrans.com';
        $url = $base . '/v2/' . rawurlencode($order['order_code']) . '/status';

        $res = self::httpGetJson($url, [
            'Accept: application/json',
            'Authorization: Basic ' . base64_encode($serverKey . ':'),
        ]);

        $txStatus = strtolower((string) ($res['body']['transaction_status'] ?? ''));
        $fraudStatus = strtolower((string) ($res['body']['fraud_status'] ?? 'accept'));
        $txId = (string) ($res['body']['transaction_id'] ?? '');
        $grossAmount = (int) round((float) ($res['body']['gross_amount'] ?? 0));

        if (in_array($txStatus, ['settlement', 'capture'], true) && ($fraudStatus === '' || $fraudStatus === 'accept')) {
            if ($grossAmount <= 0 || $grossAmount !== (int) $order['total_amount']) {
                OrderService::logWebhook('midtrans_sync', $order['order_code'], 400, json_encode($res['body']), "Nominal tidak cocok: {$grossAmount} vs {$order['total_amount']}");
                return 'PENDING';
            }
            OrderService::markAsPaid($order['order_code'], 'midtrans_sync', $txId ?: null);
            return 'PAID';
        }
        if ($txStatus === 'expire') {
            OrderService::markStatus($order['order_code'], 'EXPIRED');
            return 'EXPIRED';
        }
        if (in_array($txStatus, ['cancel', 'deny'], true)) {
            OrderService::markStatus($order['order_code'], 'CANCELLED');
            return 'CANCELLED';
        }
        return $txStatus !== '' ? 'PENDING' : null;
    }

    /**
     * Uji koneksi Server Key Midtrans (Sandbox / Produksi)
     */
    public static function testMidtransConnection(): array
    {
        $serverKey = trim(SettingsService::get('midtrans_server_key'));
        if ($serverKey === '') {
            return ['ok' => false, 'message' => 'Midtrans Server Key masih kosong. Simpan Server Key terlebih dahulu.'];
        }

        $sandbox = SettingsService::get('payment_sandbox', '0') === '1';
        $envLabel = $sandbox ? 'Sandbox' : 'Produksi';

        if ($sandbox && !str_starts_with($serverKey, 'SB-')) {
            return ['ok' => false, 'message' => 'Mode Sandbox aktif, tetapi Server Key Anda tidak diawali "SB-". Hilangkan centang Mode Sandbox jika ini key Produksi.'];
        }
        if (!$sandbox && str_starts_with($serverKey, 'SB-')) {
            return ['ok' => false, 'message' => 'Server Key Anda diawali "SB-" (Sandbox), tetapi Mode Sandbox sedang tidak dicentang. Centang Mode Sandbox untuk mengetes key ini.'];
        }

        $base = $sandbox ? 'https://api.sandbox.midtrans.com' : 'https://api.midtrans.com';
        $url = $base . '/v2/OPKIT-PING-TEST-000/status';

        $res = self::httpGetJson($url, [
            'Accept: application/json',
            'Authorization: Basic ' . base64_encode($serverKey . ':'),
        ]);

        $httpCode = (int) ($res['status_code'] ?? 0);
        $statusCode = (string) ($res['body']['status_code'] ?? '');
        $msg = (string) ($res['body']['status_message'] ?? $res['error'] ?? '');

        // Jika key valid, Midtrans mengembalikan status_code 404 ("Transaction doesn't exist")
        if ($statusCode === '404' || $httpCode === 404) {
            return ['ok' => true, 'message' => "Koneksi Midtrans ({$envLabel}) BERHASIL! Server Key valid dan terautentikasi."];
        }
        if ($statusCode === '401' || $httpCode === 401) {
            return ['ok' => false, 'message' => "Autentikasi Midtrans ({$envLabel}) DITOLAK (401): Periksa kembali Server Key & permission Core API = Write."];
        }

        return ['ok' => false, 'message' => "Gagal menghubungi Midtrans ({$envLabel}, HTTP {$httpCode}): {$msg}"];
    }

    /**
     * DOKU Checkout v1: Generate HMAC-SHA256 signature sesuai spesifikasi resmi DOKU
     */
    public static function buildDokuSignature(
        string $clientId,
        string $requestId,
        string $timestamp,
        string $requestTarget,
        string $secretKey,
        ?string $rawBody = null
    ): array {
        $lines = [
            'Client-Id:' . $clientId,
            'Request-Id:' . $requestId,
            'Request-Timestamp:' . $timestamp,
            'Request-Target:' . $requestTarget,
        ];
        $digest = null;
        if ($rawBody !== null) {
            $digest = base64_encode(hash('sha256', $rawBody, true));
            $lines[] = 'Digest:' . $digest;
        }
        $component = implode("\n", $lines);
        $sig = 'HMACSHA256=' . base64_encode(hash_hmac('sha256', $component, $secretKey, true));

        return [
            'digest' => $digest,
            'signature' => $sig,
        ];
    }

    /**
     * Verifikasi signature Webhook Notifikasi DOKU (POST /api/webhook/doku)
     */
    public static function verifyDokuSignature(
        string $rawBody,
        string $headerSignature,
        string $headerClientId,
        string $headerRequestId,
        string $headerTimestamp,
        string $requestTarget = '/api/webhook/doku'
    ): bool {
        $secretKey = trim(SettingsService::get('doku_secret_key'));
        $configuredClientId = trim(SettingsService::get('doku_client_id'));
        if ($secretKey === '' || $headerSignature === '' || $headerClientId === '' || $headerRequestId === '' || $headerTimestamp === '') {
            return false;
        }
        if ($configuredClientId !== '' && !hash_equals($configuredClientId, $headerClientId)) {
            return false;
        }

        $calc = self::buildDokuSignature($headerClientId, $headerRequestId, $headerTimestamp, $requestTarget, $secretKey, $rawBody);
        $expectedFull = $calc['signature'];
        $expectedRaw = substr($expectedFull, strlen('HMACSHA256='));

        return hash_equals($expectedFull, $headerSignature) || hash_equals($expectedRaw, $headerSignature);
    }

    /**
     * Cek status transaksi langsung ke DOKU Order Status API (GET /orders/v1/status/{invoice_number})
     */
    public static function syncDokuStatus(array $order): ?string
    {
        if (($order['payment_provider'] ?? '') !== 'doku' || ($order['status'] ?? '') !== 'PENDING') {
            return null;
        }
        $clientId = trim(SettingsService::get('doku_client_id'));
        $secretKey = trim(SettingsService::get('doku_secret_key'));
        if ($clientId === '' || $secretKey === '') {
            return null;
        }

        $sandbox = SettingsService::get('payment_sandbox', '0') === '1';
        $base = $sandbox ? 'https://api-sandbox.doku.com' : 'https://api.doku.com';
        $target = '/orders/v1/status/' . rawurlencode($order['order_code']);
        $requestId = self::generateUuidV4();
        $timestamp = gmdate('Y-m-d\TH:i:s\Z');
        $sig = self::buildDokuSignature($clientId, $requestId, $timestamp, $target, $secretKey, null);

        $res = self::httpGetJson($base . $target, [
            'Accept: application/json',
            'Client-Id: ' . $clientId,
            'Request-Id: ' . $requestId,
            'Request-Timestamp: ' . $timestamp,
            'Signature: ' . $sig['signature'],
        ]);

        $body = is_array($res['body'] ?? null) ? $res['body'] : [];
        $txStatus = strtoupper((string) ($body['transaction']['status'] ?? $body['order']['status'] ?? ''));
        $ref = (string) ($body['transaction']['reference_number'] ?? $body['transaction']['original_request_id'] ?? $order['payment_reference'] ?? '');
        $paidAmount = (int) round((float) ($body['order']['amount'] ?? 0));

        if ($txStatus === 'SUCCESS') {
            if ($paidAmount <= 0 || $paidAmount !== (int) $order['total_amount']) {
                OrderService::logWebhook('doku_sync', $order['order_code'], 400, json_encode($body), "Nominal tidak cocok: {$paidAmount} vs {$order['total_amount']}");
                return 'PENDING';
            }
            OrderService::markAsPaid($order['order_code'], 'doku_sync', $ref ?: null);
            return 'PAID';
        }
        if ($txStatus === 'EXPIRED') {
            OrderService::markStatus($order['order_code'], 'EXPIRED');
            return 'EXPIRED';
        }
        if (in_array($txStatus, ['FAILED', 'CANCELLED', 'REFUNDED'], true)) {
            OrderService::markStatus($order['order_code'], 'CANCELLED');
            return 'CANCELLED';
        }
        return $txStatus !== '' ? 'PENDING' : null;
    }

    /**
     * Uji koneksi Client ID & Secret Key DOKU (Sandbox / Produksi)
     */
    public static function testDokuConnection(): array
    {
        $clientId = trim(SettingsService::get('doku_client_id'));
        $secretKey = trim(SettingsService::get('doku_secret_key'));
        if ($clientId === '' || $secretKey === '') {
            return ['ok' => false, 'message' => 'Client ID atau Secret Key DOKU masih kosong. Simpan keduanya terlebih dahulu.'];
        }

        $sandbox = SettingsService::get('payment_sandbox', '0') === '1';
        $envLabel = $sandbox ? 'Sandbox' : 'Produksi';
        $base = $sandbox ? 'https://api-sandbox.doku.com' : 'https://api.doku.com';
        $target = '/orders/v1/status/OPKIT-PING-TEST-000';
        $requestId = self::generateUuidV4();
        $timestamp = gmdate('Y-m-d\TH:i:s\Z');
        $sig = self::buildDokuSignature($clientId, $requestId, $timestamp, $target, $secretKey, null);

        $res = self::httpGetJson($base . $target, [
            'Accept: application/json',
            'Client-Id: ' . $clientId,
            'Request-Id: ' . $requestId,
            'Request-Timestamp: ' . $timestamp,
            'Signature: ' . $sig['signature'],
        ]);

        $httpCode = (int) ($res['status_code'] ?? 0);
        $errMsg = (string) ($res['body']['error']['message'] ?? $res['body']['message'] ?? $res['error'] ?? '');

        // Jika Client-Id & Secret Key valid, DOKU membalas 404 (Order not found) atau 200
        if (in_array($httpCode, [200, 404], true)) {
            return ['ok' => true, 'message' => "Koneksi DOKU ({$envLabel}) BERHASIL! Client ID dan Secret Key valid serta terautentikasi."];
        }
        if (in_array($httpCode, [401, 403], true)) {
            return ['ok' => false, 'message' => "Autentikasi DOKU ({$envLabel}) DITOLAK (HTTP {$httpCode}): Periksa kembali Client ID, Secret Key, dan pastikan mode Sandbox/Produksi sesuai. ({$errMsg})"];
        }

        return ['ok' => false, 'message' => "Gagal menghubungi DOKU ({$envLabel}, HTTP {$httpCode}): {$errMsg}"];
    }

    /**
     * Buat sesi pembayaran DOKU Checkout v1 (POST /checkout/v1/payment)
     */
    private static function createDokuTransaction(array $order, array $items, string $clientId, string $secretKey): array
    {
        $sandbox = SettingsService::get('payment_sandbox', '0') === '1';
        $base = $sandbox ? 'https://api-sandbox.doku.com' : 'https://api.doku.com';
        $target = '/checkout/v1/payment';
        $method = $order['payment_method'];

        $sanitizeText = static function (string $text, int $maxLen): string {
            $clean = preg_replace('/[^A-Za-z0-9\s\.\-,]/', ' ', $text);
            $clean = preg_replace('/\s+/', ' ', trim((string) $clean));
            return mb_substr($clean ?: 'Produk Digital OpKit', 0, $maxLen);
        };

        $lineItems = [];
        foreach ($items as $item) {
            $lineItems[] = [
                'name' => $sanitizeText((string) $item['module_name'], 50),
                'price' => (int) $item['price'],
                'quantity' => 1,
            ];
        }

        $phone = preg_replace('/[^0-9]/', '', (string) ($order['customer_whatsapp'] ?? ''));
        if ($phone === '' || strlen($phone) < 8) {
            $phone = '6281200000000';
        } elseif (str_starts_with($phone, '0')) {
            $phone = '62' . substr($phone, 1);
        }
        $phone = substr($phone, 0, 15);

        $dueMinutes = max(15, min(1440, (int) SettingsService::get('payment_expiry_hours', '24') * 60));
        $returnUrl = Helpers::baseUrl('/order/' . $order['order_code']);

        $basePayload = [
            'order' => [
                'amount' => (int) $order['total_amount'],
                'invoice_number' => $order['order_code'],
                'currency' => 'IDR',
                'callback_url' => $returnUrl,
                'line_items' => $lineItems,
            ],
            'payment' => [
                'payment_due_date' => $dueMinutes,
            ],
            'customer' => [
                'id' => 'CUST-' . substr(hash('sha256', strtolower((string) $order['customer_email'])), 0, 12),
                'name' => $sanitizeText((string) $order['customer_name'], 50),
                'email' => (string) $order['customer_email'],
                'phone' => $phone,
            ],
        ];

        $minimalPayload = [
            'order' => [
                'amount' => (int) $order['total_amount'],
                'invoice_number' => $order['order_code'],
                'callback_url' => $returnUrl,
            ],
            'payment' => [
                'payment_due_date' => $dueMinutes,
            ],
            'customer' => [
                'name' => $sanitizeText((string) $order['customer_name'], 50),
                'email' => (string) $order['customer_email'],
            ],
        ];

        $methodTypes = match ($method) {
            'dana' => ['EMONEY_DANA', 'QRIS'],
            'gopay' => ['QRIS'],
            default => ['QRIS'],
        };

        // Percobaan 1: filter channel sesuai pilihan pembeli
        // Percobaan 2: semua channel aktif DOKU Checkout
        // Percobaan 3: payload minimal resmi docs.doku.com
        $attempts = [
            ['label' => 'filtered', 'payload' => $basePayload, 'types' => $methodTypes],
            ['label' => 'all_active', 'payload' => $basePayload, 'types' => null],
            ['label' => 'minimal', 'payload' => $minimalPayload, 'types' => null],
        ];

        $data = [];
        $paymentUrl = '';
        $tokenId = '';
        $lastErr = 'Gagal membuat sesi pembayaran DOKU Checkout.';

        foreach ($attempts as $att) {
            $payload = $att['payload'];
            if ($att['types'] !== null) {
                $payload['payment']['payment_method_types'] = $att['types'];
            }

            $rawBody = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            $requestId = self::generateUuidV4();
            $timestamp = gmdate('Y-m-d\TH:i:s\Z');
            $sig = self::buildDokuSignature($clientId, $requestId, $timestamp, $target, $secretKey, $rawBody);

            $res = self::httpPostRaw($base . $target, $rawBody, [
                'Accept: application/json',
                'Content-Type: application/json',
                'Client-Id: ' . $clientId,
                'Request-Id: ' . $requestId,
                'Request-Timestamp: ' . $timestamp,
                'Signature: ' . $sig['signature'],
            ]);

            $httpCode = (int) ($res['status_code'] ?? 0);
            $respBody = is_array($res['body'] ?? null) ? $res['body'] : [];
            $urlFound = (string) ($respBody['response']['payment']['url'] ?? $respBody['payment']['url'] ?? '');
            $tokFound = (string) ($respBody['response']['payment']['token_id'] ?? $respBody['payment']['token'] ?? $respBody['payment']['token_id'] ?? '');

            if (in_array($httpCode, [200, 201], true) && $urlFound !== '') {
                $data = $respBody;
                $paymentUrl = $urlFound;
                $tokenId = $tokFound;
                break;
            }

            $rawMsg = $respBody['error']['message'] ?? $respBody['message'] ?? $res['error'] ?? null;
            if (is_array($rawMsg)) {
                $errDetail = implode('; ', array_map(fn($v) => is_scalar($v) ? (string) $v : json_encode($v, JSON_UNESCAPED_UNICODE), $rawMsg));
            } elseif (is_scalar($rawMsg) && (string) $rawMsg !== '') {
                $errDetail = (string) $rawMsg;
            } elseif (!empty($respBody)) {
                $errDetail = json_encode($respBody, JSON_UNESCAPED_UNICODE);
            } else {
                $errDetail = 'HTTP ' . $httpCode;
            }

            $lastErr = 'DOKU (HTTP ' . $httpCode . '): ' . $errDetail;
            OrderService::logWebhook(
                'doku_charge',
                $order['order_code'],
                $httpCode ?: 500,
                json_encode($respBody, JSON_UNESCAPED_UNICODE),
                'Attempt ' . $att['label'] . ' gagal: ' . $lastErr
            );

            // Jika error autentikasi (401/403), jangan retry
            if (in_array($httpCode, [401, 403], true)) {
                break;
            }
        }

        if ($paymentUrl === '') {
            throw new RuntimeException($lastErr);
        }

        return [
            'provider' => 'doku',
            'reference' => $tokenId !== '' ? $tokenId : $order['order_code'],
            'payload' => [
                'mode' => $sandbox ? 'sandbox' : 'production',
                'method' => $method,
                'reference' => $tokenId !== '' ? $tokenId : $order['order_code'],
                'qr_string' => '',
                'qr_url' => null,
                'deeplink_url' => null,
                'checkout_url' => $paymentUrl,
                'merchant_name' => SettingsService::get('brand_name', 'Operator Kit'),
                'instructions' => [
                    'Klik tombol "Buka Halaman Bayar" di samping untuk membuka halaman pembayaran resmi DOKU Checkout.',
                    'Pilih QRIS, DANA, GoPay (via QRIS), atau metode lain yang tersedia dan selesaikan nominal sebesar ' . Helpers::rupiah((int) $order['total_amount']) . '.',
                    'Setelah pembayaran berhasil, Anda akan diarahkan kembali ke halaman ini dan pesanan otomatis menjadi LUNAS beserta License Key & tombol unduh .zip.',
                ],
                'raw' => $data,
            ],
        ];
    }

    private static function generateUuidV4(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }

    /**
     * Uji koneksi API Tripay & tampilkan daftar channel pembayaran aktif di merchant Tripay Anda
     */
    public static function testTripayConnection(): array
    {
        $apiKey = trim(SettingsService::get('tripay_api_key'));
        if ($apiKey === '') {
            return ['ok' => false, 'message' => 'Tripay API Key masih kosong. Simpan API Key terlebih dahulu.'];
        }
        $sandbox = SettingsService::get('payment_sandbox', '0') === '1';
        $url = ($sandbox ? 'https://tripay.co.id/api-sandbox' : 'https://tripay.co.id/api') . '/merchant/payment-channel';

        $res = self::httpGetJson($url, [
            'Accept: application/json',
            'Authorization: Bearer ' . $apiKey,
        ]);

        if (empty($res['body']['success'])) {
            $errMsg = $res['body']['message'] ?? $res['error'] ?? ('HTTP ' . ($res['status_code'] ?? 0));
            return ['ok' => false, 'message' => 'Gagal terhubung ke Tripay (' . ($sandbox ? 'Sandbox' : 'Produksi') . '): ' . $errMsg];
        }

        $channels = [];
        foreach (($res['body']['data'] ?? []) as $ch) {
            if (!empty($ch['active'])) {
                $channels[] = (string) ($ch['code'] ?? '');
            }
        }
        $envLabel = $sandbox ? 'Sandbox' : 'Produksi';
        return [
            'ok' => true,
            'message' => "Koneksi Tripay ({$envLabel}) BERHASIL! Channel aktif: " . (empty($channels) ? '(belum ada channel aktif)' : implode(', ', $channels)),
            'channels' => $channels,
        ];
    }

    private static function createTripayTransaction(array $order, array $items, string $apiKey, string $privateKey, string $merchantCode): array
    {
        $sandbox = SettingsService::get('payment_sandbox', '0') === '1';
        $endpoint = $sandbox
            ? 'https://tripay.co.id/api-sandbox/transaction/create'
            : 'https://tripay.co.id/api/transaction/create';

        $qrisChannel = strtoupper(trim(SettingsService::get('tripay_qris_channel', 'QRIS2'))) ?: 'QRIS2';
        $channel = match ($order['payment_method']) {
            'dana' => 'DANA',
            'gopay' => $qrisChannel,
            default => $qrisChannel,
        };

        $orderItems = [];
        foreach ($items as $item) {
            $orderItems[] = [
                'sku' => (string) $item['module_key'],
                'name' => (string) $item['module_name'],
                'price' => (int) $item['price'],
                'quantity' => 1,
            ];
        }

        $signature = hash_hmac('sha256', $merchantCode . $order['order_code'] . (int) $order['total_amount'], $privateKey);
        $expiry = time() + ((int) SettingsService::get('payment_expiry_hours', '24') * 3600);

        $phone = preg_replace('/[^0-9]/', '', (string) ($order['customer_whatsapp'] ?? ''));
        if ($phone === '' || strlen($phone) < 8) {
            $phone = '081200000000';
        }

        $body = [
            'method' => $channel,
            'merchant_ref' => $order['order_code'],
            'amount' => (int) $order['total_amount'],
            'customer_name' => $order['customer_name'],
            'customer_email' => $order['customer_email'],
            'customer_phone' => $phone,
            'order_items' => $orderItems,
            'callback_url' => Helpers::baseUrl('/api/webhook/tripay'),
            'return_url' => Helpers::baseUrl('/order/' . $order['order_code']),
            'expired_time' => $expiry,
            'signature' => $signature,
        ];

        $res = self::httpPostJson($endpoint, $body, [
            'Accept: application/json',
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey,
        ]);

        if (empty($res['body']['success'])) {
            $msg = (string) ($res['body']['message'] ?? $res['error'] ?? 'Gagal membuat transaksi Tripay.');
            throw new RuntimeException('Tripay (' . $channel . '): ' . $msg);
        }

        $data = $res['body']['data'] ?? [];
        $instructions = [];
        foreach (($data['instructions'] ?? []) as $group) {
            foreach (($group['steps'] ?? []) as $step) {
                $instructions[] = strip_tags((string) $step);
            }
        }
        if (empty($instructions)) {
            $instructions = $order['payment_method'] === 'dana'
                ? [
                    'Klik tombol "Bayar via DANA" di bawah untuk membuka halaman pembayaran DANA.',
                    'Login akun DANA Anda dan konfirmasi nominal sebesar ' . Helpers::rupiah((int) $order['total_amount']) . '.',
                    'Setelah selesai, kembali ke halaman ini — pesanan otomatis menjadi LUNAS.',
                ]
                : [
                    'Buka aplikasi GoPay, DANA, OVO, ShopeePay, atau Mobile Banking Anda.',
                    'Scan kode QRIS di layar dan pastikan nominal sebesar ' . Helpers::rupiah((int) $order['total_amount']) . '.',
                    'Selesaikan pembayaran — License Key & unduhan .zip langsung aktif otomatis.',
                ];
        }

        return [
            'provider' => 'tripay',
            'reference' => (string) ($data['reference'] ?? $order['order_code']),
            'payload' => [
                'mode' => $sandbox ? 'sandbox' : 'production',
                'channel' => $channel,
                'method' => $order['payment_method'],
                'reference' => (string) ($data['reference'] ?? ''),
                'qr_string' => (string) ($data['qr_string'] ?? ''),
                'qr_url' => (string) ($data['qr_url'] ?? ''),
                'checkout_url' => (string) ($data['checkout_url'] ?? ''),
                'deeplink_url' => (string) ($data['pay_url'] ?? ''),
                'merchant_name' => SettingsService::get('brand_name', 'Operator Kit'),
                'instructions' => $instructions,
                'raw' => $data,
            ],
        ];
    }

    private static function createMidtransTransaction(array $order, array $items, string $serverKey): array
    {
        $sandbox = SettingsService::get('payment_sandbox', '0') === '1';
        $endpoint = $sandbox
            ? 'https://api.sandbox.midtrans.com/v2/charge'
            : 'https://api.midtrans.com/v2/charge';

        $method = $order['payment_method'];
        $itemDetails = [];
        foreach ($items as $item) {
            $itemDetails[] = [
                'id' => (string) $item['module_key'],
                'price' => (int) $item['price'],
                'quantity' => 1,
                'name' => mb_substr((string) $item['module_name'], 0, 50),
            ];
        }

        $phone = preg_replace('/[^0-9+]/', '', (string) ($order['customer_whatsapp'] ?? ''));
        if ($phone === '' || strlen(preg_replace('/[^0-9]/', '', $phone)) < 8) {
            $phone = '081200000000';
        }

        $baseBody = [
            'transaction_details' => [
                'order_id' => $order['order_code'],
                'gross_amount' => (int) $order['total_amount'],
            ],
            'item_details' => $itemDetails,
            'customer_details' => [
                'first_name' => mb_substr((string) $order['customer_name'], 0, 50),
                'email' => $order['customer_email'],
                'phone' => $phone,
            ],
        ];

        $headers = [
            'Accept: application/json',
            'Content-Type: application/json',
            'Authorization: Basic ' . base64_encode($serverKey . ':'),
        ];

        // Daftar urutan percobaan agar kompatibel dengan berbagai konfigurasi acquirer QRIS Midtrans (Sandbox & Produksi)
        $attempts = [];
        if ($method === 'gopay') {
            $attempts[] = [
                'label' => 'gopay',
                'body' => array_merge($baseBody, [
                    'payment_type' => 'gopay',
                    'gopay' => [
                        'enable_callback' => true,
                        'callback_url' => Helpers::baseUrl('/order/' . $order['order_code']),
                    ],
                ]),
            ];
        } else {
            // Untuk QRIS (dan DANA via QRIS): coba QRIS gopay -> QRIS airpay shopee -> GoPay QR
            $attempts[] = [
                'label' => 'qris_gopay',
                'body' => array_merge($baseBody, [
                    'payment_type' => 'qris',
                    'qris' => ['acquirer' => 'gopay'],
                ]),
            ];
            $attempts[] = [
                'label' => 'qris_shopee',
                'body' => array_merge($baseBody, [
                    'payment_type' => 'qris',
                    'qris' => ['acquirer' => 'airpay shopee'],
                ]),
            ];
            $attempts[] = [
                'label' => 'gopay_fallback',
                'body' => array_merge($baseBody, [
                    'payment_type' => 'gopay',
                    'gopay' => [
                        'enable_callback' => true,
                        'callback_url' => Helpers::baseUrl('/order/' . $order['order_code']),
                    ],
                ]),
            ];
        }

        $data = [];
        $lastErr = 'Gagal membuat transaksi Midtrans.';
        $succeeded = false;

        foreach ($attempts as $idx => $attempt) {
            $reqBody = $attempt['body'];
            $res = self::httpPostJson($endpoint, $reqBody, $headers);
            $respBody = is_array($res['body'] ?? null) ? $res['body'] : [];
            $httpCode = (int) ($res['status_code'] ?? 0);
            $midCode = (string) ($respBody['status_code'] ?? '');
            $midMsg = (string) ($respBody['status_message'] ?? $res['error'] ?? '');

            // Midtrans Core API mengembalikan HTTP 200/201, namun sukses hanya bila status_code JSON = "200" atau "201"
            if (in_array($httpCode, [200, 201], true) && in_array($midCode, ['200', '201'], true)) {
                $data = $respBody;
                $succeeded = true;
                break;
            }

            $lastErr = 'Midtrans (' . ($midCode ?: ('HTTP ' . $httpCode)) . '): ' . ($midMsg ?: 'Permintaan ditolak.');
            OrderService::logWebhook(
                'midtrans_charge',
                $order['order_code'],
                $httpCode ?: 500,
                json_encode($respBody, JSON_UNESCAPED_UNICODE),
                'Attempt ' . $attempt['label'] . ' gagal: ' . $lastErr
            );

            // Lanjut fallback jika error channel/acquirer belum aktif atau POP ID belum tersedia (400/402/404/500/503)
            if (!in_array($midCode, ['400', '402', '404', '500', '503'], true)) {
                break;
            }
        }

        // Fallback terakhir: coba Midtrans Snap Hosted Checkout jika izin Snap Checkout = Write aktif
        if (!$succeeded) {
            $snapUrl = $sandbox
                ? 'https://app.sandbox.midtrans.com/snap/v1/transactions'
                : 'https://app.midtrans.com/snap/v1/transactions';
            $snapBody = $baseBody;
            $snapBody['callbacks'] = ['finish' => Helpers::baseUrl('/order/' . $order['order_code'])];
            $snapRes = self::httpPostJson($snapUrl, $snapBody, $headers);
            if (in_array((int) ($snapRes['status_code'] ?? 0), [200, 201], true) && !empty($snapRes['body']['redirect_url'])) {
                return [
                    'provider' => 'midtrans',
                    'reference' => (string) ($snapRes['body']['token'] ?? $order['order_code']),
                    'payload' => [
                        'mode' => $sandbox ? 'sandbox' : 'production',
                        'method' => $method,
                        'payment_type' => 'snap',
                        'reference' => (string) ($snapRes['body']['token'] ?? ''),
                        'qr_string' => '',
                        'qr_url' => null,
                        'deeplink_url' => null,
                        'checkout_url' => (string) $snapRes['body']['redirect_url'],
                        'merchant_name' => SettingsService::get('brand_name', 'Operator Kit'),
                        'instructions' => [
                            'Klik tombol "Buka Halaman Bayar" untuk memilih QRIS, GoPay, DANA, atau Transfer Bank di halaman resmi Midtrans.',
                            'Selesaikan pembayaran sebesar ' . Helpers::rupiah((int) $order['total_amount']) . '.',
                            'Setelah berhasil, kembali ke halaman ini — pesanan otomatis menjadi LUNAS.',
                        ],
                        'raw' => $snapRes['body'],
                    ],
                ];
            }
            throw new RuntimeException($lastErr);
        }

        $qrUrl = null;
        $qrUrlV2 = null;
        $deeplinkUrl = null;
        foreach (($data['actions'] ?? []) as $act) {
            $actName = (string) ($act['name'] ?? '');
            $actUrl = (string) ($act['url'] ?? '');
            if ($actName === 'generate-qr-code' && $actUrl !== '') {
                $qrUrl = $actUrl;
            } elseif ($actName === 'generate-qr-code-v2' && $actUrl !== '') {
                $qrUrlV2 = $actUrl;
            } elseif ($actName === 'deeplink-redirect' && $actUrl !== '') {
                $deeplinkUrl = $actUrl;
            }
        }
        $finalQrUrl = $qrUrl ?: $qrUrlV2;

        return [
            'provider' => 'midtrans',
            'reference' => (string) ($data['transaction_id'] ?? $order['order_code']),
            'payload' => [
                'mode' => $sandbox ? 'sandbox' : 'production',
                'method' => $method,
                'payment_type' => (string) ($data['payment_type'] ?? $method),
                'acquirer' => (string) ($data['acquirer'] ?? ''),
                'reference' => (string) ($data['transaction_id'] ?? ''),
                'qr_string' => (string) ($data['qr_string'] ?? ''),
                'qr_url' => $finalQrUrl,
                'deeplink_url' => $deeplinkUrl,
                'checkout_url' => null,
                'merchant_name' => SettingsService::get('brand_name', 'Operator Kit'),
                'instructions' => [
                    'Buka aplikasi GoPay, DANA, OVO, ShopeePay, atau Mobile Banking Anda.',
                    'Scan kode QR di layar dan pastikan nominal sebesar ' . Helpers::rupiah((int) $order['total_amount']) . '.',
                    'Setelah berhasil dibayar, halaman ini otomatis berubah menjadi LUNAS dan file .zip langsung bisa diunduh.',
                ],
                'raw' => $data,
            ],
        ];
    }

    private static function createSimulationTransaction(array $order, string $method): array
    {
        $ref = 'SIM-' . strtoupper($method) . '-' . substr(hash('sha256', $order['order_code'] . microtime(true)), 0, 10);
        $qrString = sprintf(
            '00020101021226620014ID.OPKIT.WEB.ID0115%s0210%s520482995303360540%d5802ID5912OPERATOR KIT6007JAKARTA6304ABCD',
            str_pad((string) $order['id'], 10, '0', STR_PAD_LEFT),
            $order['order_code'],
            $order['total_amount']
        );

        return [
            'provider' => 'simulation',
            'reference' => $ref,
            'payload' => [
                'mode' => 'simulation',
                'method' => $method,
                'reference' => $ref,
                'qr_string' => $qrString,
                'qr_url' => null,
                'checkout_url' => null,
                'deeplink_url' => null,
                'merchant_name' => SettingsService::get('brand_name', 'Operator Kit') . ' (opkit.web.id)',
                'nmid' => 'ID1026000088123',
                'instructions' => [
                    'Mode Simulasi Pengujian Aktif (ubah ke Tripay/Midtrans di /admin/settings untuk transaksi asli).',
                ],
            ],
        ];
    }

    public static function verifyMidtransSignature(array $payload): bool
    {
        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signature = (string) ($payload['signature_key'] ?? '');
        if ($signature === '') {
            return false;
        }

        // Dukung baik Signature Secret Key (Midtrans Multi-Server Key terbaru) maupun Server Key klasik
        $candidateKeys = array_values(array_unique(array_filter([
            trim(SettingsService::get('midtrans_signature_key')),
            trim(SettingsService::get('midtrans_server_key')),
        ])));

        foreach ($candidateKeys as $key) {
            $expected = hash('sha512', $orderId . $statusCode . $grossAmount . $key);
            if (hash_equals($expected, $signature)) {
                return true;
            }
        }
        return false;
    }

    public static function verifyTripaySignature(string $rawBody, string $headerSignature): bool
    {
        $privateKey = trim(SettingsService::get('tripay_private_key'));
        if ($privateKey === '') {
            return false;
        }
        $expected = hash_hmac('sha256', $rawBody, $privateKey);
        return hash_equals($expected, $headerSignature);
    }

    private static function httpPostJson(string $url, array $data, array $headers): array
    {
        return self::httpPostRaw($url, json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{}', $headers);
    }

    private static function httpPostRaw(string $url, string $rawBody, array $headers): array
    {
        if (!function_exists('curl_init')) {
            return ['status_code' => 0, 'body' => [], 'error' => 'Ekstensi PHP cURL tidak tersedia.'];
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $rawBody,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => 20,
        ]);
        $raw = curl_exec($ch);
        $err = curl_error($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return [
            'status_code' => $code,
            'body' => is_string($raw) ? (json_decode($raw, true) ?: []) : [],
            'error' => $err ?: null,
        ];
    }

    private static function httpGetJson(string $url, array $headers): array
    {
        if (!function_exists('curl_init')) {
            return ['status_code' => 0, 'body' => [], 'error' => 'Ekstensi PHP cURL tidak tersedia.'];
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => 15,
        ]);
        $raw = curl_exec($ch);
        $err = curl_error($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return [
            'status_code' => $code,
            'body' => is_string($raw) ? (json_decode($raw, true) ?: []) : [],
            'error' => $err ?: null,
        ];
    }
}
