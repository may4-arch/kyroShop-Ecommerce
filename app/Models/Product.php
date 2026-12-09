<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['category_id', 'name', 'description', 'price', 'sales_price', 'stock', 'image'])]
class Product extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'products';

    public $timestamps = false;

    /**
     * Get the category that owns the product.
     *
     * @return BelongsTo<CategoriesProduct, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(CategoriesProduct::class, 'category_id');
    }

    /**
     * Get the product voucher rules associated with the product.
     *
     * @return HasMany<ProductVoucher, $this>
     */
    public function productVouchers(): HasMany
    {
        return $this->hasMany(ProductVoucher::class, 'id_product');
    }

    /**
     * Get the order line items for this product.
     *
     * @return HasMany<OrderItem, $this>
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'product_id');
    }

    /**
     * Get the product reviews submitted by customers.
     *
     * @return HasMany<ReviewProduct, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(ReviewProduct::class, 'id_product');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category_id' => 'integer',
            'price' => 'decimal:2',
            'sales_price' => 'decimal:2',
            'stock' => 'integer',
        ];
    }
}
