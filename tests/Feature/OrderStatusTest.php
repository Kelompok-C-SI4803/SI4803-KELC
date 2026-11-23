<?php

namespace Tests\Feature;

use App\Models\Order;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class OrderStatusTest extends TestCase
{
    use RefreshDatabase;

    public static function transisiSah(): array
    {
        return [
            'pending ke confirmed' => ['pending', 'confirm', 'confirmed'],
            'confirmed ke therapist_arrived' => ['confirmed', 'markArrived', 'therapist_arrived'],
            'therapist_arrived ke in_progress' => ['arrived', 'start', 'in_progress'],
            'in_progress ke completed' => ['inProgress', 'finish', 'completed'],
        ];
    }

    #[DataProvider('transisiSah')]
    public function test_setiap_transisi_sah_lolos(string $state, string $method, string $expected): void
    {
        $order = Order::factory()->{$state}()->create();

        $this->assertSame($expected, $order->{$method}()->status);
    }

    public function test_start_mengisi_started_at_dan_finish_mengisi_completed_at(): void
    {
        $order = Order::factory()->arrived()->create();

        $order->start();
        $this->assertNotNull($order->started_at);

        $order->finish();
        $this->assertNotNull($order->completed_at);
    }

    public function test_transisi_loncat_ditolak_dan_status_tidak_berubah(): void
    {
        $order = Order::factory()->pending()->create();

        try {
            $order->finish();
            $this->fail('Transisi loncat seharusnya ditolak.');
        } catch (DomainException) {
            $this->assertSame('pending_approval', $order->fresh()->status);
        }
    }

    public function test_status_akhir_tidak_dapat_diubah_lagi(): void
    {
        $order = Order::factory()->completed()->create();

        $this->expectException(DomainException::class);

        $order->cancel('customer', 'Terlambat');
    }

    public function test_sesi_berjalan_tidak_dapat_dibatalkan(): void
    {
        $order = Order::factory()->inProgress()->create();

        $this->expectException(DomainException::class);

        $order->cancel('customer', 'Mau batal');
    }

    public function test_pembatalan_menyimpan_alasan_dan_membebaskan_slot(): void
    {
        $order = Order::factory()->pending()->create();

        $order->cancel('customer', 'Ada keperluan mendadak');

        $this->assertSame('cancelled_by_customer', $order->status);
        $this->assertSame('Ada keperluan mendadak', $order->cancellation_reason);
        $this->assertSame('available', $order->fresh()->timeSlot->status);
    }

    public function test_pembatalan_oleh_terapis_memakai_status_yang_sesuai(): void
    {
        $order = Order::factory()->pending()->create();

        $order->cancel('therapist', 'Berhalangan hadir');

        $this->assertSame('cancelled_by_therapist', $order->status);
    }

    public function test_pembatal_tidak_dikenal_ditolak(): void
    {
        $order = Order::factory()->pending()->create();

        $this->expectException(InvalidArgumentException::class);

        $order->cancel('admin', 'Tidak valid');
    }

    public function test_setiap_perubahan_status_tercatat_di_audit_log(): void
    {
        $order = Order::factory()->pending()->create();

        $order->confirm();

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'order.confirmed',
            'entity_type' => 'order',
            'entity_id' => $order->id,
        ]);
    }
}
