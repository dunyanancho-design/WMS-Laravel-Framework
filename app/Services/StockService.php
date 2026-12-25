<?php

namespace App\Services;

use App\Models\StockMovement;
use App\Models\WarehouseStock;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class StockService
{
    public function adjust(array $data): StockMovement
    {
        return DB::transaction(function () use ($data) {
            $idempotencyKey = $data['idempotency_key'] ?? null;

            if ($idempotencyKey) {
                $existing = StockMovement::query()
                    ->where('idempotency_key', $idempotencyKey)
                    ->first();

                if ($existing) {
                    return $existing;
                }
            }

            $warehouseId = (int) $data['warehouse_id'];
            $locationId  = isset($data['location_id']) ? (int) $data['location_id'] : null;
            $productId   = (int) $data['product_id'];
            $lotId       = isset($data['product_lot_id']) ? (int) $data['product_lot_id'] : null;

            $stock = $this->findAndLockStock($warehouseId, $locationId, $productId, $lotId);

            if (! $stock) {
                try {
                    $stock = WarehouseStock::create([
                        'warehouse_id'   => $warehouseId,
                        'location_id'    => $locationId,
                        'product_id'     => $productId,
                        'product_lot_id' => $lotId,
                        'quantity'       => 0,
                    ]);
                } catch (QueryException) {
                    // เผื่ออีก transaction เพิ่งสร้างแถวเดียวกันระหว่างรอ
                }

                $stock = $this->findAndLockStock($warehouseId, $locationId, $productId, $lotId);
            }

            if (! $stock) {
                throw new RuntimeException('ไม่สามารถล็อกข้อมูลสต็อกเพื่ออัปเดตได้');
            }

            $before = (int) $stock->quantity;
            $delta  = (int) $data['quantity_delta'];
            $after  = $before + $delta;

            if ($after < 0) {
                throw new RuntimeException('สต็อกไม่เพียงพอสำหรับการเบิกออก');
            }

            $stock->update(['quantity' => $after]);

            try {
                return StockMovement::create([
                    'document_no'     => $data['document_no'],
                    'type'            => $data['type'],
                    'warehouse_id'    => $warehouseId,
                    'location_id'     => $locationId,
                    'product_id'      => $productId,
                    'product_lot_id'  => $lotId,
                    'user_id'         => $data['user_id'] ?? auth()->id(),
                    'idempotency_key' => $idempotencyKey,
                    'quantity_delta'  => $delta,
                    'balance_before'  => $before,
                    'balance_after'   => $after,
                    'unit_cost'       => $data['unit_cost'] ?? 0,
                    'reference'       => $data['reference'] ?? null,
                    'note'            => $data['note'] ?? null,
                ]);
            } catch (QueryException $e) {
                if ($idempotencyKey) {
                    $existing = StockMovement::query()
                        ->where('idempotency_key', $idempotencyKey)
                        ->first();

                    if ($existing) {
                        return $existing;
                    }
                }

                throw $e;
            }
        });
    }

    public function reverse(StockMovement $movement, string $reason, int $adminId): StockMovement
    {
        return DB::transaction(function () use ($movement, $reason, $adminId) {
            $lockedMovement = StockMovement::query()
                ->whereKey($movement->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedMovement->reversal_of_id !== null || $lockedMovement->type === 'reversal') {
                throw new RuntimeException('ไม่สามารถกลับยอดรายการที่เป็นใบกลับยอดอยู่แล้วได้');
            }

            if ($lockedMovement->voided_at !== null || $lockedMovement->reversal_movement_id !== null) {
                throw new RuntimeException('รายการนี้ถูกยกเลิกไปแล้ว');
            }

            if (in_array($lockedMovement->type, ['transfer_in', 'transfer_out'], true)) {
                throw new RuntimeException('รายการโอนย้ายต้องกลับยอดทั้งคู่ตามเลขที่เอกสาร ไม่รองรับการกลับยอดทีละแถว');
            }

            $reverseDelta = -((int) $lockedMovement->quantity_delta);
            $idempotencyKey = 'reverse:movement:' . $lockedMovement->id;

            $reversalMovement = $this->adjust([
                'document_no'     => 'REV-' . $lockedMovement->document_no,
                'type'            => 'reversal',
                'warehouse_id'    => $lockedMovement->warehouse_id,
                'location_id'     => $lockedMovement->location_id,
                'product_id'      => $lockedMovement->product_id,
                'product_lot_id'  => $lockedMovement->product_lot_id,
                'user_id'         => $adminId,
                'idempotency_key' => $idempotencyKey,
                'quantity_delta'  => $reverseDelta,
                'unit_cost'       => $lockedMovement->unit_cost,
                'reference'       => $lockedMovement->document_no,
                'note'            => 'กลับยอดรายการ #' . $lockedMovement->id . ': ' . $reason,
            ]);

            $reversalMovement->update([
                'reversal_of_id' => $lockedMovement->id,
            ]);

            $lockedMovement->update([
                'voided_at'            => now(),
                'voided_by'            => $adminId,
                'void_reason'          => $reason,
                'reversal_movement_id' => $reversalMovement->id,
            ]);

            return $reversalMovement->fresh();
        });
    }

    private function findAndLockStock(
        int $warehouseId,
        ?int $locationId,
        int $productId,
        ?int $lotId
    ): ?WarehouseStock {
        $query = WarehouseStock::query()
            ->where('warehouse_id', $warehouseId)
            ->where('product_id', $productId);

        is_null($locationId)
            ? $query->whereNull('location_id')
            : $query->where('location_id', $locationId);

        is_null($lotId)
            ? $query->whereNull('product_lot_id')
            : $query->where('product_lot_id', $lotId);

        return $query->orderBy('id')->lockForUpdate()->first();
    }
}