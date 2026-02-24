<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'sku',
        'description',
        'unit_price',
    ];

    protected $casts = [
        'unit_price' => 'decimal:2',
    ];

    // -------------------------------------------------------------------------
    // Query Scopes
    // -------------------------------------------------------------------------

    /** Search items whose name contains the given term (case-insensitive). */
    public function scopeSearch(Builder $query, string $term): Builder
    {
        return $query->where('name', 'like', '%' . $term . '%');
    }

    /** Filter items by minimum unit price. */
    public function scopeMinPrice(Builder $query, float $price): Builder
    {
        return $query->where('unit_price', '>=', $price);
    }

    /** Filter items by maximum unit price. */
    public function scopeMaxPrice(Builder $query, float $price): Builder
    {
        return $query->where('unit_price', '<=', $price);
    }

    /** Filter items by exact SKU. */
    public function scopeOfSku(Builder $query, string $sku): Builder
    {
        return $query->where('sku', $sku);
    }

    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

    public function stocks(): HasMany
    {
        return $this->hasMany(Stock::class);
    }

    public function stockTransfers(): HasMany
    {
        return $this->hasMany(StockTransfer::class);
    }
}
