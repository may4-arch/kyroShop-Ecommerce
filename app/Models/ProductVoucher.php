<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['id_product', 'id_voucher', 'qty_min', 'qty_max', 'total_price'])]
class ProductVoucher extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'product_vouchers';

    public $timestamps = false;

    /**
     * Get the product associated with this voucher rule.
     *
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'id_product');
    }

    /**
     * Get the voucher associated with this product.
     *
     * @return BelongsTo<Voucher, $this>
     */
    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class, 'id_voucher');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id_product' => 'integer',
            'id_voucher' => 'integer',
            'qty_min' => 'integer',
            'qty_max' => 'integer',
            'total_price' => 'decimal:2',
        ];
    }
}
