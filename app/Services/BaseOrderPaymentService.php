<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Transaction;
use App\Services\Payment\MidtransGateway;
use App\Support\AuditTrail;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

abstract class BaseOrderPaymentService
{
    protected function replacePendingTransaction(
        Order $order,
        string $type,
        int|float|string $amount,
        string $notes,
    ): Transaction {
        $order->transactions()
            ->where('type', $type)
            ->where('status', 'pending')
            ->update(['status' => 'failed', 'notes' => 'Digantikan transaksi pembayaran baru']);

        return Transaction::create([
            'transaction_number' => $this->generateNumber($this->transactionPrefix()),
            'order_id' => $order->id,
            'user_id' => $order->customer_id,
            'type' => $type,
            'amount' => $amount,
            'payment_method' => 'midtrans',
            'status' => 'pending',
            'notes' => $notes,
        ]);
    }

    protected function createSimulatedTransaction(
        Order $order,
        string $type,
        int|float|string $amount,
        string $method,
        string $notes,
    ): Transaction {
        return Transaction::create([
            'transaction_number' => $this->generateNumber($this->transactionPrefix()),
            'order_id' => $order->id,
            'user_id' => $order->customer_id,
            'type' => $type,
            'amount' => $amount,
            'payment_method' => $method,
            'status' => 'settled',
            'payment_reference' => 'SIM-'.Str::upper(Str::random(10)),
            'settled_at' => now(),
            'notes' => $notes,
        ]);
    }

    /**
     * @param  array{title: string, expiry_minutes: int}  $snapOptions
     */
    protected function requestSnapUrl(
        MidtransGateway $gateway,
        Transaction $transaksi,
        Order $order,
        array $snapOptions,
    ): string {
        try {
            $snap = $gateway->createSnap($transaksi, $order, $snapOptions['title'], $snapOptions['expiry_minutes']);
        } catch (Throwable $e) {
            report($e);
            $snap = [];
        }

        if (empty($snap['redirect_url'])) {
            $transaksi->update(['status' => 'failed', 'notes' => 'Gagal membuat pembayaran di Midtrans']);

            throw new DomainException('Gateway pembayaran sedang tidak dapat dihubungi. Coba lagi sebentar.');
        }

        return $snap['redirect_url'];
    }

    /**
     * @param  array{type: string, duplicate_notes: string, settled_notes: string}  $config
     * @param  callable(Order, Transaction): void  $afterSettled
     */
    protected function completeGatewayTransaction(
        Transaction $transaksi,
        array $payload,
        array $config,
        callable $afterSettled,
    ): void {
        DB::transaction(function () use ($transaksi, $payload, $config, $afterSettled) {
            $lockedTx = Transaction::query()->lockForUpdate()->findOrFail($transaksi->id);

            if (! in_array($lockedTx->status, ['pending', 'failed'], true)) {
                return;
            }

            $order = Order::query()->lockForUpdate()->findOrFail($lockedTx->order_id);

            if ($order->transactions()->where('type', $config['type'])->where('status', 'settled')->exists()) {
                $previousStatus = $lockedTx->status;

                $lockedTx->update(['status' => 'failed', 'notes' => $config['duplicate_notes']]);

                AuditTrail::record(
                    'payment.duplicate_detected',
                    'order',
                    $order->id,
                    ['status' => $previousStatus],
                    [
                        'status' => 'failed',
                        'transaction_id' => $lockedTx->id,
                        'transaction_number' => $lockedTx->transaction_number,
                        'type' => $config['type'],
                        'amount' => $lockedTx->amount,
                        'gateway_transaction_id' => $payload['transaction_id'] ?? null,
                    ],
                );

                return;
            }

            $lockedTx->update([
                'status' => 'settled',
                'payment_method' => Str::limit((string) ($payload['payment_type'] ?? 'midtrans'), 32, ''),
                'payment_reference' => $payload['transaction_id'] ?? null,
                'settled_at' => now(),
                'notes' => $config['settled_notes'],
            ]);

            $afterSettled($order, $lockedTx);
        });
    }

    protected function generateNumber(string $prefix): string
    {
        return $prefix.'-'.now()->format('YmdHis').'-'.Str::upper(Str::random(6));
    }

    abstract protected function transactionPrefix(): string;
}
