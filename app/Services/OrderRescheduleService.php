<?php

namespace App\Services;

use App\Models\Order;
use App\Models\TimeSlot;
use App\Notifications\OrderRescheduledNotification;
use App\Support\AuditTrail;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;

class OrderRescheduleService
{
    public function reschedule(Order $order, TimeSlot $slotBaru, ?Carbon $sekarang = null): Order
    {
        $sekarang ??= now();

        $jadwalLama = DB::transaction(fn () => $this->executeReschedule($order, $slotBaru, $sekarang));

        $order->refresh();

        $therapistUser = $order->therapistProfile?->user;
        $therapistUser?->notify(
            new OrderRescheduledNotification($order, $jadwalLama['booking_date'], $jadwalLama['booking_time'])
        );

        return $order;
    }

    /**
     * @return array{time_slot_id: int|null, booking_date: string, booking_time: string}
     */
    private function executeReschedule(Order $order, TimeSlot $slotBaru, Carbon $sekarang): array
    {
        $pesanan = Order::query()->lockForUpdate()->findOrFail($order->getKey());

        $this->assertOrderCanReschedule($pesanan, $slotBaru, $sekarang);

        [$lama, $baru] = $this->lockSlots($pesanan->time_slot_id, $slotBaru->getKey());

        $this->assertNewSlotValid($pesanan, $baru);

        $jadwalLama = [
            'time_slot_id' => $pesanan->time_slot_id,
            'booking_date' => $pesanan->booking_date->toDateString(),
            'booking_time' => $pesanan->booking_time,
        ];

        $jadwalBaru = $this->swapSlots($pesanan, $lama, $baru);

        AuditTrail::record('order.rescheduled', 'order', $pesanan->id, $jadwalLama, $jadwalBaru);

        return $jadwalLama;
    }

    private function assertOrderCanReschedule(Order $pesanan, TimeSlot $slotBaru, Carbon $sekarang): void
    {
        if (! in_array($pesanan->status, Order::CUSTOMER_CANCELLABLE_STATUSES, true)) {
            throw new DomainException('Pesanan dengan status ini tidak dapat dijadwalkan ulang.');
        }

        if (! $pesanan->canBeRescheduledByCustomer($sekarang)) {
            throw new DomainException('Jadwal ulang tidak dapat dilakukan karena jadwal kurang dari 2 hari lagi.');
        }

        if ((int) $pesanan->time_slot_id === (int) $slotBaru->getKey()) {
            throw new DomainException('Pilih slot yang berbeda dari jadwal saat ini.');
        }
    }

    /**
     * @return array{0: ?TimeSlot, 1: ?TimeSlot}
     */
    private function lockSlots(?int $oldSlotId, int $newSlotId): array
    {
        $query = TimeSlot::query()->whereIn('id', [$oldSlotId, $newSlotId])->orderBy('id');
        $slots = $query->lockForUpdate()->get()->keyBy('id');

        return [$slots->get($oldSlotId), $slots->get($newSlotId)];
    }

    private function assertNewSlotValid(Order $pesanan, ?TimeSlot $baru): void
    {
        if (! $baru || (int) $baru->therapist_profile_id !== (int) $pesanan->therapist_profile_id) {
            throw new DomainException('Slot baru harus milik terapis yang sama dengan pesanan.');
        }

        if (! TimeSlot::bookable()->whereKey($baru->getKey())->exists()) {
            throw new DomainException('Slot baru sudah tidak tersedia. Silakan pilih slot lain.');
        }

        if (! $pesanan->slotFitsDuration($baru)) {
            throw new DomainException('Slot baru terlalu pendek untuk durasi layanan pesanan ini.');
        }
    }

    /**
     * @return array{time_slot_id: int, booking_date: string, booking_time: string}
     */
    private function swapSlots(Order $pesanan, ?TimeSlot $lama, TimeSlot $baru): array
    {
        if ($lama?->status === 'booked') {
            $lama->update(['status' => 'available']);
        }

        $baru->update(['status' => 'booked']);

        $jadwalBaru = [
            'time_slot_id' => $baru->id,
            'booking_date' => $baru->slot_date->toDateString(),
            'booking_time' => $baru->start_time,
        ];

        $pesanan->update($jadwalBaru);

        return $jadwalBaru;
    }
}
