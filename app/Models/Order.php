<?php

namespace App\Models;

use App\Notifications\NewOrderNotification;
use App\Notifications\OrderRescheduledNotification;
use App\Services\OrderCancellationService;
use App\Support\AuditTrail;
use Carbon\Carbon;
use DomainException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class Order extends Model
{
    use HasFactory;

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
                $order->therapistProfile?->user?->notify(new NewOrderNotification($order));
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

    public function canTransitionTo(string $status): bool
    {
        return in_array($status, self::TRANSITIONS[$this->status] ?? [], true);
    }

    public function confirm(): static
    {
        return $this->transitionTo('confirmed', 'order.confirmed');
    }

    public function markArrived(): static
    {
        return $this->transitionTo('therapist_arrived', 'order.arrived');
    }

    public function start(): static
    {
        return $this->transitionTo('in_progress', 'order.started', ['started_at' => now()]);
    }

    public function finish(): static
    {
        return $this->transitionTo('completed', 'order.completed', ['completed_at' => now()]);
    }

    public function cancel(string $oleh, string $alasan): static
    {
        $status = match ($oleh) {
            'customer' => 'cancelled_by_customer',
            'therapist' => 'cancelled_by_therapist',
            default => throw new InvalidArgumentException('Pembatal harus customer atau therapist.'),
        };

        return DB::transaction(function () use ($status, $alasan) {
            $this->transitionTo($status, 'order.cancelled', ['cancellation_reason' => $alasan]);

            $slot = $this->timeSlot;

            if ($slot?->status === 'booked') {
                $slot->update(['status' => 'available']);
            }

            return $this;
        });
    }

    /** Delegasi ke OrderCancellationService agar tetap kompatibel dengan pemanggil lama. */
    public function cancelByTherapist(string $alasan): static
    {
        app(OrderCancellationService::class)->cancelByTherapist($this, $alasan);

        return $this->refresh();
    }

    /** PBI 21 — Besar potongan poin reward saat terapis batal, dari PlatformSetting (default 10, tidak negatif). */
    public function therapistCancelPointPenalty(): int
    {
        return max(0, (int) PlatformSetting::get('therapist_cancel_penalty_points', self::THERAPIST_CANCEL_POINT_PENALTY));
    }

    /**
     * Kontrak Sprint 3 (PBI 17/18) — pelanggan tidak ada di lokasi. Hanya dari status therapist_arrived.
     */
    public function markNoShow(string $keterangan): static
    {
        if (blank($keterangan)) {
            throw new InvalidArgumentException('Keterangan pelanggan tidak ada di lokasi wajib diisi.');
        }

        return $this->transitionTo('customer_no_show', 'order.no_show', ['cancellation_reason' => $keterangan]);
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

        return $this->status === 'confirmed'
            && $this->booking_date->toDateString() === $sekarang->copy()->setTimezone(self::TIMEZONE)->toDateString();
    }

    /**
     * PBI 16 — Zona pembatalan oleh pelanggan.
     */
    public function cancellationZone(?Carbon $sekarang = null): string
    {
        $sekarang ??= now();

        if (! in_array($this->status, self::CUSTOMER_CANCELLABLE_STATUSES, true)) {
            return 'unavailable';
        }

        if ($sekarang->lessThanOrEqualTo($this->cancellationDeadline())) {
            return 'free';
        }

        if ($sekarang->lessThanOrEqualTo($this->cancellationCutoff())) {
            return 'compensation';
        }

        return 'closed';
    }

    public function canBeCancelledByCustomer(?Carbon $sekarang = null): bool
    {
        return in_array($this->cancellationZone($sekarang), ['free', 'compensation'], true);
    }

    public function cancellationCutoffHours(): int
    {
        $jam = (int) PlatformSetting::get('cancellation_cutoff_hours', self::CANCELLATION_CUTOFF_HOURS);

        return max(0, min($jam, self::CANCELLATION_DEADLINE_HOURS));
    }

    public function cancellationCutoff(): Carbon
    {
        return $this->scheduledStart()->subHours($this->cancellationCutoffHours());
    }

    public function cancellationCompensationPercent(): float
    {
        $persen = (float) PlatformSetting::get('cancellation_compensation_percent', self::CANCELLATION_COMPENSATION_PERCENT);

        return max(0.0, min(100.0, $persen));
    }

    public function cancellationCompensationPercentLabel(): string
    {
        return rtrim(rtrim(number_format($this->cancellationCompensationPercent(), 2, ',', ''), '0'), ',');
    }

    public function cancellationCompensationFor(float|int|string $dp): int
    {
        return (int) round((float) $dp * $this->cancellationCompensationPercent() / 100);
    }

    public function paidDownPaymentAmount(): float
    {
        return (float) $this->transactions()
            ->where('type', 'down_payment')
            ->where('status', 'settled')
            ->sum('amount');
    }

    public function compensationIfCancelledNow(?Carbon $sekarang = null): int
    {
        return $this->cancellationZone($sekarang) === 'compensation'
            ? $this->cancellationCompensationFor($this->paidDownPaymentAmount())
            : 0;
    }

    public function canBeRescheduledByCustomer(?Carbon $sekarang = null): bool
    {
        $sekarang ??= now();

        return in_array($this->status, self::CUSTOMER_CANCELLABLE_STATUSES, true)
            && $sekarang->lessThanOrEqualTo($this->cancellationDeadline());
    }

    public function slotFitsDuration(TimeSlot $slot): bool
    {
        $menit = (int) Carbon::parse($slot->start_time)->diffInMinutes(Carbon::parse($slot->end_time));

        return $menit >= (int) $this->duration_minutes;
    }

    public function rescheduleTo(TimeSlot $slotBaru, ?Carbon $sekarang = null): static
    {
        $sekarang ??= now();

        $jadwalLama = DB::transaction(function () use ($slotBaru, $sekarang) {
            $pesanan = static::query()->lockForUpdate()->findOrFail($this->getKey());

            if (! in_array($pesanan->status, self::CUSTOMER_CANCELLABLE_STATUSES, true)) {
                throw new DomainException('Pesanan dengan status ini tidak dapat dijadwalkan ulang.');
            }

            if (! $pesanan->canBeRescheduledByCustomer($sekarang)) {
                throw new DomainException('Jadwal ulang tidak dapat dilakukan karena jadwal kurang dari 2 hari lagi.');
            }

            if ((int) $pesanan->time_slot_id === (int) $slotBaru->getKey()) {
                throw new DomainException('Pilih slot yang berbeda dari jadwal saat ini.');
            }

            $slots = TimeSlot::query()
                ->whereIn('id', [$pesanan->time_slot_id, $slotBaru->getKey()])
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $lama = $slots->get($pesanan->time_slot_id);
            $baru = $slots->get($slotBaru->getKey());

            if (! $baru || (int) $baru->therapist_profile_id !== (int) $pesanan->therapist_profile_id) {
                throw new DomainException('Slot baru harus milik terapis yang sama dengan pesanan.');
            }

            if (! TimeSlot::bookable()->whereKey($baru->getKey())->exists()) {
                throw new DomainException('Slot baru sudah tidak tersedia. Silakan pilih slot lain.');
            }

            if (! $pesanan->slotFitsDuration($baru)) {
                throw new DomainException('Slot baru terlalu pendek untuk durasi layanan pesanan ini.');
            }

            $jadwalLama = [
                'time_slot_id' => $pesanan->time_slot_id,
                'booking_date' => $pesanan->booking_date->toDateString(),
                'booking_time' => $pesanan->booking_time,
            ];

            if ($lama?->status === 'booked') {
                $lama->update(['status' => 'available']);
            }

            $baru->update(['status' => 'booked']);

            $jadwalBaru = [
                'time_slot_id' => $baru->id,
                'booking_date' => $baru->slot_date->toDateString(),
                'booking_time' => $baru->start_time,
            ];

            $pesanan->update($jadwalBaru);

            AuditTrail::record('order.rescheduled', 'order', $pesanan->id, $jadwalLama, $jadwalBaru);

            return $jadwalLama;
        });

        $this->refresh();

        $this->therapistProfile?->user?->notify(
            new OrderRescheduledNotification($this, $jadwalLama['booking_date'], $jadwalLama['booking_time'])
        );

        return $this;
    }

    public function hasPaidDownPayment(): bool
    {
        return $this->transactions()
            ->where('type', 'down_payment')
            ->where('status', 'settled')
            ->exists();
    }

    public function hasPendingDownPayment(): bool
    {
        return $this->transactions()
            ->where('type', 'down_payment')
            ->where('status', 'pending')
            ->exists();
    }

    public function dpPaymentDeadline(): Carbon
    {
        return $this->created_at->copy()
            ->addMinutes(self::DP_PAYMENT_WINDOW_MINUTES)
            ->setTimezone(self::TIMEZONE);
    }

    public function isDownPaymentExpired(?Carbon $sekarang = null): bool
    {
        $sekarang ??= now();

        return $this->status === 'pending_approval'
            && ! $this->hasPaidDownPayment()
            && $sekarang->greaterThan($this->dpPaymentDeadline());
    }

    /** Delegasi ke OrderCancellationService agar tetap kompatibel dengan pemanggil lama. */
    public function cancelByCustomer(?string $alasan = null, ?Carbon $sekarang = null, bool $kompensasiDisetujui = false): static
    {
        app(OrderCancellationService::class)->cancelByCustomer($this, $alasan, $sekarang, $kompensasiDisetujui);

        return $this->refresh();
    }

    /** Delegasi ke OrderCancellationService agar tetap kompatibel dengan pemanggil lama. */
    public function refundDownPayment(string $catatan = 'Pengembalian DP penuh: pembatalan oleh pelanggan'): void
    {
        app(OrderCancellationService::class)->refundDownPayment($this, $catatan);
    }

    private function transitionTo(string $to, string $action, array $extra = []): static
    {
        DB::transaction(function () use ($to, $action, $extra) {
            $current = static::query()->lockForUpdate()->findOrFail($this->getKey());

            if (! $current->canTransitionTo($to)) {
                throw new DomainException("Pesanan berstatus {$current->status} tidak dapat diubah menjadi {$to}.");
            }

            $from = $current->status;
            $current->update(['status' => $to] + $extra);

            AuditTrail::record($action, 'order', $current->id, ['status' => $from], ['status' => $to] + $extra);
        });

        return $this->refresh();
    }
}
