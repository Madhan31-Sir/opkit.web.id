<?php

declare(strict_types=1);

namespace OpKit\Controllers;

use OpKit\Helpers;
use OpKit\Services\OrderService;
use OpKit\Services\PaymentService;

class WebhookController
{
    /**
     * Simulasi Callback Pembayaran Otomatis (aktif hanya jika order dibuat dalam mode 'simulation')
     */
    public static function simulatePay(string $orderCode): void
    {
        if (!Helpers::verifyCsrf($_POST['_csrf'] ?? null)) {
            Helpers::flash('error', 'Token keamanan tidak valid.');
            Helpers::redirect('/order/' . rawurlencode($orderCode));
        }

        $order = OrderService::findByCode($orderCode);
        if (!$order) {
            Helpers::flash('error', 'Pesanan tidak ditemukan.');
            Helpers::redirect('/cek-pesanan');
        }

        if ($order['payment_provider'] !== 'simulation' || PaymentService::activeProvider() !== 'simulation') {
            Helpers::flash('error', 'Simulasi tidak diizinkan saat toko sedang menggunakan payment gateway aktif.');
            Helpers::redirect('/order/' . rawurlencode($orderCode));
        }

        if (!OrderService::canCurrentVisitorAccessOrder($order)) {
            Helpers::flash('error', 'Akses simulasi ditolak.');
            Helpers::redirect('/cek-pesanan');
        }

        try {
            OrderService::markAsPaid($orderCode, 'simulation_auto', $order['payment_reference']);
            Helpers::flash('success', 'Pembayaran otomatis berhasil diverifikasi! License Key & tautan unduh paket .zip sudah aktif.');
        } catch (\Throwable $e) {
            Helpers::flash('error', 'Gagal memverifikasi pembayaran: ' . $e->getMessage());
        }

        Helpers::redirect('/order/' . rawurlencode($orderCode));
    }

    /**
     * Webhook Resmi Midtrans (QRIS / GoPay)
     * URL Callback di Dashboard Midtrans: https://opkit.web.id/api/webhook/midtrans
     */
    public static function midtrans(): void
    {
        $raw = file_get_contents('php://input') ?: '';
        $payload = json_decode($raw, true);

        if (!is_array($payload)) {
            OrderService::logWebhook('midtrans', null, 400, $raw, 'Invalid JSON payload');
            Helpers::json(['message' => 'Invalid payload'], 400);
        }

        $orderCode = (string) ($payload['order_id'] ?? '');
        if (!PaymentService::verifyMidtransSignature($payload)) {
            OrderService::logWebhook('midtrans', $orderCode, 403, $raw, 'Invalid Midtrans signature');
            Helpers::json(['message' => 'Invalid signature'], 403);
        }

        $txStatus = (string) ($payload['transaction_status'] ?? '');
        $fraudStatus = (string) ($payload['fraud_status'] ?? 'accept');
        $txId = (string) ($payload['transaction_id'] ?? '');
        $grossAmount = (int) round((float) ($payload['gross_amount'] ?? 0));

        if (in_array($txStatus, ['settlement', 'capture'], true) && $fraudStatus === 'accept') {
            $order = OrderService::findByCode($orderCode);
            if (!$order) {
                OrderService::logWebhook('midtrans', $orderCode, 404, $raw, 'Order tidak ditemukan');
                Helpers::json(['message' => 'Order not found'], 404);
            }
            if ($order['payment_provider'] !== 'midtrans') {
                OrderService::logWebhook('midtrans', $orderCode, 400, $raw, 'Provider mismatch: ' . $order['payment_provider']);
                Helpers::json(['message' => 'Provider mismatch'], 400);
            }
            if ($grossAmount <= 0 || $grossAmount !== (int) $order['total_amount']) {
                OrderService::logWebhook('midtrans', $orderCode, 400, $raw, "Nominal tidak cocok: {$grossAmount} vs {$order['total_amount']}");
                Helpers::json(['message' => 'Amount mismatch'], 400);
            }
            OrderService::markAsPaid($orderCode, 'midtrans', $txId ?: null);
        } elseif ($txStatus === 'expire') {
            OrderService::markStatus($orderCode, 'EXPIRED');
            OrderService::logWebhook('midtrans', $orderCode, 200, $raw, 'Transaction expired');
        } elseif (in_array($txStatus, ['cancel', 'deny'], true)) {
            OrderService::markStatus($orderCode, 'CANCELLED');
            OrderService::logWebhook('midtrans', $orderCode, 200, $raw, 'Transaction cancelled/denied');
        } else {
            OrderService::logWebhook('midtrans', $orderCode, 200, $raw, 'Status received: ' . $txStatus);
        }

        Helpers::json(['ok' => true]);
    }

