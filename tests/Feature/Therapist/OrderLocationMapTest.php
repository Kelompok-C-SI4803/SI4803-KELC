<?php

namespace Tests\Feature\Therapist;

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * PPLKELC-30 — Terapis melihat lokasi pelanggan di peta pada daftar pesanan.
 */
class OrderLocationMapTest extends TestCase
{
    use RefreshDatabase;

    private function pesananDenganTitik(): Order
    {
        $order = Order::factory()->pending()->create();
        $order->forceFill([
            'service_latitude' => -6.9175,
            'service_longitude' => 107.6191,
        ])->save();

        return $order;
    }

    public function test_terapis_melihat_peta_lokasi_pelanggan_pada_pesanan_menunggu(): void
    {
        $order = $this->pesananDenganTitik();

        $this->actingAs($order->therapistProfile->user)
            ->get(route('therapist.orders.index'))
            ->assertOk()
            ->assertSee('Lokasi di peta')
            ->assertSee('Lihat lokasi di peta')
            ->assertSee('data-order-map', false)
            ->assertSee('data-lat="-6.9175"', false)
            ->assertSee('data-lng="107.6191"', false);
    }

    public function test_tautan_openstreetmap_tersedia_sebagai_alternatif_peta(): void
    {
        $order = $this->pesananDenganTitik();

        $this->actingAs($order->therapistProfile->user)
            ->get(route('therapist.orders.index'))
            ->assertOk()
            ->assertSee('https://www.openstreetmap.org/?mlat=-6.9175&amp;mlon=107.6191', false)
            ->assertSee('Buka di OpenStreetMap');
    }

    public function test_peta_dapat_dijangkau_pembaca_layar_dan_keyboard(): void
    {
        $order = $this->pesananDenganTitik();

        $this->actingAs($order->therapistProfile->user)
            ->get(route('therapist.orders.index'))
            ->assertOk()
            ->assertSee('role="application"', false)
            ->assertSee('tabindex="0"', false)
            ->assertSee('Peta lokasi pelanggan untuk pesanan '.$order->order_number, false)
            ->assertSee('membuka tab baru');
    }

    public function test_pesanan_tanpa_koordinat_menampilkan_teks_pengganti(): void
    {
        $order = Order::factory()->pending()->create();

        $this->actingAs($order->therapistProfile->user)
            ->get(route('therapist.orders.index'))
            ->assertOk()
            ->assertSee('Pelanggan belum menandai titik di peta')
            ->assertSee($order->service_address)
            ->assertDontSee('data-order-map', false);
    }

    public function test_peta_muncul_pada_pesanan_terkonfirmasi(): void
    {
        $order = Order::factory()->confirmed()->create();
        $order->forceFill([
            'service_latitude' => -6.9175,
            'service_longitude' => 107.6191,
        ])->save();

        $this->actingAs($order->therapistProfile->user)
            ->get(route('therapist.orders.index'))
            ->assertOk()
            ->assertSee('data-order-map', false)
            ->assertSee($order->service_address);
    }

    public function test_terapis_lain_tidak_melihat_koordinat_pesanan_ini(): void
    {
        $order = $this->pesananDenganTitik();
        $lain = Order::factory()->pending()->create();

        $this->actingAs($lain->therapistProfile->user)
            ->get(route('therapist.orders.index'))
            ->assertOk()
            ->assertDontSee('data-lat="-6.9175"', false)
            ->assertDontSee($order->order_number);
    }
}
