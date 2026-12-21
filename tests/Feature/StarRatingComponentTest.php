<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class StarRatingComponentTest extends TestCase
{
    public function test_menampilkan_bintang_setengah_angka_dan_jumlah_ulasan(): void
    {
        $html = Blade::render('<x-star-rating :value="4.5" :count="12" />');

        $this->assertStringContainsString('star-half', $html);
        $this->assertStringContainsString('4,5', $html);
        $this->assertStringContainsString('12 ulasan', $html);
        $this->assertStringContainsString('Rating 4,5 dari 5 bintang', $html);
    }

    public function test_tanpa_ulasan_menampilkan_teks_belum_ada_ulasan(): void
    {
        $html = Blade::render('<x-star-rating :value="0" :count="0" />');

        $this->assertStringContainsString('Belum ada ulasan', $html);
        $this->assertStringNotContainsString('star-full', $html);
    }
}
