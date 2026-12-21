<?php

namespace App\Models;

use App\Models\Concerns\HasOrderDownPayment;
use App\Models\Concerns\HasOrderPolicy;
use App\Models\Concerns\HasOrderStateMachine;
use App\Notifications\NewOrderNotification;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    use HasFactory;
    use HasOrderDownPayment;
    use HasOrderPolicy;
    use HasOrderStateMachine;

    public const TRANSITIONS = [
        'pending_approval' => ['confirmed', 'cancelled_by_customer', 'cancelled_by_therapist'],
        'confirmed' => ['therapist_arrived', 'cancelled_by_customer', 'cancelled_by_therapist'],
        'therapist_arrived' => ['in_progress', 'customer_no_show'],
        'in_progress' => ['completed'],
    ];

    // PBI 14: pembatalan pelanggan
    public const TIMEZONE = 'Asia/Jakarta';

    public const CANCELLATION_DEADLINE_HOURS = 48;

    // PBI 16: di bawah batas ini (jam sebelum sesi) pelanggan tidak bisa batal; di atasnya sampai
    // CANCELLATION_DEADLINE_HOURS pembatalan dikenai kompensasi terapis. Keduanya bisa diatur lewat PlatformSetting.
    public const CANCELLATION_CUTOFF_HOURS = 24;

    public const CANCELLATION_COMPENSATION_PERCENT = 50;

    // PBI 21: poin reward yang dipotong saat terapis membatalkan pesanan (bisa diatur lewat PlatformSetting)
    public const THERAPIST_CANCEL_POINT_PENALTY = 10;

    // PBI 12: batas waktu pembayaran DP
    public const DP_PAYMENT_WINDOW_MINUTES = 60;

    public const CUSTOMER_CANCELLABLE_STATUSES = ['pending_approval', 'confirmed'];

    // PBI 18: laporan pelanggan tidak ada paling cepat 15 menit setelah jadwal mulai
    public const NO_SHOW_MINIMUM_WAIT_MINUTES = 15;

    protected $fillable = [
        'order_number',
        'customer_id',
        'therapist_profile_id',
        'service_id',
        'time_slot_id',
        'booking_date',
        'booking_time',
        'duration_minutes',
        'service_address',
        'notes',
        'total_amount',
        'down_payment_amount',
        'remaining_amount',
        'commission_percent',
        'platform_commission',
        'therapist_earning',
        'status',
        'started_at',
        'start_requested_at',
        'end_requested_at',
        'completed_at',
        'completed_automatically',
        'cancellation_reason',
        'driver_tracking_url',
        'no_show_reported_at',
        'no_show_note',
        'no_show_disputed_at',
    ];

    /** PBI 22 — Terapis diberi tahu setiap ada pesanan baru, dari mana pun pesanan dibuat. */
    protected static function booted(): void
    {
        static::created(function (Order $order) {
            if ($order->status === 'pending_approval') {
                $therapistUser = $order->therapistProfile?->user;
                $therapistUser?->notify(new NewOrderNotification($order));
            }
        });
    }

    protected function casts(): array
    {
        return [
            'booking_date' => 'date',
            'duration_minutes' => 'integer',
            'total_amount' => 'decimal:2',
            'down_payment_amount' => 'decimal:2',
            'remaining_amount' => 'decimal:2',
            'platform_commission' => 'decimal:2',
            'therapist_earning' => 'decimal:2',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'start_requested_at' => 'datetime',
            'end_requested_at' => 'datetime',
            'completed_automatically' => 'boolean',
            'no_show_reported_at' => 'datetime',
            'no_show_disputed_at' => 'datetime',
            'notes' => 'encrypted',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function therapistProfile(): BelongsTo
    {
        return $this->belongsTo(TherapistProfile::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function timeSlot(): BelongsTo
    {
        return $this->belongsTo(TimeSlot::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    /**
     * PBI 14 — Waktu mulai sesi. booking_date dan booking_time disimpan sebagai
     * waktu setempat, jadi dibaca sebagai Asia/Jakarta (bukan UTC bawaan aplikasi).
     */
    public function scheduledStart(): Carbon
    {
        return Carbon::parse(
            $this->booking_date->format('Y-m-d').' '.$this->booking_time,
            self::TIMEZONE,
        );
    }

    /** PBI 14 — Batas akhir pembatalan: 48 jam (2 hari) sebelum sesi dimulai. */
    public function cancellationDeadline(): Carbon
    {
        return $this->scheduledStart()->subHours(self::CANCELLATION_DEADLINE_HOURS);
    }

    /** PBI 18 AC1 — Waktu paling awal terapis boleh melapor: 15 menit setelah jadwal mulai. */
    public function noShowReportOpensAt(): Carbon
    {
        return $this->scheduledStart()->addMinutes(self::NO_SHOW_MINIMUM_WAIT_MINUTES);
    }

    /** PBI 18 AC1 — therapist_arrived, belum dilaporkan, belum minta mulai, sudah lewat 15 menit. */
    public function canReportNoShow(?Carbon $sekarang = null): bool
    {
        $sekarang ??= now();

        return $this->status === 'therapist_arrived'
            && $this->no_show_reported_at === null
            && $this->start_requested_at === null
            && $sekarang->greaterThanOrEqualTo($this->noShowReportOpensAt());
    }

    /** PBI 17 AC2 — Laporan belum dibantah pelanggan dan belum diselesaikan scheduler. */
    public function hasPendingNoShowReport(): bool
    {
        return $this->status === 'therapist_arrived'
            && $this->no_show_reported_at !== null
            && $this->no_show_disputed_at === null;
    }

    /** PBI 19 AC1 — Tombol "sudah tiba" hanya untuk pesanan confirmed di hari-H (WIB). */
    public function canBeMarkedArrived(?Carbon $sekarang = null): bool
    {
        $sekarang ??= now();
        $todayWib = $sekarang->copy()->setTimezone(self::TIMEZONE);

        return $this->status === 'confirmed'
            && $this->booking_date->toDateString() === $todayWib->toDateString();
    }
}
