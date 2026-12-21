<?php

namespace App\Models\Concerns;

trait HasUserPresentation
{
    /**
     * Halaman awal pengguna setelah masuk, sesuai perannya.
     */
    public function homeUrl(): string
    {
        return match ($this->role) {
            'admin' => route('admin.dashboard'),
            'therapist' => route('terapis.jadwal.index'),
            default => route('therapists.availability'),
        };
    }

    /**
     * Menu navigasi utama pengguna sesuai perannya.
     * 'match' = pola nama rute yang menandai menu aktif (opsional; default sama dengan 'route').
     *
     * @return array<int, array{label: string, route: string, match?: array<int, string>}>
     */
    public function navigationLinks(): array
    {
        if ($this->isAdmin()) {
            return [
                ['label' => 'Dasbor Admin', 'route' => 'admin.dashboard'],
                ['label' => 'Katalog Layanan', 'route' => 'admin.services.index', 'match' => ['admin.services.*']],
                ['label' => 'Komisi', 'route' => 'admin.commission.edit', 'match' => ['admin.commission.*']],
                ['label' => 'Riwayat Konfigurasi', 'route' => 'admin.history'],
                ['label' => 'Verifikasi Terapis', 'route' => 'admin.therapists.verification', 'match' => ['admin.therapists.*']],
                ['label' => 'Laporan Transaksi', 'route' => 'admin.transactions.index', 'match' => ['admin.transactions.*']],
                ['label' => 'Pengguna', 'route' => 'admin.users.index', 'match' => ['admin.users.*']],
                ['label' => 'Moderasi Ulasan', 'route' => 'admin.reviews.index', 'match' => ['admin.reviews.*']],
                ['label' => 'Log Audit', 'route' => 'admin.audit-log.index', 'match' => ['admin.audit-log.*']],
            ];
        }

        if ($this->isTherapist()) {
            if ($this->therapistProfile?->status !== 'approved') {
                return [
                    ['label' => 'Status Pendaftaran', 'route' => 'therapist.verification-status'],
                ];
            }

            return [
                ['label' => 'Jadwal Kerja', 'route' => 'terapis.jadwal.index', 'match' => ['terapis.jadwal.*']],
                ['label' => 'Pesanan Masuk', 'route' => 'therapist.orders.index', 'match' => ['therapist.orders.*']],
                ['label' => 'Wilayah Layanan', 'route' => 'therapist.areas.edit', 'match' => ['therapist.areas.*']],
                ['label' => 'Tarif Layanan', 'route' => 'therapist.pricing.edit', 'match' => ['therapist.pricing.*']],
                ['label' => 'Pendapatan', 'route' => 'therapist.earnings.index', 'match' => ['therapist.earnings.*', 'therapist.withdrawals.*']],
                ['label' => 'Ulasan Saya', 'route' => 'therapist.reviews.index', 'match' => ['therapist.reviews.*']],
            ];
        }

        return [
            ['label' => 'Cari Jadwal', 'route' => 'therapists.availability'],
            ['label' => 'Cari Terapis', 'route' => 'therapists.search', 'match' => ['therapists.search', 'therapists.show']],
            ['label' => 'Pesanan Saya', 'route' => 'orders.mine', 'match' => [
                'orders.mine', 'orders.show', 'orders.cancel', 'orders.down-payment.*', 'orders.settlement.*',
                'orders.confirm-*', 'orders.reschedule.*', 'reviews.*',
            ]],
        ];
    }

    public function getAvatarUrlAttribute(): string
    {
        if ($this->avatar) {
            return asset('storage/'.$this->avatar);
        }

        return 'https://ui-avatars.com/api/?name='.urlencode($this->name).'&background=1d4ed8&color=ffffff&bold=true';
    }
}
