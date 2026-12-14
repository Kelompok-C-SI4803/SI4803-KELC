<?php

namespace App\Models;

use App\Notifications\NewOrderNotification;
use App\Notifications\OrderCancelledNotification;
use App\Notifications\OrderRescheduledNotification;
use App\Services\TherapistWallet;
use App\Support\AuditTrail;
use Carbon\Carbon;
use DomainException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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

    /**
     * PBI 20/21 — terapis membatalkan pesanan: status, alasan wajib, slot dilepas, DP dikembalikan penuh.
     * Poin reward terapis dipotong HANYA bila pesanan sudah confirmed (batal darurat); menolak pesanan
     * pending_approval tidak dipotong. Status dibaca dengan kunci baris di dalam transaksi yang sama,
     * sebelum status diubah.
     */
    public function cancelByTherapist(string $alasan): static
    {
        if (blank($alasan)) {
            throw new InvalidArgumentException('Alasan pembatalan oleh terapis wajib diisi.');
        }

        DB::transaction(function () use ($alasan) {
            $sudahDikonfirmasi = static::query()->lockForUpdate()->findOrFail($this->getKey())->status === 'confirmed';

            $this->cancel('therapist', $alasan);
            $this->refundDownPayment('Pengembalian DP penuh: pembatalan oleh terapis');

            if ($sudahDikonfirmasi) {
                $this->deductRewardPoints();
            }
        });

        return $this;
    }

    /** PBI 21 — Besar potongan poin reward saat terapis batal, dari PlatformSetting (default 10, tidak negatif). */
    public function therapistCancelPointPenalty(): int
    {
        return max(0, (int) PlatformSetting::get('therapist_cancel_penalty_points', self::THERAPIST_CANCEL_POINT_PENALTY));
    }

    /**
     * PBI 21 — Potong poin reward terapis. Baris profil dikunci, poin tidak pernah di bawah 0,
     * dan perubahan dicatat di audit log.
     */
    private function deductRewardPoints(): void
    {
        $potongan = $this->therapistCancelPointPenalty();

        if ($potongan === 0) {
            return;
        }

        $profil = TherapistProfile::query()->lockForUpdate()->find($this->therapist_profile_id);

        if (! $profil) {
            return;
        }

        $lama = (int) $profil->reward_points;
        $baru = max(0, $lama - $potongan);

        $profil->update(['reward_points' => $baru]);

        AuditTrail::record(
            'therapist.reward_points_deducted',
            'therapist_profile',
            $profil->id,
            ['reward_points' => $lama],
            ['reward_points' => $baru, 'deducted' => $lama - $baru, 'order_id' => $this->id],
        );
    }

    /**
     * Kontrak Sprint 3 (PBI 17/18) — pelanggan tidak ada di lokasi. Hanya dari status therapist_arrived.
     * Keterangan disimpan di cancellation_reason; slot tidak dilepas karena jadwalnya sudah terpakai.
     * Kompensasi (PBI 17) dan batas waktu laporan 15 menit (PBI 18) bukan bagian kontrak ini.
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
     * PBI 16 — Zona pembatalan oleh pelanggan:
     * free = sampai 48 jam sebelum sesi (DP dikembalikan penuh),
     * compensation = antara 48 dan 24 jam (sebagian DP menjadi kompensasi terapis),
     * closed = kurang dari 24 jam (tidak bisa batal), unavailable = status pesanan tidak bisa dibatalkan.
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

    /** PBI 16 — Batas tutup pembatalan (jam sebelum sesi), dari PlatformSetting; tidak pernah melewati batas bebas 48 jam. */
    public function cancellationCutoffHours(): int
    {
        $jam = (int) PlatformSetting::get('cancellation_cutoff_hours', self::CANCELLATION_CUTOFF_HOURS);

        return max(0, min($jam, self::CANCELLATION_DEADLINE_HOURS));
    }

    public function cancellationCutoff(): Carbon
    {
        return $this->scheduledStart()->subHours($this->cancellationCutoffHours());
    }

    /** PBI 16 — Persentase DP yang menjadi kompensasi terapis (0-100), dari PlatformSetting. */
    public function cancellationCompensationPercent(): float
    {
        $persen = (float) PlatformSetting::get('cancellation_compensation_percent', self::CANCELLATION_COMPENSATION_PERCENT);

        return max(0.0, min(100.0, $persen));
    }

    public function cancellationCompensationPercentLabel(): string
    {
        return rtrim(rtrim(number_format($this->cancellationCompensationPercent(), 2, ',', ''), '0'), ',');
    }

    /** PBI 16 — Bagian DP (rupiah, dibulatkan) yang menjadi kompensasi terapis. */
    public function cancellationCompensationFor(float|int|string $dp): int
    {
        return (int) round((float) $dp * $this->cancellationCompensationPercent() / 100);
    }

    /** PBI 16 — Total DP yang sudah dibayar (transaksi down_payment settled). */
    public function paidDownPaymentAmount(): float
    {
        return (float) $this->transactions()
            ->where('type', 'down_payment')
            ->where('status', 'settled')
            ->sum('amount');
    }

    /** PBI 16 — Kompensasi yang akan dikenakan bila pelanggan membatalkan sekarang (0 di luar zona kompensasi). */
    public function compensationIfCancelledNow(?Carbon $sekarang = null): int
    {
        return $this->cancellationZone($sekarang) === 'compensation'
            ? $this->cancellationCompensationFor($this->paidDownPaymentAmount())
            : 0;
    }

    /**
     * PBI 15 — Jadwal ulang hanya untuk pesanan pending_approval/confirmed, paling lambat sampai batas
     * 2 hari sebelum jadwal lama (cancellationDeadline). Sengaja tidak memakai canBeCancelledByCustomer()
     * karena aturan pembatalan akan berubah di PBI 16, sedangkan aturan jadwal ulang tetap.
     */
    public function canBeRescheduledByCustomer(?Carbon $sekarang = null): bool
    {
        $sekarang ??= now();

        return in_array($this->status, self::CUSTOMER_CANCELLABLE_STATUSES, true)
            && $sekarang->lessThanOrEqualTo($this->cancellationDeadline());
    }

    /** PBI 15 — Slot cukup panjang untuk durasi layanan pesanan ini. */
    public function slotFitsDuration(TimeSlot $slot): bool
    {
        $menit = (int) Carbon::parse($slot->start_time)->diffInMinutes(Carbon::parse($slot->end_time));

        return $menit >= (int) $this->duration_minutes;
    }

    /**
     * PBI 15 — Pindahkan pesanan ke slot baru milik terapis yang sama. Slot lama dilepas, slot baru dikunci,
     * jadwal pesanan diperbarui, dan audit log dicatat dalam satu transaksi. DP tidak disentuh.
     * Notifikasi ke terapis dikirim setelah commit.
     */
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

            // Kunci slot lama dan baru berurutan menurut id supaya dua permintaan bersamaan tidak saling menunggu.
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

        // PBI 22 — dikirim setelah commit agar tidak ada notifikasi untuk jadwal ulang yang gagal.
        $this->therapistProfile?->user?->notify(
            new OrderRescheduledNotification($this, $jadwalLama['booking_date'], $jadwalLama['booking_time'])
        );

        return $this;
    }

    /** PBI 12 — DP sudah dibayar (transaksi down_payment berstatus settled). */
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

    /** PBI 12 — Batas bayar DP: 60 menit sejak pesanan dibuat (ditampilkan dalam WIB). */
    public function dpPaymentDeadline(): Carbon
    {
        return $this->created_at->copy()
            ->addMinutes(self::DP_PAYMENT_WINDOW_MINUTES)
            ->setTimezone(self::TIMEZONE);
    }

    /** PBI 12 — DP belum dibayar dan batas waktunya sudah lewat. */
    public function isDownPaymentExpired(?Carbon $sekarang = null): bool
    {
        $sekarang ??= now();

        return $this->status === 'pending_approval'
            && ! $this->hasPaidDownPayment()
            && $sekarang->greaterThan($this->dpPaymentDeadline());
    }

    /**
     * PBI 14/16 — Pembatalan oleh pelanggan: cek zona pembatalan, ubah status, bebaskan slot, lalu bagi DP
     * (refund penuh di zona bebas; sebagian menjadi kompensasi terapis di zona kompensasi).
     * Semuanya dalam satu transaksi. Di zona kompensasi pelanggan wajib menyetujui kompensasinya.
     */
    public function cancelByCustomer(?string $alasan = null, ?Carbon $sekarang = null, bool $kompensasiDisetujui = false): static
    {
        $zona = $this->cancellationZone($sekarang);

        if ($zona === 'unavailable') {
            throw new DomainException('Pesanan dengan status ini tidak dapat dibatalkan oleh pelanggan.');
        }

        if ($zona === 'closed') {
            throw new DomainException(
                'Pesanan tidak dapat dibatalkan karena jadwal kurang dari '.$this->cancellationCutoffHours().' jam lagi.'
            );
        }

        if ($zona === 'compensation' && ! $kompensasiDisetujui
            && $this->cancellationCompensationFor($this->paidDownPaymentAmount()) > 0) {
            throw new DomainException('Pembatalan ini dikenai kompensasi untuk terapis. Centang persetujuan kompensasi untuk melanjutkan.');
        }

        DB::transaction(function () use ($alasan, $zona) {
            $this->cancel('customer', filled($alasan) ? $alasan : 'Dibatalkan oleh pelanggan');

            if ($zona === 'compensation') {
                $this->refundDownPaymentWithCompensation();
            } else {
                $this->refundDownPayment();
            }
        });

        // PBI 22 — dikirim setelah commit agar tidak ada notifikasi untuk pembatalan yang gagal.
        $this->therapistProfile?->user?->notify(new OrderCancelledNotification($this));

        return $this;
    }

    /** DP yang sudah lunas dikembalikan penuh; DP asli ditandai refunded. */
    public function refundDownPayment(string $catatan = 'Pengembalian DP penuh: pembatalan oleh pelanggan'): void
    {
        $uangMuka = $this->transactions()
            ->where('type', 'down_payment')
            ->where('status', 'settled')
            ->lockForUpdate()
            ->get();

        foreach ($uangMuka as $dp) {
            $refund = Transaction::create([
                'transaction_number' => 'REF-'.now()->format('YmdHis').'-'.Str::upper(Str::random(6)),
                'order_id' => $this->id,
                'user_id' => $dp->user_id,
                'type' => 'refund',
                'amount' => $dp->amount,
                'payment_method' => $dp->payment_method,
                'status' => 'settled',
                'settled_at' => now(),
                'notes' => $catatan,
            ]);

            $dp->update(['status' => 'refunded']);

            AuditTrail::record(
                'order.refunded',
                'order',
                $this->id,
                ['dp_status' => 'settled'],
                ['dp_status' => 'refunded', 'refund_transaction_id' => $refund->id, 'amount' => $refund->amount],
            );
        }
    }

    /**
     * PBI 16 — DP yang sudah lunas dibagi: sebagian menjadi kompensasi terapis (TherapistWallet) dan
     * sisanya dikembalikan ke pelanggan. DP asli ditandai refunded.
     */
    private function refundDownPaymentWithCompensation(): void
    {
        $uangMuka = $this->transactions()
            ->where('type', 'down_payment')
            ->where('status', 'settled')
            ->lockForUpdate()
            ->get();

        foreach ($uangMuka as $dp) {
            $kompensasi = $this->cancellationCompensationFor($dp->amount);
            $sisa = (float) $dp->amount - $kompensasi;

            if ($kompensasi > 0) {
                TherapistWallet::credit(
                    $this->therapistProfile,
                    $kompensasi,
                    'cancellation_compensation',
                    [
                        'order' => $this,
                        'notes' => 'Kompensasi pembatalan mendadak oleh pelanggan ('.$this->cancellationCompensationPercentLabel().'% dari DP)',
                    ],
                );
            }

            $refund = null;

            if ($sisa > 0) {
                $refund = Transaction::create([
                    'transaction_number' => 'REF-'.now()->format('YmdHis').'-'.Str::upper(Str::random(6)),
                    'order_id' => $this->id,
                    'user_id' => $dp->user_id,
                    'type' => 'refund',
                    'amount' => $sisa,
                    'payment_method' => $dp->payment_method,
                    'status' => 'settled',
                    'settled_at' => now(),
                    'notes' => $kompensasi > 0
                        ? 'Pengembalian sisa DP setelah kompensasi terapis: pembatalan mendadak oleh pelanggan'
                        : 'Pengembalian DP penuh: pembatalan oleh pelanggan',
                ]);
            }

            $dp->update(['status' => 'refunded']);

            AuditTrail::record(
                'order.refunded',
                'order',
                $this->id,
                ['dp_status' => 'settled'],
                [
                    'dp_status' => 'refunded',
                    'refund_transaction_id' => $refund?->id,
                    'amount' => $sisa,
                    'compensation' => $kompensasi,
                ],
            );
        }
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
