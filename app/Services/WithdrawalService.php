<?php

namespace App\Services;

use App\Models\TherapistProfile;
use App\Models\Transaction;
use App\Support\AuditTrail;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * PBI 27 — Pengajuan penarikan saldo terapis ke dompet digital.
 */
class WithdrawalService
{
    public const MIN_AMOUNT = 10000;

    public const PROVIDERS = [
        'gopay' => 'GoPay',
        'ovo' => 'OVO',
        'dana' => 'DANA',
        'shopeepay' => 'ShopeePay',
    ];

    public function request(TherapistProfile $therapist, int $amount, string $provider, string $account): Transaction
    {
        if (! isset(self::PROVIDERS[$provider])) {
            throw new DomainException('Penyedia dompet digital tidak valid.');
        }

        if ($amount < self::MIN_AMOUNT) {
            throw new DomainException('Penarikan minimal Rp '.number_format(self::MIN_AMOUNT, 0, ',', '.').'.');
        }

        return DB::transaction(function () use ($therapist, $amount, $provider, $account) {
            // Memanggil kontrak TherapistWallet::debit() untuk lockForUpdate, pengurangan saldo, dan transaksi awal.
            $withdrawal = TherapistWallet::debit(
                therapist: $therapist,
                amount: $amount,
                type: 'withdrawal',
                notes: 'Penarikan saldo ke '.self::PROVIDERS[$provider],
                method: 'e_wallet',
            );

            // Sesuaikan status menjadi pending (menunggu diproses admin) dan simpan tujuan e-wallet terenkripsi.
            $withdrawal->update([
                'status' => 'pending',
                'settled_at' => null,
                'destination_provider' => $provider,
                'destination_account' => $account,
            ]);

            // Nomor e-wallet sengaja tidak ikut dicatat di audit log (data sensitif).
            AuditTrail::record(
                'withdrawal.requested',
                'transaction',
                $withdrawal->id,
                null,
                [
                    'amount' => $amount,
                    'destination_provider' => $provider,
                ],
            );

            return $withdrawal;
        });
    }
}
