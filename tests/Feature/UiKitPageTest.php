<?php

namespace Tests\Feature;

use Illuminate\Routing\RouteCollection;
use Tests\TestCase;

/**
 * Halaman /panduan-ui menampilkan contoh komponen standar untuk tim, dan tidak boleh terbuka di production.
 */
class UiKitPageTest extends TestCase
{
    public function test_panduan_ui_menampilkan_komponen_standar_dengan_navbar_bersama(): void
    {
        $this->get('/panduan-ui')
            ->assertOk()
            ->assertSee('Panduan UI PijatNetra')
            ->assertSee('class="site-header"', false)
            ->assertSee('class="site-footer"', false)
            ->assertSee('css/app.css', false);
    }

    public function test_layout_tidak_lagi_memuat_gaya_inline(): void
    {
        $html = $this->get('/panduan-ui')->getContent();

        $this->assertStringNotContainsString('<style', $html);
        $this->assertStringNotContainsString('style="', $html);
    }

    public function test_panduan_ui_tidak_terdaftar_di_production(): void
    {
        $this->app['env'] = 'production';
        $this->app['router']->setRoutes(new RouteCollection);
        require base_path('routes/web.php');

        $this->assertFalse($this->app['router']->has('ui-kit'));
    }
}
