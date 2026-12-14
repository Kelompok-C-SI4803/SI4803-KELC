<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    use BelongsToOrder;
    use HasFactory;

    protected $fillable = [
        'transaction_number',
        'order_id',
        'user_id',
        'type',
        'amount',
        'payment_method',
        'status',
        'payment_reference',
        'settled_at',
        'notes',
        'destination_provider',
        'destination_account',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'settled_at' => 'datetime',
            'destination_account' => 'encrypted',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @param  array<string, string>  $types
     * @param  array<string, string>  $statuses
     * @return list<string|null>
     */
    public function toReportRow(array $types, array $statuses): array
    {
        return [
            $this->transaction_number,
            $this->created_at?->format('Y-m-d H:i'),
            $this->order?->order_number ?? '-',
            $this->user?->name ?? '-',
            $types[$this->type] ?? $this->type,
            $this->payment_method,
            $statuses[$this->status] ?? $this->status,
            number_format((float) $this->amount, 2, '.', ''),
        ];
    }
}
