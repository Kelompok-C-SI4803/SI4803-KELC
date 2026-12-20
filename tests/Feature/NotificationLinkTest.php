<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Tests\Concerns\CreatesTherapist;
use Tests\TestCase;

/**
 * PPLKELC-53 — Notifikasi bisa diklik menuju halaman terkait.
 */
class NotificationLinkTest extends TestCase
{
    use CreatesTherapist;
    use RefreshDatabase;

    private function notifikasiUntuk(User $user, array $data): DatabaseNotification
    {
        return $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'App\\Notifications\\NewOrderNotification',
            'data' => $data,
        ]);
    }

    public function test_daftar_notifikasi_menampilkan_item_sebagai_tautan(): void
    {
        $profile = $this->createTherapist();
        Order::factory()->pending()->create(['therapist_profile_id' => $profile->id]);
        $notifikasi = $profile->user->notifications()->first();

        $this->actingAs($profile->user)->get(route('therapist.notifications.index'))
            ->assertOk()
            ->assertSee('href="'.route('notifications.open', $notifikasi->id).'"', false);
    }

    public function test_klik_menandai_terbaca_dan_membuka_pesanan_masuk_terapis(): void
    {
        $profile = $this->createTherapist();
        $order = Order::factory()->pending()->create(['therapist_profile_id' => $profile->id]);
        $notifikasi = $profile->user->notifications()->first();

        $this->actingAs($profile->user)->get(route('notifications.open', $notifikasi->id))
            ->assertRedirect(route('therapist.orders.index').'#pesanan-'.$order->id);

        $this->assertNotNull($notifikasi->fresh()->read_at);
    }

    public function test_pelanggan_membuka_notifikasinya_menuju_detail_pesanan(): void
    {
        $pelanggan = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $order = Order::factory()->pending()->create(['customer_id' => $pelanggan->id]);
        $notifikasi = $this->notifikasiUntuk($pelanggan, [
            'order_id' => $order->id,
            'order_number' => $order->order_number,
            'message' => 'Terapis melaporkan Anda tidak ada di lokasi.',
        ]);

        $this->actingAs($pelanggan)->get(route('notifications.open', $notifikasi->id))
            ->assertRedirect(route('orders.show', $order));

        $this->assertNotNull($notifikasi->fresh()->read_at);
    }

    public function test_notifikasi_milik_orang_lain_ditolak_403(): void
    {
        $pemilik = $this->createTherapist();
        $lain = $this->createTherapist();
        Order::factory()->pending()->create(['therapist_profile_id' => $pemilik->id]);
        $notifikasi = $pemilik->user->notifications()->first();

        $this->actingAs($lain->user)->get(route('notifications.open', $notifikasi->id))
            ->assertForbidden();

        $this->assertNull($notifikasi->fresh()->read_at);
    }

    public function test_pesanan_milik_orang_lain_tidak_bisa_dibuka_lewat_notifikasi(): void
    {
        $terapis = $this->createTherapist();
        $lain = $this->createTherapist();
        $pesananLain = Order::factory()->pending()->create(['therapist_profile_id' => $lain->id]);
        $notifikasi = $this->notifikasiUntuk($terapis->user, [
            'order_id' => $pesananLain->id,
            'message' => 'Notifikasi dengan target pesanan orang lain.',
        ]);

        $this->actingAs($terapis->user)->get(route('notifications.open', $notifikasi->id))
            ->assertForbidden();
    }

    public function test_notifikasi_lama_tanpa_target_tampil_tanpa_error(): void
    {
        $terapis = $this->createTherapist();
        $notifikasi = $this->notifikasiUntuk($terapis->user, ['message' => 'Pengumuman lama tanpa target.']);

        $this->actingAs($terapis->user)->get(route('therapist.notifications.index'))
            ->assertOk()
            ->assertSee('Pengumuman lama tanpa target.')
            ->assertDontSee('href="'.route('notifications.open', $notifikasi->id).'"', false);

        $this->actingAs($terapis->user)->get(route('notifications.open', $notifikasi->id))
            ->assertRedirect(route('therapist.notifications.index'));

        $this->assertNotNull($notifikasi->fresh()->read_at);
    }

    public function test_pesanan_yang_sudah_tidak_ada_mengarah_ke_daftar_dengan_pesan(): void
    {
        $terapis = $this->createTherapist();
        $order = Order::factory()->pending()->create(['therapist_profile_id' => $terapis->id]);
        $notifikasi = $terapis->user->notifications()->first();
        $order->delete();

        $this->actingAs($terapis->user)->get(route('notifications.open', $notifikasi->id))
            ->assertRedirect(route('therapist.notifications.index'))
            ->assertSessionHas('error');
    }

    public function test_tamu_diarahkan_ke_halaman_login(): void
    {
        $this->get(route('notifications.open', (string) Str::uuid()))
            ->assertRedirect(route('login'));
    }

    public function test_tandai_semua_terbaca(): void
    {
        $profile = $this->createTherapist();
        Order::factory()->pending()->count(2)->create(['therapist_profile_id' => $profile->id]);

        $this->actingAs($profile->user)->patch(route('therapist.notifications.read-all'))
            ->assertRedirect(route('therapist.notifications.index'));

        $this->assertSame(0, $profile->user->fresh()->unreadNotifications()->count());
    }
}
