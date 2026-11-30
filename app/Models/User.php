<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'role',
        'avatar',
        'is_active',
        'password',
        'saved_service_area_id',
        'saved_address',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isTherapist(): bool
    {
        return $this->role === 'therapist';
    }

    public function isCustomer(): bool
    {
        return $this->role === 'customer';
    }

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

    public function therapistProfile(): HasOne
    {
        return $this->hasOne(TherapistProfile::class);
    }

    public function healthRecord(): HasOne
    {
        return $this->hasOne(CustomerHealthRecord::class, 'customer_id');
    }

    public function ordersAsCustomer(): HasMany
    {
        return $this->hasMany(Order::class, 'customer_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'customer_id');
    }
}
