<?php

namespace App\Services\Payment;

use App\Models\Order;
use App\Models\Transaction;
use DomainException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * R3 — Klien Midtrans Snap (sandbox). Memakai Http bawaan Laravel, tanpa dependency tambahan.
 */
class MidtransGateway
{
    public static function enabled(): bool
    {
        return config('services.payment.driver') === 'midtrans';
    }

    /** Buat transaksi Snap. Mengembalikan array berisi "token" dan "redirect_url". */
    public function createSnap(Transaction $transaksi, Order $order, string $namaItem, int $durasiMenit): array
    {
        $kunci = (string) config('services.midtrans.server_key');

        if ($kunci === '') {
            throw new DomainException('Kunci server Midtrans belum diatur di .env.');
        }

        $jumlah = (int) round((float) $transaksi->amount);
        $pelanggan = $order->customer;

        return Http::withBasicAuth($kunci, '')
            ->acceptJson()
            ->timeout(15)
            ->post($this->snapUrl(), [
                'transaction_details' => [
                    'order_id' => $transaksi->transaction_number,
                    'gross_amount' => $jumlah,
                ],
                'item_details' => [[
                    'id' => $transaksi->type.'-'.$order->id,
                    'price' => $jumlah,
                    'quantity' => 1,
                    'name' => Str::limit($namaItem, 50, ''),
                ]],
                'customer_details' => [
                    'first_name' => Str::limit((string) $pelanggan?->name, 50, ''),
                    'email' => $pelanggan?->email,
                ],
                'expiry' => ['unit' => 'minutes', 'duration' => max(1, $durasiMenit)],
                'callbacks' => ['finish' => route('orders.show', $order)],
            ])
            ->throw()
            ->json();
    }

    /** signature_key = sha512(order_id + status_code + gross_amount + server_key). */
    public function validSignature(array $payload): bool
    {
        $kunci = (string) (config('services.midtrans.signature_key') ?: config('services.midtrans.server_key'));

        foreach (['order_id', 'status_code', 'gross_amount', 'signature_key'] as $field) {
            if (! isset($payload[$field]) || ! is_scalar($payload[$field])) {
                return false;
            }
        }

        if ($kunci === '') {
            return false;
        }

        $harapan = hash('sha512', $payload['order_id'].$payload['status_code'].$payload['gross_amount'].$kunci);

        return hash_equals($harapan, (string) $payload['signature_key']);
    }

    public function isSettled(array $payload): bool
    {
        $status = (string) ($payload['transaction_status'] ?? '');
        $fraud = (string) ($payload['fraud_status'] ?? 'accept');

        return $status === 'settlement' || ($status === 'capture' && $fraud === 'accept');
    }

    public function isFailed(array $payload): bool
    {
        $status = (string) ($payload['transaction_status'] ?? '');

        return in_array($status, ['deny', 'cancel', 'expire', 'failure'], true);
    }

    private function snapUrl(): string
    {
        return config('services.midtrans.is_production')
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
    }
}
