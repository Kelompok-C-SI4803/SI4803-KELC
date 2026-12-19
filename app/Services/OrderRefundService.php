<?php

namespace App\Services;

use App\Models\Order;
use App\Models\TherapistProfile;
use App\Models\Transaction;
use App\Notifications\OrderCancelledNotification;
use App\Support\AuditTrail;
use Carbon\Carbon;
use DomainException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class OrderRefundService
{
    public function cancelByCustomer(
        Order $order,
        ?string $alasan = null,
        ?Carbon $sekarang = null,
        bool $kompensasiDisetujui = false,
    ): Order {
        $zona = $this->resolveCustomerCancellationZone($order, $sekarang, $kompensasiDisetujui);

        DB::transaction(function () use ($order, $alasan, $zona) {
            $order->cancel('customer', filled($alasan) ? $alasan : 'Dibatalkan oleh pelanggan');

            if ($zona === 'compensation') {
                $this->refundWithCompensation($order);
            } else {
                $this->refundFull($order);
            }
        });

        $therapistUser = $order->therapistProfile?->user;
        $therapistUser?->notify(new OrderCancelledNotification($order));

        return $order;
    }

    public function cancelByTherapist(Order $order, string $alasan): Order
    {
        if (blank($alasan)) {
            throw new InvalidArgumentException('Alasan pembatalan oleh terapis wajib diisi.');
        }

        DB::transaction(function () use ($order, $alasan) {
            $sudahDikonfirmasi = Order::query()->lockForUpdate()->findOrFail($order->getKey())->status === 'confirmed';

            $order->cancel('therapist', $alasan);
            $this->refundFull($order, 'Pengembalian DP penuh: pembatalan oleh terapis');

            if ($sudahDikonfirmasi) {
                $this->deductRewardPoints($order);
            }
        });

        return $order;
    }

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

    public function refundFull(Order $order, string $catatan = 'Pengembalian DP penuh: pembatalan oleh pelanggan'): void
    {
        foreach ($this->settledDownPayments($order) as $dp) {
            $refund = $this->createRefundTransaction($order, $dp, $dp->amount, $catatan);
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

    public function refundWithCompensation(Order $order): void
    {
        foreach ($this->settledDownPayments($order) as $dp) {
            $kompensasi = $order->cancellationCompensationFor($dp->amount);
            $sisa = (float) $dp->amount - $kompensasi;

            $this->creditCompensation($order, $kompensasi);

            $refund = $sisa > 0
                ? $this->createRefundTransaction(
                    $order,
                    $dp,
                    $sisa,
                    $kompensasi > 0
                        ? 'Pengembalian sisa DP setelah kompensasi terapis: pembatalan mendadak oleh pelanggan'
                        : 'Pengembalian DP penuh: pembatalan oleh pelanggan',
                )
                : null;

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

    private function resolveCustomerCancellationZone(Order $order, ?Carbon $sekarang, bool $kompensasiDisetujui): string
    {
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

        return $zona;
    }

    /**
     * @return Collection<int, Transaction>
     */
    private function settledDownPayments(Order $order): Collection
    {
        return $order->transactions()
            ->where('type', 'down_payment')
            ->where('status', 'settled')
            ->lockForUpdate()
            ->get();
    }

    private function creditCompensation(Order $order, int $kompensasi): void
    {
        if ($kompensasi <= 0) {
            return;
        }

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

    private function createRefundTransaction(Order $order, Transaction $dp, float|int|string $amount, string $notes): Transaction
    {
        return Transaction::create([
            'transaction_number' => 'REF-'.now()->format('YmdHis').'-'.Str::upper(Str::random(6)),
            'order_id' => $order->id,
            'user_id' => $dp->user_id,
            'type' => 'refund',
            'amount' => $amount,
            'payment_method' => $dp->payment_method,
            'status' => 'settled',
            'settled_at' => now(),
            'notes' => $notes,
        ]);
    }
}
