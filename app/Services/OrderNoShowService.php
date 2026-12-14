<?php

namespace App\Services;

use App\Models\Order;
use App\Models\PlatformSetting;
use App\Notifications\NoShowReportedNotification;
use App\Support\AuditTrail;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * PBI 18 & 17 — Pelanggan tidak ada di lokasi: terapis melapor, pelanggan boleh membantah,
 * tanpa bantahan scheduler menyelesaikan kompensasi. Perubahan status dilakukan oleh
 * Order::markNoShow(), saldo terapis oleh TherapistWallet::credit().
 */
class OrderNoShowService
{
    /** PBI 17 AC2 — batas waktu (menit) pelanggan untuk membantah sebelum kompensasi otomatis. */
    public const DISPUTE_MINUTES = 15;

    public static function disputeMinutes(): int
    {
        return max(1, (int) PlatformSetting::get('no_show_dispute_minutes', self::DISPUTE_MINUTES));
    }

    public static function disputeDeadline(Order $order): ?Carbon
    {
        return $order->no_show_reported_at?->copy()->addMinutes(self::disputeMinutes());
    }

    /** PBI 18 — Terapis melapor. Status tetap therapist_arrived sampai batas bantahan lewat. */
    public function report(Order $order, string $keterangan): void
    {
        $keterangan = trim($keterangan);

        if ($keterangan === '') {
            throw new DomainException('Keterangan pelanggan tidak ada di lokasi wajib diisi.');
        }

        DB::transaction(function () use ($order, $keterangan) {
            $current = $this->lock($order);

            if ($current->status !== 'therapist_arrived') {
                throw new DomainException('Laporan hanya bisa dikirim setelah Anda menandai sudah tiba.');
            }

            if ($current->no_show_reported_at !== null) {
                throw new DomainException('Laporan untuk pesanan ini sudah dikirim.');
            }

            if ($current->start_requested_at !== null) {
                throw new DomainException('Permintaan mulai sesi sudah dikirim, jadi pelanggan ada di lokasi.');
            }

            if (! $current->canReportNoShow()) {
                throw new DomainException('Laporan baru bisa dikirim mulai '
                    .$current->noShowReportOpensAt()->format('H:i').' WIB (15 menit setelah jadwal mulai).');
            }

            $current->forceFill([
                'no_show_reported_at' => now(),
                'no_show_note' => $keterangan,
                'no_show_disputed_at' => null,
            ])->save();

            AuditTrail::record(
                'order.no_show_reported',
                'order',
                $current->id,
                ['no_show_reported_at' => null],
                ['no_show_reported_at' => now()->toDateTimeString(), 'no_show_note' => $keterangan],
            );
        });

        // Dikirim setelah commit agar tidak ada notifikasi untuk laporan yang gagal.
        $order->refresh()->customer?->notify(new NoShowReportedNotification($order));
    }

    /** PBI 17 AC2 — Pelanggan menekan "Saya ada di lokasi" sebelum batas waktu. */
    public function dispute(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $current = $this->lock($order);

            if (! $current->hasPendingNoShowReport()) {
                throw new DomainException('Tidak ada laporan tidak-ada-di-lokasi yang perlu dibantah.');
            }

            if (now()->greaterThan(self::disputeDeadline($current))) {
                throw new DomainException('Batas waktu bantahan sudah lewat.');
            }

            $current->forceFill(['no_show_disputed_at' => now()])->save();

            AuditTrail::record(
                'order.no_show_disputed',
                'order',
                $current->id,
                ['no_show_disputed_at' => null],
                ['no_show_disputed_at' => now()->toDateTimeString()],
            );
        });
    }

    /**
     * PBI 17 AC1 & AC2 — Dipanggil scheduler: laporan yang tidak dibantah dalam batas waktu
     * diselesaikan (customer_no_show + kompensasi). Mengembalikan jumlah pesanan yang diselesaikan.
     */
    public function settleOverdueReports(): int
    {
        $batas = now()->subMinutes(self::disputeMinutes());
        $selesai = 0;

        $ids = Order::query()
            ->where('status', 'therapist_arrived')
            ->whereNotNull('no_show_reported_at')
            ->whereNull('no_show_disputed_at')
            ->where('no_show_reported_at', '<=', $batas)
            ->pluck('id');

        foreach ($ids as $id) {
            try {
                if (DB::transaction(fn () => $this->settle($id))) {
                    $selesai++;
                }
            } catch (DomainException) {
                // Sudah diproses pihak lain; lewati.
            }
        }

        return $selesai;
    }

    /** DP penuh dikurangi komisi platform masuk ke saldo terapis sebagai cancellation_compensation. */
    private function settle(int $id): bool
    {
        $current = Order::query()->lockForUpdate()->findOrFail($id);

        if (! $current->hasPendingNoShowReport()) {
            return false;
        }

        $current->markNoShow($current->no_show_note);

        $uangMuka = (int) round((float) $current->transactions()
            ->where('type', 'down_payment')
            ->where('status', 'settled')
            ->sum('amount'));

        $persen = (float) ($current->commission_percent ?? PlatformSetting::get('platform_commission_percent', 10));
        $komisi = (int) round($uangMuka * $persen / 100);
        $kompensasi = $uangMuka - $komisi;

        $current->forceFill([
            'commission_percent' => $persen,
            'platform_commission' => $komisi,
            'therapist_earning' => $kompensasi,
        ])->save();

        if ($kompensasi > 0) {
            TherapistWallet::credit(
                $current->therapistProfile,
                $kompensasi,
                'cancellation_compensation',
                [
                    'order' => $current,
                    'notes' => 'Kompensasi pelanggan tidak ada di lokasi, pesanan '.$current->order_number,
                ],
            );
        }

        AuditTrail::record(
            'order.no_show_compensated',
            'order',
            $current->id,
            null,
            [
                'down_payment' => $uangMuka,
                'commission_percent' => $persen,
                'platform_commission' => $komisi,
                'therapist_compensation' => $kompensasi,
            ],
        );

        return true;
    }

    private function lock(Order $order): Order
    {
        return Order::query()->lockForUpdate()->findOrFail($order->getKey());
    }
}
