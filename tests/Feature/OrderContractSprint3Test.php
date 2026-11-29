<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Order;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class OrderContractSprint3Test extends TestCase
{
    use RefreshDatabase;

    public static function statusBolehDibatalkanTerapis(): array
    {
        return [
            'pending' => ['pending'],
            'confirmed' => ['confirmed'],
        ];
    }

    #[DataProvider('statusBolehDibatalkanTerapis')]
    public function test_cancel_by_therapist_mengubah_status_menyimpan_alasan_dan_melepas_slot(string $state): void
    {
        $order = Order::factory()->{$state}()->create();
        $this->assertSame('booked', $order->timeSlot->status);

        $order->cancelByTherapist('Terapis sakit mendadak');

        $order->refresh();
        $this->assertSame('cancelled_by_therapist', $order->status);
        $this->assertSame('Terapis sakit mendadak', $order->cancellation_reason);
        $this->assertSame('available', $order->timeSlot->fresh()->status);
        $this->assertTrue(AuditLog::where('action', 'order.cancelled')->where('entity_id', $order->id)->exists());
    }

    public function test_cancel_by_therapist_tanpa_alasan_ditolak(): void
    {
        $order = Order::factory()->confirmed()->create();

        try {
            $order->cancelByTherapist('   ');
            $this->fail('Seharusnya melempar InvalidArgumentException.');
        } catch (InvalidArgumentException) {
            // diharapkan
        }

        $this->assertSame('confirmed', $order->fresh()->status);
        $this->assertSame('booked', $order->timeSlot->fresh()->status);
    }

    public static function statusTidakBolehDibatalkanTerapis(): array
    {
        return [
            'therapist_arrived' => ['arrived'],
            'in_progress' => ['inProgress'],
            'completed' => ['completed'],
            'sudah dibatalkan' => ['cancelled'],
        ];
    }

    #[DataProvider('statusTidakBolehDibatalkanTerapis')]
    public function test_cancel_by_therapist_dari_status_lain_ditolak(string $state): void
    {
        $order = Order::factory()->{$state}()->create();
        $statusAwal = $order->status;

        try {
            $order->cancelByTherapist('Alasan uji');
            $this->fail('Seharusnya melempar DomainException.');
        } catch (DomainException) {
            // diharapkan
        }

        $this->assertSame($statusAwal, $order->fresh()->status);
    }

    public function test_mark_no_show_mengubah_status_menyimpan_keterangan_dan_tidak_melepas_slot(): void
    {
        $order = Order::factory()->arrived()->create();

        $order->markNoShow('Pelanggan tidak ada, sudah ditelepon 3 kali');

        $order->refresh();
        $this->assertSame('customer_no_show', $order->status);
        $this->assertSame('Pelanggan tidak ada, sudah ditelepon 3 kali', $order->cancellation_reason);
        $this->assertSame('booked', $order->timeSlot->fresh()->status);
        $this->assertTrue(AuditLog::where('action', 'order.no_show')->where('entity_id', $order->id)->exists());
    }

    public function test_mark_no_show_tanpa_keterangan_ditolak(): void
    {
        $order = Order::factory()->arrived()->create();

        try {
            $order->markNoShow('   ');
            $this->fail('Seharusnya melempar InvalidArgumentException.');
        } catch (InvalidArgumentException) {
            // diharapkan
        }

        $this->assertSame('therapist_arrived', $order->fresh()->status);
    }

    public static function statusSelainTiba(): array
    {
        return [
            'pending' => ['pending'],
            'confirmed' => ['confirmed'],
            'in_progress' => ['inProgress'],
            'completed' => ['completed'],
            'sudah dibatalkan' => ['cancelled'],
        ];
    }

    #[DataProvider('statusSelainTiba')]
    public function test_mark_no_show_hanya_dari_status_therapist_arrived(string $state): void
    {
        $order = Order::factory()->{$state}()->create();
        $statusAwal = $order->status;

        try {
            $order->markNoShow('Pelanggan tidak ada');
            $this->fail('Seharusnya melempar DomainException.');
        } catch (DomainException) {
            // diharapkan
        }

        $this->assertSame($statusAwal, $order->fresh()->status);
    }

    public function test_state_factory_kontrak_sprint_3(): void
    {
        $dibatalkanTerapis = Order::factory()->cancelledByTherapist()->create();
        $noShow = Order::factory()->noShow()->create();

        $this->assertSame('cancelled_by_therapist', $dibatalkanTerapis->status);
        $this->assertSame('customer_no_show', $noShow->status);
        $this->assertNotNull($noShow->cancellation_reason);
    }

    public function test_tabel_transisi_memuat_no_show_dan_pembatalan_terapis(): void
    {
        $this->assertContains('customer_no_show', Order::TRANSITIONS['therapist_arrived']);
        $this->assertContains('cancelled_by_therapist', Order::TRANSITIONS['pending_approval']);
        $this->assertContains('cancelled_by_therapist', Order::TRANSITIONS['confirmed']);
    }
}
