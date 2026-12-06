<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'order_id',
    'transaction_id',
    'payment_type',
    'gross_amount',
    'transaction_status',
    'fraud_status',
    'raw_response',
    'created_at',
])]
class Payment extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'payments';

    public $timestamps = false;

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'order_id' => 'integer',
            'gross_amount' => 'decimal:2',
            'raw_response' => 'array',
            'created_at' => 'datetime',
        ];
    }
}
