<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    use HasFactory;

    protected $fillable = [
        'document_no',
        'type',
        'warehouse_id',
        'location_id',
        'product_id',
        'product_lot_id',
        'user_id',
        'quantity_delta',
        'balance_before',
        'balance_after',
        'unit_cost',
        'reference',
        'note',
    ];

    protected $casts = [
        'quantity_delta' => 'integer',
        'balance_before' => 'integer',
        'balance_after'  => 'integer',
        'unit_cost'      => 'decimal:2',
    ];

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function lot(): BelongsTo
    {
        return $this->belongsTo(ProductLot::class, 'product_lot_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}