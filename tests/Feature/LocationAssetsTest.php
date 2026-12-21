<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * PPLKELC-30 (perapian review) — CSS peta ada di file bertoken dan Leaflet CDN memakai SRI.
 */
class LocationAssetsTest extends TestCase
{
    use RefreshDatabase;

    private const CSS_INTEGRITY = 'sha512-h9FcoyWjHcOcmEVkxOfTLnmZFWIH0iZhZT1H2TbOq55xssQGEJHEaIm+PgoUaZbRvQTNTluNOEfb1ZRy6D3BOw==';

    private const JS_INTEGRITY = 'sha512-puJW3E/qXDqYp9IfhAI54BJEaWIfloJ7JWs7OeD5i6ruC9JZL1gERT1wjtwXFlh7CjE7ZJ+/vcRZRkIYIb6p4g==';

    public function test_pemilih_lokasi_memuat_css_komponen_dan_leaflet_dengan_sri(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('css/components/location-picker.css')
            ->assertSee('integrity="'.self::CSS_INTEGRITY.'"', false)
            ->assertSee('integrity="'.self::JS_INTEGRITY.'"', false)
            ->assertSee('crossorigin="anonymous"', false);
    }

    public function test_peta_terapis_memuat_leaflet_dengan_sri(): void
    {
        $order = Order::factory()->pending()->create();
        $order->forceFill([
            'service_latitude' => -6.9175,
            'service_longitude' => 107.6191,
        ])->save();

        $this->actingAs($order->therapistProfile->user)
            ->get(route('therapist.orders.index'))
            ->assertOk()
            ->assertSee('css/components/location-picker.css')
            ->assertSee('integrity="'.self::CSS_INTEGRITY.'"', false)
            ->assertSee('integrity="'.self::JS_INTEGRITY.'"', false);
    }

    public function test_komponen_tidak_lagi_memuat_warna_hardcode_inline(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertDontSee('#cbd5e1', false)
            ->assertDontSee('#1d4ed8', false);
    }

    public function test_file_css_memakai_token_tanpa_warna_hardcode(): void
    {
        $path = public_path('css/components/location-picker.css');

        $this->assertFileExists($path);

        $css = file_get_contents($path);

        $this->assertStringContainsString('var(--color-border)', $css);
        $this->assertStringContainsString('var(--focus-ring)', $css);
        $this->assertStringContainsString('var(--radius)', $css);
        $this->assertDoesNotMatchRegularExpression('/#[0-9a-fA-F]{3,8}\b/', $css);
    }
}
