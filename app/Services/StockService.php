<?php

namespace App\Services;

use App\Models\StockMovement;
use App\Models\WarehouseStock;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class StockService
{
    public function adjust(array $data): StockMovement
    {
        return DB::transaction(function () use ($data) {
            $warehouseId = $data['warehouse_id'];
            $locationId  = $data['location_id'] ?? null;
            $productId   = $data['product_id'];
            $lotId       = $data['product_lot_id'] ?? null;

            $query = WarehouseStock::query()
                ->where('warehouse_id', $warehouseId)
                ->where('product_id', $productId);

            is_null($locationId)
                ? $query->whereNull('location_id')
                : $query->where('location_id', $locationId);

            is_null($lotId)
                ? $query->whereNull('product_lot_id')
                : $query->where('product_lot_id', $lotId);

            $stock = $query->lockForUpdate()->first();

            if (! $stock) {
                $stock = WarehouseStock::create([
                    'warehouse_id'   => $warehouseId,
                    'location_id'    => $locationId,
                    'product_id'     => $productId,
                    'product_lot_id' => $lotId,
                    'quantity'       => 0,
                ]);

                $stock = WarehouseStock::whereKey($stock->id)->lockForUpdate()->first();
            }

            $before = (int) $stock->quantity;
            $delta  = (int) $data['quantity_delta'];
            $after  = $before + $delta;

            if ($after < 0) {
                throw new RuntimeException('สต็อกไม่เพียงพอสำหรับการเบิกออก');
            }

            $stock->update(['quantity' => $after]);

            return StockMovement::create([
                'document_no'    => $data['document_no'],
                'type'           => $data['type'],
                'warehouse_id'   => $warehouseId,
                'location_id'    => $locationId,
                'product_id'     => $productId,
                'product_lot_id' => $lotId,
                'user_id'        => $data['user_id'] ?? null,
                'quantity_delta' => $delta,
                'balance_before' => $before,
                'balance_after'  => $after,
                'unit_cost'      => $data['unit_cost'] ?? 0,
                'reference'      => $data['reference'] ?? null,
                'note'           => $data['note'] ?? null,
            ]);
        });
    }
}