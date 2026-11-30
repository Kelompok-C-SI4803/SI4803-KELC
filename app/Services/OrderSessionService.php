<?php

namespace App\Services;

use App\Models\Order;
use App\Models\PlatformSetting;
use App\Support\AuditTrail;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * PBI 23 & 24 — Start dan end sesi: terapis meminta, pelanggan mengonfirmasi.
 * Perubahan status dilakukan oleh Order::start() dan Order::finish().
 */
class OrderSessionService
{
    /** PBI 24 AC2 — batas waktu (menit) sebelum konfirmasi selesai otomatis. */
    public const AUTO_CONFIRM_MINUTES = 30;

    public static function autoConfirmMinutes(): int
    {
        return max(1, (int) PlatformSetting::get('end_session_auto_confirm_minutes', self::AUTO_CONFIRM_MINUTES));
    }

    /**
     * PBI 24 — Waktu paling awal tombol "Selesai" boleh dipakai: started_at + durasi pesanan.
     * Null bila sesi belum dimulai.
     */
    public static function earliestEnd(Order $order): ?Carbon
    {
        return $order->started_at?->copy()->addMinutes((int) $order->duration_minutes);
    }

    /** PBI 23 AC1 — Terapis menekan "Mulai". Status belum berubah sampai pelanggan mengonfirmasi. */
    public function requestStart(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $current = $this->lock($order);

            if ($current->status !== 'therapist_arrived') {
                throw new DomainException('Sesi hanya bisa dimulai setelah Anda menandai sudah tiba.');
            }

            if ($current->hasPendingNoShowReport()) {
                throw new DomainException('Laporan pelanggan tidak ada di lokasi sedang menunggu bantahan pelanggan.');
            }

            if ($current->start_requested_at !== null) {
                throw new DomainException('Permintaan mulai sudah dikirim. Menunggu konfirmasi pelanggan.');
            }

            $current->forceFill(['start_requested_at' => now()])->save();

            AuditTrail::record('order.start_requested', 'order', $current->id, ['start_requested_at' => null], ['start_requested_at' => now()->toDateTimeString()]);
        });
    }

    /** PBI 23 AC1 — Pelanggan mengonfirmasi: pesanan menjadi in_progress, started_at terisi. */
    public function confirmStart(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $current = $this->lock($order);

            if ($current->status !== 'therapist_arrived' || $current->start_requested_at === null) {
                throw new DomainException('Tidak ada permintaan mulai sesi yang perlu dikonfirmasi.');
            }

            $current->start();
        });
    }

    /** PBI 24 AC1 — Terapis menekan "Selesai" pada sesi yang berlangsung. */
    public function requestEnd(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $current = $this->lock($order);

            if ($current->status !== 'in_progress') {
                throw new DomainException('Hanya sesi yang sedang berlangsung yang bisa diselesaikan.');
            }

            $palingAwal = self::earliestEnd($current);

            if ($palingAwal !== null && now()->lessThan($palingAwal)) {
                throw new DomainException('Sesi belum bisa diselesaikan. Durasi pesanan baru habis pukul '
                    .$palingAwal->setTimezone(Order::TIMEZONE)->format('H:i').' WIB.');
            }

            if ($current->end_requested_at !== null) {
                throw new DomainException('Permintaan selesai sudah dikirim. Menunggu konfirmasi pelanggan.');
            }

            $current->forceFill(['end_requested_at' => now()])->save();

            AuditTrail::record('order.end_requested', 'order', $current->id, ['end_requested_at' => null], ['end_requested_at' => now()->toDateTimeString()]);
        });
    }

    /** PBI 24 AC1 — Pelanggan mengonfirmasi: pesanan completed (siap dilunasi), completed_at terisi. */
    public function confirmEnd(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $current = $this->lock($order);

            if ($current->status !== 'in_progress' || $current->end_requested_at === null) {
                throw new DomainException('Tidak ada permintaan selesai sesi yang perlu dikonfirmasi.');
            }

            $current->finish();
        });
    }

    /**
     * PBI 24 AC2 — Konfirmasi otomatis untuk permintaan selesai yang lewat batas waktu.
     * Dipanggil scheduler; mengembalikan jumlah pesanan yang diselesaikan.
     */
    public function autoConfirmOverdueEnds(): int
    {
        $batas = now()->subMinutes(self::autoConfirmMinutes());
        $selesai = 0;

        $ids = Order::query()
            ->where('status', 'in_progress')
            ->whereNotNull('end_requested_at')
            ->where('end_requested_at', '<=', $batas)
            ->pluck('id');

        foreach ($ids as $id) {
            try {
                $diselesaikan = DB::transaction(function () use ($id): bool {
                    $current = Order::query()->lockForUpdate()->findOrFail($id);

                    if ($current->status !== 'in_progress' || $current->end_requested_at === null) {
                        return false;
                    }

                    $current->finish();
                    $current->forceFill(['completed_automatically' => true])->save();

                    AuditTrail::record('order.end_auto_confirmed', 'order', $current->id, null, ['completed_automatically' => true]);

                    return true;
                });

                if ($diselesaikan) {
                    $selesai++;
                }
            } catch (DomainException) {
                // Sudah diproses pihak lain; lewati.
            }
        }

        return $selesai;
    }

    private function lock(Order $order): Order
    {
        return Order::query()->lockForUpdate()->findOrFail($order->getKey());
    }
}
