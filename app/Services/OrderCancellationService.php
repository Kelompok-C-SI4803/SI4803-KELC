<?php

namespace App\Services;

use App\Models\Order;
use App\Models\TherapistProfile;
use App\Models\Transaction;
use App\Notifications\OrderCancelledNotification;
use App\Support\AuditTrail;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * PBI 14, 16, 20 & 21 — Pembatalan pesanan oleh pelanggan maupun terapis,
 * pengembalian DP, kompensasi terapis, dan pemotongan poin reward.
 */
class OrderCancellationService
{
    /**
     * PBI 14/16 — Pembatalan oleh pelanggan: cek zona pembatalan, ubah status, bebaskan slot, lalu bagi DP
     * (refund penuh di zona bebas; sebagian menjadi kompensasi terapis di zona kompensasi).
     */
    public function cancelByCustomer(
        Order $order,
        ?string $alasan = null,
        ?Carbon $sekarang = null,
        bool $kompensasiDisetujui = false,
    ): Order {
        $zona = $order->cancellationZone($sekarang);

        if ($zona === 'unavailable') {
            throw new DomainException('Pesanan dengan status ini tidak dapat dibatalkan oleh pelanggan.');
        }

        if ($zona === 'closed') {
            throw new DomainException(
                'Pesanan tidak dapat dibatalkan karena jadwal kurang dari '.$order->cancellationCutoffHours().' jam lagi.'
            );
        }

        if ($zona === 'compensation' && ! $kompensasiDisetujui
            && $order->cancellationCompensationFor($order->paidDownPaymentAmount()) > 0) {
            throw new DomainException('Pembatalan ini dikenai kompensasi untuk terapis. Centang persetujuan kompensasi untuk melanjutkan.');
        }

        DB::transaction(function () use ($order, $alasan, $zona): void {
            $order->cancel('customer', filled($alasan) ? $alasan : 'Dibatalkan oleh pelanggan');

            if ($zona === 'compensation') {
                $this->refundDownPaymentWithCompensation($order);
            } else {
                $this->refundDownPayment($order);
            }
        });

        $order->refresh();

        // PBI 22 — dikirim setelah commit agar tidak ada notifikasi untuk pembatalan yang gagal.
        $order->therapistProfile?->user?->notify(new OrderCancelledNotification($order));

        return $order;
    }

    /**
     * PBI 20/21 — Terapis membatalkan pesanan: status, alasan wajib, slot dilepas, DP dikembalikan penuh.
     * Poin reward terapis dipotong HANYA bila pesanan sudah confirmed (batal darurat).
     */
    public function cancelByTherapist(Order $order, string $alasan): Order
    {
        if (blank($alasan)) {
            throw new InvalidArgumentException('Alasan pembatalan oleh terapis wajib diisi.');
        }

        DB::transaction(function () use ($order, $alasan): void {
            $sudahDikonfirmasi = Order::query()->lockForUpdate()->findOrFail($order->getKey())->status === 'confirmed';

            $order->cancel('therapist', $alasan);
            $this->refundDownPayment($order, 'Pengembalian DP penuh: pembatalan oleh terapis');

            if ($sudahDikonfirmasi) {
                $this->deductRewardPoints($order);
            }
        });

        return $order->refresh();
    }

    /** DP yang sudah lunas dikembalikan penuh; DP asli ditandai refunded. */
    public function refundDownPayment(
        Order $order,
        string $catatan = 'Pengembalian DP penuh: pembatalan oleh pelanggan',
    ): void {
        $uangMuka = $order->transactions()
            ->where('type', 'down_payment')
            ->where('status', 'settled')
            ->lockForUpdate()
            ->get();

        foreach ($uangMuka as $dp) {
            $refund = Transaction::create([
                'transaction_number' => 'REF-'.now()->format('YmdHis').'-'.Str::upper(Str::random(6)),
                'order_id' => $order->id,
                'user_id' => $dp->user_id,
                'type' => 'refund',
                'amount' => $dp->amount,
                'payment_method' => $dp->payment_method,
                'status' => 'settled',
                'settled_at' => now(),
                'notes' => $catatan,
            ]);

            $dp->update(['status' => 'refunded']);

            AuditTrail::record(
                'order.refunded',
                'order',
                $order->id,
                ['dp_status' => 'settled'],
                ['dp_status' => 'refunded', 'refund_transaction_id' => $refund->id, 'amount' => $refund->amount],
            );
        }
    }

    /**
     * PBI 16 — DP yang sudah lunas dibagi: sebagian menjadi kompensasi terapis (TherapistWallet)
     * dan sisanya dikembalikan ke pelanggan. DP asli ditandai refunded.
     */
    private function refundDownPaymentWithCompensation(Order $order): void
    {
        $uangMuka = $order->transactions()
            ->where('type', 'down_payment')
            ->where('status', 'settled')
            ->lockForUpdate()
            ->get();

        foreach ($uangMuka as $dp) {
            $kompensasi = $order->cancellationCompensationFor($dp->amount);
            $sisa = (float) $dp->amount - $kompensasi;

            if ($kompensasi > 0) {
                TherapistWallet::credit(
                    $order->therapistProfile,
                    $kompensasi,
                    'cancellation_compensation',
                    [
                        'order' => $order,
                        'notes' => 'Kompensasi pembatalan mendadak oleh pelanggan ('.$order->cancellationCompensationPercentLabel().'% dari DP)',
                    ],
                );
            }

            $refund = null;

            if ($sisa > 0) {
                $refund = Transaction::create([
                    'transaction_number' => 'REF-'.now()->format('YmdHis').'-'.Str::upper(Str::random(6)),
                    'order_id' => $order->id,
                    'user_id' => $dp->user_id,
                    'type' => 'refund',
                    'amount' => $sisa,
                    'payment_method' => $dp->payment_method,
                    'status' => 'settled',
                    'settled_at' => now(),
                    'notes' => $kompensasi > 0
                        ? 'Pengembalian sisa DP setelah kompensasi terapis: pembatalan mendadak oleh pelanggan'
                        : 'Pengembalian DP penuh: pembatalan oleh pelanggan',
                ]);
            }

            $dp->update(['status' => 'refunded']);

            AuditTrail::record(
                'order.refunded',
                'order',
                $order->id,
                ['dp_status' => 'settled'],
                [
                    'dp_status' => 'refunded',
                    'refund_transaction_id' => $refund?->id,
                    'amount' => $sisa,
                    'compensation' => $kompensasi,
                ],
            );
        }
    }

    /**
     * PBI 21 — Potong poin reward terapis. Baris profil dikunci, poin tidak pernah di bawah 0,
     * dan perubahan dicatat di audit log.
     */
    private function deductRewardPoints(Order $order): void
    {
        $potongan = $order->therapistCancelPointPenalty();

        if ($potongan === 0) {
            return;
        }

        $profil = TherapistProfile::query()->lockForUpdate()->find($order->therapist_profile_id);

        if (! $profil) {
            return;
        }

        $lama = (int) $profil->reward_points;
        $baru = max(0, $lama - $potongan);

        $profil->update(['reward_points' => $baru]);

        AuditTrail::record(
            'therapist.reward_points_deducted',
            'therapist_profile',
            $profil->id,
            ['reward_points' => $lama],
            ['reward_points' => $baru, 'deducted' => $lama - $baru, 'order_id' => $order->id],
        );
    }
}
