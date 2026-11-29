<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\Service;
use App\Models\TherapistProfile;
use App\Models\TimeSlot;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        $uang = static::hitungUang(
            fake()->randomElement([100000, 150000, 200000]),
            fake()->randomElement([10000, 15000, 20000]),
        );

        return [
            'order_number' => 'ORD-'.now()->format('Ymd').'-'.Str::upper(Str::random(6)),

            'customer_id' => User::factory(),
            'therapist_profile_id' => TherapistProfile::factory(),
            'service_id' => Service::factory(),

            // slot "booked" milik terapis yang sama dengan pesanan
            'time_slot_id' => fn (array $a) => TimeSlot::factory()->booked()
                ->create(['therapist_profile_id' => $a['therapist_profile_id']])->id,

            // tanggal dan jam pesanan mengikuti slot-nya
            'booking_date' => fn (array $a) => TimeSlot::find($a['time_slot_id'])?->slot_date?->toDateString()
                ?? now()->addDay()->toDateString(),
            'booking_time' => fn (array $a) => TimeSlot::find($a['time_slot_id'])?->start_time
                ?? '10:00:00',

            'duration_minutes' => 60,
            'service_address' => fake()->address(),
            'notes' => null,

            ...$uang,

            'status' => 'pending_approval',
        ];
    }

    /** Total = tarif + transport, DP 30%, sisa = total - DP */
    protected static function hitungUang(int $tarif, int $transport): array
    {
        $total = $tarif + $transport;
        $dp = (int) round($total * 0.30);

        return [
            'total_amount' => $total,
            'down_payment_amount' => $dp,
            'remaining_amount' => $total - $dp,
        ];
    }

    public function denganTarif(int $tarif, int $transport): static
    {
        return $this->state(fn () => static::hitungUang($tarif, $transport));
    }

    public function pending(): static
    {
        return $this->state(fn () => ['status' => 'pending_approval']);
    }

    public function confirmed(): static
    {
        return $this->state(fn () => ['status' => 'confirmed']);
    }

    public function arrived(): static
    {
        return $this->state(fn () => ['status' => 'therapist_arrived']);
    }

    public function inProgress(): static
    {
        return $this->state(fn () => [
            'status' => 'in_progress',
            'started_at' => now()->subMinutes(20),
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn () => [
            'status' => 'completed',
            'started_at' => now()->subHour(),
            'completed_at' => now(),
        ]);
    }

    public function cancelled(string $oleh = 'customer'): static
    {
        return $this->state(fn () => [
            'status' => $oleh === 'therapist' ? 'cancelled_by_therapist' : 'cancelled_by_customer',
            'cancellation_reason' => 'Dibatalkan (data contoh)',
        ]);
    }

    /** Kontrak Sprint 3 — pesanan yang dibatalkan terapis. */
    public function cancelledByTherapist(): static
    {
        return $this->cancelled('therapist');
    }

    /** Kontrak Sprint 3 — pelanggan tidak ada di lokasi. */
    public function noShow(): static
    {
        return $this->state(fn () => [
            'status' => 'customer_no_show',
            'cancellation_reason' => 'Pelanggan tidak ada di lokasi (data contoh)',
        ]);
    }

    /** PBI 12 — pesanan yang DP-nya sudah dibayar (transaksi down_payment settled). */
    public function dpPaid(): static
    {
        return $this->afterCreating(function (Order $order) {
            Transaction::create([
                'transaction_number' => 'DP-'.now()->format('YmdHis').'-'.Str::upper(Str::random(6)),
                'order_id' => $order->id,
                'user_id' => $order->customer_id,
                'type' => 'down_payment',
                'amount' => $order->down_payment_amount,
                'payment_method' => 'qris',
                'status' => 'settled',
                'payment_reference' => 'SIM-'.Str::upper(Str::random(10)),
                'settled_at' => now(),
                'notes' => 'Uang muka (data contoh)',
            ]);
        });
    }
}
