<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['location_id', 'main_branch', 'email', 'phone'])]
class LocationMarket extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'location_market';

    public $timestamps = false;

    /**
     * Get the location (province/city) for this market branch.
     *
     * @return BelongsTo<Location, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'location_id' => 'integer',
            'main_branch' => 'boolean',
        ];
    }
}
