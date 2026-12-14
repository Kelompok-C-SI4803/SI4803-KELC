<?php

namespace App\Models\Concerns;

use App\Models\Order;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToOrder
{
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
