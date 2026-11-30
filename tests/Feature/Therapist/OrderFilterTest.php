<?php

namespace Tests\Feature\Therapist;

use App\Models\Order;
use App\Models\TherapistProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\CreatesTherapist;
use Tests\TestCase;

/**
 * R4 — Filter pesanan di dasbor terapis: hari ini, besok, belum disetujui, ditolak.
 */
class OrderFilterTest extends TestCase
{
    use CreatesTherapist;
    use RefreshDatabase;

    private TherapistProfile $profile;

    /** @var array<string, Order> */
    private array $orders;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now(Order::TIMEZONE)->setTime(9, 0));
        $this->profile = $this->createTherapist();

        $milik = fn (array $atribut = []) => array_merge(['therapist_profile_id' => $this->profile->id], $atribut);
        $hariIni = now(Order::TIMEZONE)->toDateString();
        $besok = now(Order::TIMEZONE)->addDay()->toDateString();
        $lusa = now(Order::TIMEZONE)->addDays(2)->toDateString();

        $this->orders = [
            'hariIni' => Order::factory()->confirmed()->create($milik(['booking_date' => $hariIni])),
            'besok' => Order::factory()->confirmed()->create($milik(['booking_date' => $besok])),
            'pending' => Order::factory()->pending()->create($milik(['booking_date' => $lusa])),
            'ditolak' => Order::factory()->cancelledByTherapist()->create($milik(['booking_date' => $hariIni, 'cancellation_reason' => 'Jadwal bentrok mendadak'])),
            'lain' => Order::factory()->pending()->create(['booking_date' => $hariIni]),
        ];
    }

    /** @return array<string, array{string, list<string>}> */
    public static function filterProvider(): array
    {
        return [
            'hari ini' => ['hari-ini', ['hariIni']],
            'besok' => ['besok', ['besok']],
            'belum disetujui' => ['belum-disetujui', ['pending']],
            'ditolak' => ['ditolak', ['ditolak']],
        ];
    }

    /**
     * @param  list<string>  $expected
     */
    #[DataProvider('filterProvider')]
    public function test_filter_hanya_menampilkan_pesanan_yang_sesuai(string $filter, array $expected): void
    {
        $response = $this->actingAs($this->profile->user)
            ->get(route('therapist.orders.index', ['filter' => $filter]))
            ->assertOk()
            ->assertSee(count($expected).' pesanan ditemukan.');

        $section = $this->filterSection($response->getContent());

        foreach ($this->orders as $key => $order) {
            in_array($key, $expected, true)
                ? $this->assertStringContainsString($order->order_number, $section)
                : $this->assertStringNotContainsString($order->order_number, $section);
        }
    }

    public function test_filter_ditolak_menampilkan_alasan(): void
    {
        $this->actingAs($this->profile->user)
            ->get(route('therapist.orders.index', ['filter' => 'ditolak']))
            ->assertSee('Jadwal bentrok mendadak');
    }

    public function test_filter_aktif_ditandai_untuk_pembaca_layar(): void
    {
        $this->actingAs($this->profile->user)
            ->get(route('therapist.orders.index', ['filter' => 'besok']))
            ->assertSee('aria-label="Filter pesanan"', false)
            ->assertSee('aria-current="page" >Besok</a>', false)
            ->assertSee('role="status"', false);
    }

    public function test_tanpa_filter_tidak_ada_bagian_hasil_filter(): void
    {
        $this->actingAs($this->profile->user)
            ->get(route('therapist.orders.index'))
            ->assertOk()
            ->assertDontSee('id="hasil-filter"', false);
    }

    public function test_filter_tidak_valid_ditolak(): void
    {
        $this->actingAs($this->profile->user)
            ->get(route('therapist.orders.index', ['filter' => 'semua']))
            ->assertSessionHasErrors('filter');
    }

    private function filterSection(string $html): string
    {
        $start = strpos($html, 'id="hasil-filter"');
        $this->assertNotFalse($start);

        return substr($html, $start, strpos($html, '</section>', $start) - $start);
    }
}
