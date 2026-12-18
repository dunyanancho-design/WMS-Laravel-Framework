<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductLot extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'lot_number',
        'manufactured_at',
        'received_at',
        'expired_at',
        'unit_cost',
    ];

    protected $casts = [
        'manufactured_at' => 'date',
        'received_at'     => 'date',
        'expired_at'      => 'date',
        'unit_cost'       => 'decimal:2',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(WarehouseStock::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function getAgingDaysAttribute(): int
    {
        if (! $this->received_at) {
            return 0;
        }

        return (int) $this->received_at->diffInDays(now());
    }
}