    /**
     * Webhook Resmi Tripay (QRIS / DANA / e-Wallet)
     * URL Callback di Dashboard Tripay: https://opkit.web.id/api/webhook/tripay
     */
    public static function tripay(): void
    {
        $raw = file_get_contents('php://input') ?: '';
        $signature = (string) ($_SERVER['HTTP_X_CALLBACK_SIGNATURE'] ?? '');
        $event = (string) ($_SERVER['HTTP_X_CALLBACK_EVENT'] ?? '');

        if ($event !== '' && $event !== 'payment_status') {
            Helpers::json(['success' => true, 'message' => 'Ignored event']);
        }

        if (!PaymentService::verifyTripaySignature($raw, $signature)) {
            OrderService::logWebhook('tripay', null, 403, $raw, 'Invalid Tripay signature');
            Helpers::json(['success' => false, 'message' => 'Invalid signature'], 403);
        }

        $payload = json_decode($raw, true);
        if (!is_array($payload)) {
            Helpers::json(['success' => false, 'message' => 'Invalid JSON'], 400);
        }

        $orderCode = (string) ($payload['merchant_ref'] ?? '');
        $status = strtoupper((string) ($payload['status'] ?? ''));
        $ref = (string) ($payload['reference'] ?? '');
        $paidAmount = (int) round((float) ($payload['total_amount'] ?? $payload['amount_received'] ?? 0));

        if ($status === 'PAID') {
            $order = OrderService::findByCode($orderCode);
            if (!$order) {
                OrderService::logWebhook('tripay', $orderCode, 404, $raw, 'Order tidak ditemukan');
                Helpers::json(['success' => false, 'message' => 'Order not found'], 404);
            }
            if ($order['payment_provider'] !== 'tripay') {
                OrderService::logWebhook('tripay', $orderCode, 400, $raw, 'Provider mismatch: ' . $order['payment_provider']);
                Helpers::json(['success' => false, 'message' => 'Provider mismatch'], 400);
            }
            if ($paidAmount <= 0 || $paidAmount < (int) $order['total_amount']) {
                OrderService::logWebhook('tripay', $orderCode, 400, $raw, "Nominal kurang: {$paidAmount} vs {$order['total_amount']}");
                Helpers::json(['success' => false, 'message' => 'Amount mismatch'], 400);
            }
            OrderService::markAsPaid($orderCode, 'tripay', $ref ?: null);
        } elseif ($status === 'EXPIRED') {
            OrderService::markStatus($orderCode, 'EXPIRED');
            OrderService::logWebhook('tripay', $orderCode, 200, $raw, 'Tripay EXPIRED');
        } elseif (in_array($status, ['FAILED', 'REFUND'], true)) {
            OrderService::markStatus($orderCode, 'CANCELLED');
            OrderService::logWebhook('tripay', $orderCode, 200, $raw, 'Tripay ' . $status);
        } else {
            OrderService::logWebhook('tripay', $orderCode, 200, $raw, 'Tripay status: ' . $status);
        }

        Helpers::json(['success' => true]);
    }

    /**
     * Webhook Resmi DOKU Checkout (QRIS / DANA / GoPay via QRIS / VA Bank)
     * URL Notification di Dashboard DOKU: https://opkit.web.id/api/webhook/doku
     */
    public static function doku(): void
    {
        $raw = file_get_contents('php://input') ?: '';
        $headerSignature = (string) ($_SERVER['HTTP_SIGNATURE'] ?? $_SERVER['HTTP_X_SIGNATURE'] ?? '');
        $headerClientId = (string) ($_SERVER['HTTP_CLIENT_ID'] ?? '');
        $headerRequestId = (string) ($_SERVER['HTTP_REQUEST_ID'] ?? '');
        $headerTimestamp = (string) ($_SERVER['HTTP_REQUEST_TIMESTAMP'] ?? '');
        $requestTarget = parse_url($_SERVER['REQUEST_URI'] ?? '/api/webhook/doku', PHP_URL_PATH) ?: '/api/webhook/doku';

        $payload = json_decode($raw, true);
        if (!is_array($payload)) {
            OrderService::logWebhook('doku', null, 400, $raw, 'Invalid JSON payload');
            Helpers::json(['message' => 'Invalid JSON'], 400);
        }

        $orderCode = (string) ($payload['order']['invoice_number'] ?? '');
        if (!PaymentService::verifyDokuSignature($raw, $headerSignature, $headerClientId, $headerRequestId, $headerTimestamp, $requestTarget)) {
            OrderService::logWebhook('doku', $orderCode ?: null, 403, $raw, 'Invalid DOKU signature');
            Helpers::json(['message' => 'Invalid signature'], 403);
        }

        $txStatus = strtoupper((string) ($payload['transaction']['status'] ?? $payload['order']['status'] ?? ''));
        $ref = (string) ($payload['transaction']['reference_number'] ?? $payload['transaction']['original_request_id'] ?? $headerRequestId);
        $paidAmount = (int) round((float) ($payload['order']['amount'] ?? 0));

        if ($txStatus === 'SUCCESS') {
            $order = OrderService::findByCode($orderCode);
            if (!$order) {
                OrderService::logWebhook('doku', $orderCode, 404, $raw, 'Order tidak ditemukan');
                Helpers::json(['message' => 'Order not found'], 404);
            }
            if ($order['payment_provider'] !== 'doku') {
                OrderService::logWebhook('doku', $orderCode, 400, $raw, 'Provider mismatch: ' . $order['payment_provider']);
                Helpers::json(['message' => 'Provider mismatch'], 400);
            }
            if ($paidAmount <= 0 || $paidAmount !== (int) $order['total_amount']) {
                OrderService::logWebhook('doku', $orderCode, 400, $raw, "Nominal tidak cocok: {$paidAmount} vs {$order['total_amount']}");
                Helpers::json(['message' => 'Amount mismatch'], 400);
            }
            OrderService::markAsPaid($orderCode, 'doku', $ref ?: null);
        } elseif ($txStatus === 'EXPIRED') {
            OrderService::markStatus($orderCode, 'EXPIRED');
            OrderService::logWebhook('doku', $orderCode, 200, $raw, 'DOKU EXPIRED');
        } elseif (in_array($txStatus, ['FAILED', 'CANCELLED', 'REFUNDED'], true)) {
            OrderService::markStatus($orderCode, 'CANCELLED');
            OrderService::logWebhook('doku', $orderCode, 200, $raw, 'DOKU ' . $txStatus);
        } else {
            OrderService::logWebhook('doku', $orderCode, 200, $raw, 'DOKU status: ' . $txStatus);
        }

        Helpers::json(['ok' => true]);
    }
}
