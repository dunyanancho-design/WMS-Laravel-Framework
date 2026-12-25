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
        'idempotency_key',
        'quantity_delta',
        'balance_before',
        'balance_after',
        'unit_cost',
        'reference',
        'note',
        'voided_at',
        'voided_by',
        'void_reason',
        'reversal_of_id',
        'reversal_movement_id',
    ];

    protected $casts = [
        'quantity_delta' => 'integer',
        'balance_before' => 'integer',
        'balance_after'  => 'integer',
        'unit_cost'      => 'decimal:2',
        'voided_at'      => 'datetime',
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

    public function voidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function reversalOf(): BelongsTo
    {
        return $this->belongsTo(StockMovement::class, 'reversal_of_id');
    }

    public function reversalMovement(): BelongsTo
    {
        return $this->belongsTo(StockMovement::class, 'reversal_movement_id');
    }
}