<?php

namespace Tests\Feature\Therapist;

use App\Models\Order;
use App\Models\Review;
use App\Models\TherapistProfile;
use App\Models\Transaction;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\CreatesTherapist;
use Tests\TestCase;

/**
 * PBI 32 AC3 — Setiap halaman portal terapis: kontrol berlabel, satu h1, gambar ber-alt,
 * dan pesan status memakai role="status"/role="alert".
 */
class TherapistPageAccessibilityTest extends TestCase
{
    use CreatesTherapist;
    use RefreshDatabase;

    private TherapistProfile $profile;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now(Order::TIMEZONE)->setTime(9, 0));
        $this->profile = $this->createTherapist();
        $this->profile->update(['balance' => 250000]);
        $milik = ['therapist_profile_id' => $this->profile->id];

        // Data di setiap bagian halaman supaya semua kontrol ikut dirender.
        Order::factory()->pending()->dpPaid()->create($milik);
        Order::factory()->confirmed()->create([...$milik, 'booking_date' => now(Order::TIMEZONE)->toDateString()]);
        Order::factory()->inProgress()->create($milik);
        $selesai = Order::factory()->completed()->create([...$milik, 'completed_at' => now()]);
        Review::factory()->create([
            'order_id' => $selesai->id,
            'customer_id' => $selesai->customer_id,
            'therapist_profile_id' => $this->profile->id,
        ]);
        Transaction::create([
            'transaction_number' => 'WDR-TEST-1',
            'user_id' => $this->profile->user_id,
            'type' => 'withdrawal',
            'amount' => 50000,
            'payment_method' => 'e_wallet',
            'status' => 'settled',
        ]);
    }

    /** @return array<string, array{string, string}> route name dan label kontrol utama */
    public static function pages(): array
    {
        return [
            'jadwal' => ['terapis.jadwal.index', 'Jadwal'],
            'pesanan' => ['therapist.orders.index', 'Alasan penolakan'],
            'pendapatan' => ['therapist.earnings.index', 'Saring per bulan'],
            'tarik saldo' => ['therapist.withdrawals.create', 'Nomor e-wallet'],
            'ulasan' => ['therapist.reviews.index', 'Ulasan'],
            'wilayah' => ['therapist.areas.edit', 'Wilayah'],
            'tarif' => ['therapist.pricing.edit', 'Tarif'],
            'notifikasi' => ['therapist.notifications.index', 'Notifikasi'],
        ];
    }

    #[DataProvider('pages')]
    public function test_halaman_terapis_ramah_pembaca_layar(string $route, string $mainLabel): void
    {
        $html = $this->actingAs($this->profile->user)
            ->get(route($route))
            ->assertOk()
            ->assertSee($mainLabel)
            ->getContent();

        $xpath = $this->xpath($html);

        $this->assertSame([], $this->unlabelledControls($xpath), 'Kontrol tanpa label untuk pembaca layar');
        $this->assertSame([], $this->unnamedLinksAndButtons($xpath), 'Tautan/tombol tanpa nama');
        $this->assertSame(0, $xpath->query('//img[not(@alt)]')->length, 'Gambar tanpa alt');
        $this->assertSame(1, $xpath->query('//h1')->length, 'Halaman harus punya tepat satu h1');
        $this->assertSame(1, $xpath->query('//main')->length, 'Halaman harus punya tepat satu landmark main');
    }

    public function test_pesan_sukses_memakai_role_status_dan_galat_role_alert(): void
    {
        $this->actingAs($this->profile->user)
            ->withSession(['success' => 'Tersimpan.'])
            ->get(route('therapist.orders.index'))
            ->assertSee('<div class="alert alert-success" role="status">', false);

        $this->actingAs($this->profile->user)
            ->withSession(['error' => 'Gagal.'])
            ->get(route('therapist.orders.index'))
            ->assertSee('<div class="alert alert-danger" role="alert">', false);
    }

    private function xpath(string $html): DOMXPath
    {
        $dom = new DOMDocument;
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">'.$html);
        libxml_clear_errors();

        return new DOMXPath($dom);
    }

    /** @return list<string> */
    private function unlabelledControls(DOMXPath $xpath): array
    {
        $missing = [];
        $controls = $xpath->query('//input[not(@type="hidden") and not(@type="submit") and not(@type="button")] | //select | //textarea');

        foreach ($controls as $control) {
            /** @var DOMElement $control */
            $id = $control->getAttribute('id');
            $labelled = trim($control->getAttribute('aria-label')) !== ''
                || trim($control->getAttribute('aria-labelledby')) !== ''
                || $xpath->query('ancestor::label', $control)->length > 0
                || ($id !== '' && $xpath->query("//label[@for='{$id}']")->length > 0);

            if (! $labelled) {
                $missing[] = $control->ownerDocument->saveHTML($control);
            }
        }

        return $missing;
    }

    /** @return list<string> */
    private function unnamedLinksAndButtons(DOMXPath $xpath): array
    {
        $missing = [];

        foreach ($xpath->query('//a[@href] | //button') as $element) {
            /** @var DOMElement $element */
            $name = trim($element->getAttribute('aria-label').' '.$element->textContent);
            $imgAlt = $xpath->query('.//img[@alt!=""]', $element)->length > 0;

            if ($name === '' && ! $imgAlt) {
                $missing[] = $element->ownerDocument->saveHTML($element);
            }
        }

        return $missing;
    }
}
