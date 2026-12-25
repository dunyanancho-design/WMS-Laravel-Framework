<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use RuntimeException;
use Tests\TestCase;

class StockLedgerEnhancementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $staff;
    private Warehouse $warehouse;
    private Location $location;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        // ปรับให้ตรงกับเงื่อนไข Gate manage-users ใน AppServiceProvider ของโปรเจกต์
        Gate::define('manage-users', fn (User $user) => (bool) ($user->is_admin ?? false) || $user->id === $this->admin->id);

        $this->admin = User::factory()->create([
            'is_active' => true,
        ]);

        $this->staff = User::factory()->create([
            'is_active' => true,
        ]);

        $this->warehouse = Warehouse::create([
            'code'      => 'WH-MAIN',
            'name'      => 'คลังหลัก',
            'is_active' => true,
        ]);

        $this->location = Location::create([
            'warehouse_id' => $this->warehouse->id,
            'code'         => 'A-01',
            'name'         => 'ชั้น A-01',
            'is_active'    => true,
        ]);

        $this->product = Product::create([
            'sku'       => 'SKU-001',
            'name'      => 'สินค้าทดสอบ',
            'unit_cost' => 100,
            'is_active' => true,
        ]);
    }

    public function test_authenticated_user_can_view_printable_document(): void
    {
        $service = app(StockService::class);
        $service->adjust([
            'document_no'    => 'GR-202612-0001',
            'type'           => 'in',
            'warehouse_id'   => $this->warehouse->id,
            'location_id'    => $this->location->id,
            'product_id'     => $this->product->id,
            'user_id'        => $this->staff->id,
            'quantity_delta' => 10,
            'unit_cost'      => 100,
        ]);

        $response = $this->actingAs($this->staff)
            ->get(route('movements.document', 'GR-202612-0001'));

        $response->assertOk()
            ->assertSee('GR-202612-0001')
            ->assertSee('SKU-001');
    }

    public function test_printable_document_returns_404_when_not_found(): void
    {
        $this->actingAs($this->staff)
            ->get(route('movements.document', 'NO-SUCH-DOC'))
            ->assertNotFound();
    }

    public function test_adjust_is_idempotent_with_same_key(): void
    {
        $service = app(StockService::class);

        $first = $service->adjust([
            'document_no'     => 'GR-202612-0002',
            'type'            => 'in',
            'warehouse_id'    => $this->warehouse->id,
            'location_id'     => $this->location->id,
            'product_id'      => $this->product->id,
            'user_id'         => $this->staff->id,
            'idempotency_key' => 'test-key-001',
            'quantity_delta'  => 15,
            'unit_cost'       => 100,
        ]);

        $second = $service->adjust([
            'document_no'     => 'GR-202612-0002',
            'type'            => 'in',
            'warehouse_id'    => $this->warehouse->id,
            'location_id'     => $this->location->id,
            'product_id'      => $this->product->id,
            'user_id'         => $this->staff->id,
            'idempotency_key' => 'test-key-001',
            'quantity_delta'  => 15,
            'unit_cost'       => 100,
        ]);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, StockMovement::where('idempotency_key', 'test-key-001')->count());
        $this->assertSame(
            15,
            (int) WarehouseStock::where('warehouse_id', $this->warehouse->id)
                ->where('location_id', $this->location->id)
                ->where('product_id', $this->product->id)
                ->value('quantity')
        );
    }

    public function test_adjust_prevents_negative_stock(): void
    {
        $service = app(StockService::class);

        $this->expectException(RuntimeException::class);

        $service->adjust([
            'document_no'    => 'GI-202612-0001',
            'type'           => 'out',
            'warehouse_id'   => $this->warehouse->id,
            'location_id'    => $this->location->id,
            'product_id'     => $this->product->id,
            'user_id'        => $this->staff->id,
            'quantity_delta' => -5,
            'unit_cost'      => 100,
        ]);
    }

    public function test_non_admin_cannot_reverse_movement(): void
    {
        $movement = app(StockService::class)->adjust([
            'document_no'    => 'GR-202612-0003',
            'type'           => 'in',
            'warehouse_id'   => $this->warehouse->id,
            'location_id'    => $this->location->id,
            'product_id'     => $this->product->id,
            'user_id'        => $this->staff->id,
            'quantity_delta' => 10,
            'unit_cost'      => 100,
        ]);

        $this->actingAs($this->staff)
            ->post(route('admin.movements.reverse', $movement), [
                'reason' => 'ทดลองกลับยอดโดยผู้ใช้ทั่วไป',
            ])
            ->assertForbidden();
    }

    public function test_admin_can_reverse_movement_and_audit_trail_is_preserved(): void
    {
        $movement = app(StockService::class)->adjust([
            'document_no'    => 'GR-202612-0004',
            'type'           => 'in',
            'warehouse_id'   => $this->warehouse->id,
            'location_id'    => $this->location->id,
            'product_id'     => $this->product->id,
            'user_id'        => $this->staff->id,
            'quantity_delta' => 10,
            'unit_cost'      => 100,
        ]);

        $response = $this->actingAs($this->admin)
            ->post(route('admin.movements.reverse', $movement), [
                'reason' => 'คีย์จำนวนรับเข้าผิด',
            ]);

        $response->assertRedirect(route('movements.document', 'REV-GR-202612-0004'));

        $movement->refresh();
        $this->assertNotNull($movement->voided_at);
        $this->assertSame($this->admin->id, (int) $movement->voided_by);
        $this->assertSame('คีย์จำนวนรับเข้าผิด', $movement->void_reason);
        $this->assertNotNull($movement->reversal_movement_id);

        $reversal = StockMovement::findOrFail($movement->reversal_movement_id);
        $this->assertSame('reversal', $reversal->type);
        $this->assertSame(-10, (int) $reversal->quantity_delta);
        $this->assertSame($movement->id, (int) $reversal->reversal_of_id);

        $this->assertSame(
            0,
            (int) WarehouseStock::where('warehouse_id', $this->warehouse->id)
                ->where('location_id', $this->location->id)
                ->where('product_id', $this->product->id)
                ->value('quantity')
        );
    }

    public function test_cannot_reverse_same_movement_twice(): void
    {
        $service = app(StockService::class);
        $movement = $service->adjust([
            'document_no'    => 'GR-202612-0005',
            'type'           => 'in',
            'warehouse_id'   => $this->warehouse->id,
            'location_id'    => $this->location->id,
            'product_id'     => $this->product->id,
            'user_id'        => $this->staff->id,
            'quantity_delta' => 5,
            'unit_cost'      => 100,
        ]);

        $service->reverse($movement, 'ยกเลิกครั้งแรก', $this->admin->id);

        $this->expectException(RuntimeException::class);
        $service->reverse($movement->fresh(), 'ยกเลิกซ้ำ', $this->admin->id);
    }

    public function test_cannot_reverse_inbound_when_stock_already_consumed(): void
    {
        $service = app(StockService::class);

        $inbound = $service->adjust([
            'document_no'    => 'GR-202612-0006',
            'type'           => 'in',
            'warehouse_id'   => $this->warehouse->id,
            'location_id'    => $this->location->id,
            'product_id'     => $this->product->id,
            'user_id'        => $this->staff->id,
            'quantity_delta' => 10,
            'unit_cost'      => 100,
        ]);

        $service->adjust([
            'document_no'    => 'GI-202612-0006',
            'type'           => 'out',
            'warehouse_id'   => $this->warehouse->id,
            'location_id'    => $this->location->id,
            'product_id'     => $this->product->id,
            'user_id'        => $this->staff->id,
            'quantity_delta' => -8,
            'unit_cost'      => 100,
        ]);

        $this->expectException(RuntimeException::class);
        $service->reverse($inbound, 'พยายามยกเลิกใบรับเข้าที่เบิกไปแล้ว', $this->admin->id);
    }
}