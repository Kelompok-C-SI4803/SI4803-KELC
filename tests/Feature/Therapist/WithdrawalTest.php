<?php

namespace Tests\Feature\Therapist;

use App\Models\TherapistProfile;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesTherapist;
use Tests\TestCase;

/**
 * PBI 27 — Tarik saldo terapis.
 */
class WithdrawalTest extends TestCase
{
    use CreatesTherapist;
    use RefreshDatabase;

    private function terapisDenganSaldo(int $saldo, string $status = 'approved'): TherapistProfile
    {
        $profile = $this->createTherapist($status);
        $profile->update(['balance' => $saldo]);

        return $profile;
    }

    private function ajukan(TherapistProfile $profile, int $jumlah = 80000, string $nomor = '081234567890')
    {
        return $this->actingAs($profile->user)->post(route('therapist.withdrawals.store'), [
            'amount' => $jumlah,
            'ewallet_provider' => 'gopay',
            'ewallet_number' => $nomor,
        ]);
    }

    public function test_pengajuan_mengurangi_saldo_dan_membuat_transaksi_settled(): void
    {
        $profile = $this->terapisDenganSaldo(100000);

        $this->ajukan($profile)
            ->assertRedirect(route('therapist.earnings.index'))
            ->assertSessionHas('success');

        $this->assertEquals(20000, (float) $profile->fresh()->balance);
        $this->assertDatabaseHas('transactions', [
            'user_id' => $profile->user_id,
            'type' => 'withdrawal',
            'status' => 'settled',
            'amount' => 80000,
            'payment_method' => 'e_wallet',
            'destination_provider' => 'gopay',
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'withdrawal.requested']);
    }

    public function test_nomor_ewallet_tersimpan_terenkripsi(): void
    {
        $profile = $this->terapisDenganSaldo(100000);

        $this->ajukan($profile);

        $mentah = DB::table('transactions')->where('type', 'withdrawal')->value('destination_account');
        $this->assertNotNull($mentah);
        $this->assertStringNotContainsString('081234567890', $mentah);
        $this->assertSame('081234567890', Transaction::where('type', 'withdrawal')->first()->destination_account);
    }

    public function test_dua_penarikan_80000_dari_saldo_100000_satu_gagal(): void
    {
        $profile = $this->terapisDenganSaldo(100000);

        $this->ajukan($profile)->assertSessionHas('success');
        $this->ajukan($profile)->assertSessionHas('error');

        $this->assertSame(1, Transaction::where('type', 'withdrawal')->count());
        $this->assertEquals(20000, (float) $profile->fresh()->balance);
    }

    public function test_penarikan_melebihi_saldo_ditolak(): void
    {
        $profile = $this->terapisDenganSaldo(50000);

        $this->ajukan($profile, 80000)->assertSessionHas('error');

        $this->assertSame(0, Transaction::where('type', 'withdrawal')->count());
        $this->assertEquals(50000, (float) $profile->fresh()->balance);
    }

    public function test_penarikan_di_bawah_minimum_ditolak(): void
    {
        $profile = $this->terapisDenganSaldo(100000);

        $this->ajukan($profile, 5000)->assertSessionHasErrors('amount');

        $this->assertEquals(100000, (float) $profile->fresh()->balance);
    }

    public function test_nomor_dan_penyedia_ewallet_harus_valid(): void
    {
        $profile = $this->terapisDenganSaldo(100000);

        $this->ajukan($profile, 80000, 'abc')->assertSessionHasErrors('ewallet_number');

        $this->actingAs($profile->user)->post(route('therapist.withdrawals.store'), [
            'amount' => 80000,
            'ewallet_provider' => 'bank-abal-abal',
            'ewallet_number' => '081234567890',
        ])->assertSessionHasErrors('ewallet_provider');

        $this->assertSame(0, Transaction::where('type', 'withdrawal')->count());
    }

    public function test_pelanggan_tidak_boleh_menarik_saldo(): void
    {
        $pelanggan = User::factory()->create(['role' => 'customer']);

        $this->actingAs($pelanggan)->get(route('therapist.withdrawals.create'))->assertForbidden();
    }

    public function test_terapis_belum_approved_diarahkan_ke_halaman_status(): void
    {
        $profile = $this->terapisDenganSaldo(100000, 'pending');

        $this->actingAs($profile->user)->get(route('therapist.withdrawals.create'))
            ->assertRedirect(route('therapist.verification-status'));
    }

    public function test_halaman_tarik_saldo_menampilkan_saldo(): void
    {
        $profile = $this->terapisDenganSaldo(100000);

        $this->actingAs($profile->user)->get(route('therapist.withdrawals.create'))
            ->assertOk()
            ->assertSee('Tarik Saldo')
            ->assertSee('100.000');
    }
}
