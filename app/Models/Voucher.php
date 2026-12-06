<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'type', 'type_voucher', 'value', 'min_order', 'quota', 'start_date', 'end_date'])]
class Voucher extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'vouchers';

    public $timestamps = false;

    /**
     * Get the registered product voucher rules for this voucher.
     *
     * @return HasMany<ProductVoucher, $this>
     */
    public function productVouchers(): HasMany
    {
        return $this->hasMany(ProductVoucher::class, 'id_voucher');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'value' => 'decimal:2',
            'min_order' => 'decimal:2',
            'quota' => 'integer',
            'start_date' => 'date:Y-m-d',
            'end_date' => 'date:Y-m-d',
        ];
    }
}
