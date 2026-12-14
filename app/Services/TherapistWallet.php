<?php

namespace App\Services;

use App\Models\Order;
use App\Models\TherapistProfile;
use App\Models\Transaction;
use App\Support\AuditTrail;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Kontrak Sprint 3 — dompet terapis.
 *
 * Saldo, Transaction, dan audit log selalu berubah bersama dalam satu transaksi database
 * dengan baris terapis dikunci (lockForUpdate). Dipakai PBI 16, 17 (credit) dan PBI 27 (debit).
 */
class TherapistWallet
{
    public const CREDIT_TYPES = ['cancellation_compensation'];

    public const DEBIT_TYPES = ['withdrawal'];

    /**
     * @param  array{order?: ?Order, notes?: ?string, method?: string}  $context
     */
    public static function credit(
        TherapistProfile $therapist,
        int|float|string $amount,
        string $type,
        array $context = [],
    ): Transaction {
        return self::apply('credit', $therapist, self::buildPayload($amount, $type, $context, 'wallet'));
    }

    /**
     * @param  array{order?: ?Order, notes?: ?string, method?: string}  $context
     */
    public static function debit(
        TherapistProfile $therapist,
        int|float|string $amount,
        string $type,
        array $context = [],
    ): Transaction {
        return self::apply('debit', $therapist, self::buildPayload($amount, $type, $context, 'bank_transfer'));
    }

    /**
     * @param  array{order?: ?Order, notes?: ?string, method?: string}  $context
     * @return array{amount: int|float|string, type: string, order: ?Order, notes: ?string, method: string}
     */
    private static function buildPayload(
        int|float|string $amount,
        string $type,
        array $context,
        string $defaultMethod,
    ): array {
        return [
            'amount' => $amount,
            'type' => $type,
            'order' => $context['order'] ?? null,
            'notes' => $context['notes'] ?? null,
            'method' => $context['method'] ?? $defaultMethod,
        ];
    }

    /**
     * @param  array{amount: int|float|string, type: string, order: ?Order, notes: ?string, method: string}  $payload
     */
    private static function apply(string $arah, TherapistProfile $therapist, array $payload): Transaction
    {
        $type = $payload['type'];
        $tipeSah = $arah === 'credit' ? self::CREDIT_TYPES : self::DEBIT_TYPES;

        if (! in_array($type, $tipeSah, true)) {
            throw new InvalidArgumentException("Tipe transaksi {$type} tidak sah untuk {$arah}.");
        }

        $jumlah = round((float) $payload['amount'], 2);

        if ($jumlah <= 0) {
            throw new InvalidArgumentException('Jumlah harus lebih besar dari nol.');
        }

        $order = $payload['order'];
        $notes = $payload['notes'];
        $method = $payload['method'];

        $transaksi = DB::transaction(function () use ($arah, $therapist, $jumlah, $type, $order, $notes, $method) {
            $profil = TherapistProfile::query()->lockForUpdate()->findOrFail($therapist->getKey());
            $saldoLama = (float) $profil->balance;

            if ($arah === 'debit' && $saldoLama < $jumlah) {
                throw new DomainException('Saldo terapis tidak cukup.');
            }

            $saldoBaru = $arah === 'credit' ? $saldoLama + $jumlah : $saldoLama - $jumlah;
            $profil->update(['balance' => $saldoBaru]);

            $transaksi = Transaction::create([
                'transaction_number' => ($arah === 'credit' ? 'CMP' : 'WDR').'-'.now()->format('YmdHis').'-'.Str::upper(Str::random(6)),
                'order_id' => $order?->id,
                'user_id' => $profil->user_id,
                'type' => $type,
                'amount' => $jumlah,
                'payment_method' => $method,
                'status' => 'settled',
                'settled_at' => now(),
                'notes' => $notes ?? ($arah === 'credit' ? 'Penambahan saldo terapis' : 'Pengurangan saldo terapis'),
            ]);

            AuditTrail::record(
                $arah === 'credit' ? 'wallet.credited' : 'wallet.debited',
                'therapist_profile',
                $profil->id,
                ['balance' => $saldoLama],
                [
                    'balance' => $saldoBaru,
                    'amount' => $jumlah,
                    'transaction_id' => $transaksi->id,
                    'order_id' => $order?->id,
                ],
            );

            return $transaksi;
        });

        $therapist->refresh();

        return $transaksi;
    }
}
