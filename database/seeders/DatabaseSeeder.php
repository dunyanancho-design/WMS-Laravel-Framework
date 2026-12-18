<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Location;
use App\Models\Product;
use App\Models\ProductLot;
use App\Models\Warehouse;
use App\Services\StockService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DatabaseSeeder extends Seeder
{
    public function run(StockService $stockService): void
    {
        // 1. หมวดหมู่สินค้า
        $catSpare = Category::firstOrCreate(
            ['slug' => 'spare-parts'],
            ['name' => 'อะไหล่เครื่องจักร', 'is_active' => true]
        );
        $catConsumable = Category::firstOrCreate(
            ['slug' => 'consumables'],
            ['name' => 'วัสดุสิ้นเปลือง', 'is_active' => true]
        );
        $catChemical = Category::firstOrCreate(
            ['slug' => 'chemicals-lubricants'],
            ['name' => 'สารหล่อลื่น / เคมีภัณฑ์', 'is_active' => true]
        );

        // 2. คลังสินค้าและพิกัดจัดเก็บ (Locations)
        $whMain = Warehouse::firstOrCreate(
            ['code' => 'WH-01'],
            ['name' => 'คลังหลักส่วนกลาง', 'address' => 'อาคาร 1 โซนผลิต', 'is_active' => true]
        );

        $locA01 = Location::firstOrCreate(
            ['code' => 'WH01-A01-S01'],
            ['warehouse_id' => $whMain->id, 'zone' => 'A', 'rack' => '01', 'bin' => 'S01', 'is_active' => true]
        );
        $locA02 = Location::firstOrCreate(
            ['code' => 'WH01-A01-S02'],
            ['warehouse_id' => $whMain->id, 'zone' => 'A', 'rack' => '01', 'bin' => 'S02', 'is_active' => true]
        );
        $locB01 = Location::firstOrCreate(
            ['code' => 'WH01-B02-S01'],
            ['warehouse_id' => $whMain->id, 'zone' => 'B', 'rack' => '02', 'bin' => 'S01', 'is_active' => true]
        );

        // 3. สินค้าตัวอย่าง (คละทั้งแบบคุม Lot/Expiry และแบบทั่วไป + มีรายการใกล้หมด/หมดสต็อก)
        $prodBearing = Product::firstOrCreate(
            ['sku' => 'BRG-6205-2RS'],
            [
                'category_id'         => $catSpare->id,
                'barcode'             => '8850001006205',
                'name'                => 'ตลับลูกปืนเม็ดกลมร่องลึก 6205-2RS',
                'unit'                => 'ตลับ',
                'unit_cost'           => 450.00,
                'low_stock_threshold' => 10,
                'track_lot'           => true,
                'shelf_life_days'     => 730,
                'is_active'           => true,
            ]
        );

        $prodGrease = Product::firstOrCreate(
            ['sku' => 'GRS-EP2-400G'],
            [
                'category_id'         => $catChemical->id,
                'barcode'             => '8850002000400',
                'name'                => 'จาระบีทนความร้อนสูง EP-2 (400g)',
                'unit'                => 'หลอด',
                'unit_cost'           => 280.00,
                'low_stock_threshold' => 8,
                'track_lot'           => true,
                'shelf_life_days'     => 365,
                'is_active'           => true,
            ]
        );

        $prodTape = Product::firstOrCreate(
            ['sku' => 'TPE-PVC-19MM'],
            [
                'category_id'         => $catConsumable->id,
                'barcode'             => '8850003000019',
                'name'                => 'เทปพันสายไฟ PVC 19mm x 20m',
                'unit'                => 'ม้วน',
                'unit_cost'           => 35.00,
                'low_stock_threshold' => 20,
                'track_lot'           => false,
                'shelf_life_days'     => null,
                'is_active'           => true,
            ]
        );

        $prodSensor = Product::firstOrCreate(
            ['sku' => 'SNS-IND-M12'],
            [
                'category_id'         => $catSpare->id,
                'barcode'             => '8850004000012',
                'name'                => 'Proximity Sensor Inductive M12 NPN',
                'unit'                => 'ตัว',
                'unit_cost'           => 1250.00,
                'low_stock_threshold' => 5,
                'track_lot'           => false,
                'shelf_life_days'     => null,
                'is_active'           => true,
            ]
        );

        // 4. ล็อตสินค้า (Product Lots) สำหรับทดสอบ FEFO และ Aging
        $lotBearingOld = ProductLot::firstOrCreate(
            ['product_id' => $prodBearing->id, 'lot_number' => 'LOT-202606-01'],
            [
                'manufactured_at' => Carbon::now()->subMonths(7),
                'received_at'     => Carbon::now()->subMonths(6),
                'expired_at'      => Carbon::now()->addMonths(18),
                'unit_cost'       => 440.00,
            ]
        );

        $lotBearingNew = ProductLot::firstOrCreate(
            ['product_id' => $prodBearing->id, 'lot_number' => 'LOT-202612-02'],
            [
                'manufactured_at' => Carbon::now()->subMonth(),
                'received_at'     => Carbon::now()->subDays(10),
                'expired_at'      => Carbon::now()->addMonths(23),
                'unit_cost'       => 450.00,
            ]
        );

        $lotGreaseExpiring = ProductLot::firstOrCreate(
            ['product_id' => $prodGrease->id, 'lot_number' => 'LOT-GRS-202601'],
            [
                'manufactured_at' => Carbon::now()->subMonths(11),
                'received_at'     => Carbon::now()->subMonths(10),
                'expired_at'      => Carbon::now()->addDays(20), // ใกล้หมดอายุใน 20 วัน
                'unit_cost'       => 280.00,
            ]
        );

        // 5. บันทึกรับเข้า (Inbound) และเบิกออกบางส่วน (Outbound) ผ่าน StockService
        $stockService->adjust([
            'document_no'    => 'GR-202612-0001',
            'type'           => 'in',
            'warehouse_id'   => $whMain->id,
            'location_id'    => $locA01->id,
            'product_id'     => $prodBearing->id,
            'product_lot_id' => $lotBearingOld->id,
            'quantity_delta' => 15,
            'unit_cost'      => 440.00,
            'reference'      => 'PO-2026-101',
            'note'           => 'รับเข้าล็อตเก่า (Aging ~6 เดือน)',
        ]);

        $stockService->adjust([
            'document_no'    => 'GR-202612-0002',
            'type'           => 'in',
            'warehouse_id'   => $whMain->id,
            'location_id'    => $locA02->id,
            'product_id'     => $prodBearing->id,
            'product_lot_id' => $lotBearingNew->id,
            'quantity_delta' => 20,
            'unit_cost'      => 450.00,
            'reference'      => 'PO-2026-118',
            'note'           => 'รับเข้าล็อตใหม่',
        ]);

        $stockService->adjust([
            'document_no'    => 'GR-202612-0003',
            'type'           => 'in',
            'warehouse_id'   => $whMain->id,
            'location_id'    => $locB01->id,
            'product_id'     => $prodGrease->id,
            'product_lot_id' => $lotGreaseExpiring->id,
            'quantity_delta' => 6, // ต่ำกว่า threshold (8) -> ต้องสั่งซื้อเพิ่ม
            'unit_cost'      => 280.00,
            'reference'      => 'PO-2026-085',
            'note'           => 'ล็อตใกล้หมดอายุ ควรเบิกแบบ FEFO ก่อน',
        ]);

        $stockService->adjust([
            'document_no'    => 'GR-202612-0004',
            'type'           => 'in',
            'warehouse_id'   => $whMain->id,
            'location_id'    => $locB01->id,
            'product_id'     => $prodTape->id,
            'product_lot_id' => null,
            'quantity_delta' => 50,
            'unit_cost'      => 35.00,
            'reference'      => 'PO-2026-120',
            'note'           => 'รับเข้าวัสดุสิ้นเปลืองทั่วไป',
        ]);

        // ตัวอย่างเบิกออก 1 รายการ (ตัดจากล็อตเก่า/ใกล้หมดอายุก่อนตาม FEFO)
        $stockService->adjust([
            'document_no'    => 'GI-202612-0001',
            'type'           => 'out',
            'warehouse_id'   => $whMain->id,
            'location_id'    => $locA01->id,
            'product_id'     => $prodBearing->id,
            'product_lot_id' => $lotBearingOld->id,
            'quantity_delta' => -3,
            'unit_cost'      => 440.00,
            'reference'      => 'WO-2026-042',
            'note'           => 'เบิกซ่อมบำรุงสายพานลำเลียง #2',
        ]);

        // หมายเหตุ: $prodSensor ยังไม่ได้รับเข้า (ยอดคงเหลือ = 0) เพื่อทดสอบสถานะ "หมดสต็อก"
    }
}