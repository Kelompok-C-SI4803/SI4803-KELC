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
            default => route('therapists.search'),
        };
    }

    /**
     * Menu navigasi utama pengguna sesuai perannya.
     *
     * @return array<int, array{label: string, route: string}>
     */
    public function navigationLinks(): array
    {
        if ($this->isAdmin()) {
            return [
                ['label' => 'Dasbor Admin', 'route' => 'admin.dashboard'],
            ];
        }

        if ($this->isTherapist()) {
            if ($this->therapistProfile?->status !== 'approved') {
                return [
                    ['label' => 'Status Pendaftaran', 'route' => 'therapist.verification-status'],
                ];
            }

            return [
                ['label' => 'Jadwal Kerja', 'route' => 'terapis.jadwal.index'],
                ['label' => 'Pesanan Masuk', 'route' => 'therapist.orders.index'],
                ['label' => 'Wilayah Layanan', 'route' => 'therapist.areas.edit'],
                ['label' => 'Tarif Layanan', 'route' => 'therapist.pricing.edit'],
                ['label' => 'Pendapatan', 'route' => 'therapist.earnings.index'],
                ['label' => 'Ulasan Saya', 'route' => 'therapist.reviews.index'],
            ];
        }

        return [
            ['label' => 'Cari Terapis', 'route' => 'therapists.search'],
            ['label' => 'Cari Jadwal', 'route' => 'therapists.availability'],
            ['label' => 'Pesanan Saya', 'route' => 'orders.mine'],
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
