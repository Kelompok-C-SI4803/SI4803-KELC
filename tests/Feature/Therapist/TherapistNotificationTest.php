<?php

namespace Tests\Feature\Therapist;

use App\Models\Order;
use App\Notifications\NewOrderNotification;
use App\Notifications\OrderCancelledNotification;
use App\Notifications\OrderReminderNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\CreatesTherapist;
use Tests\TestCase;

/**
 * PBI 22 — Notifikasi terapis.
 */
class TherapistNotificationTest extends TestCase
{
    use CreatesTherapist;
    use RefreshDatabase;

    public function test_pesanan_baru_mengirim_notifikasi_ke_terapis(): void
    {
        Notification::fake();
        $profile = $this->createTherapist();

        Order::factory()->pending()->create(['therapist_profile_id' => $profile->id]);

        Notification::assertSentTo($profile->user, NewOrderNotification::class);
    }

    public function test_pembatalan_pelanggan_mengirim_notifikasi(): void
    {
        $profile = $this->createTherapist();
        $order = Order::factory()->confirmed()->create([
            'therapist_profile_id' => $profile->id,
            'booking_date' => now()->addDays(5)->toDateString(),
        ]);
        Notification::fake();

        $this->actingAs($order->customer)->post(route('orders.cancel', $order));

        Notification::assertSentTo($profile->user, OrderCancelledNotification::class);
    }

    public function test_pengingat_h_1_hanya_untuk_pesanan_confirmed_besok(): void
    {
        $profile = $this->createTherapist();
        $besok = Order::factory()->confirmed()->create([
            'therapist_profile_id' => $profile->id,
            'booking_date' => now(Order::TIMEZONE)->addDay()->toDateString(),
        ]);
        Order::factory()->confirmed()->create([
            'therapist_profile_id' => $profile->id,
            'booking_date' => now(Order::TIMEZONE)->addDays(3)->toDateString(),
        ]);
        Notification::fake();

        $this->artisan('orders:remind')->assertSuccessful();

        Notification::assertSentToTimes($profile->user, OrderReminderNotification::class, 1);
        Notification::assertSentTo($profile->user, OrderReminderNotification::class,
            fn (OrderReminderNotification $n) => $n->order->is($besok));
    }

    public function test_lonceng_menampilkan_jumlah_belum_dibaca_dan_halaman_tidak_menandai_terbaca_otomatis(): void
    {
        $profile = $this->createTherapist();
        Order::factory()->pending()->count(2)->create(['therapist_profile_id' => $profile->id]);

        $this->actingAs($profile->user)
            ->get(route('therapist.orders.index'))
            ->assertSee('aria-label="Notifikasi, 2 belum dibaca"', false);

        $this->actingAs($profile->user)
            ->get(route('therapist.notifications.index'))
            ->assertOk()
            ->assertSee('Pesanan baru');

        $this->assertSame(2, $profile->user->fresh()->unreadNotifications()->count());
    }
}
