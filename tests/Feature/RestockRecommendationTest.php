<?php

namespace Tests\Feature;

use App\Domain\Procurement\GenerateRestockRecommendations;
use App\Enums\EmployeeRole;
use App\Livewire\Inventory\Index;
use App\Models\Employee;
use App\Models\Supplier;
use App\Models\SupplyItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RestockRecommendationTest extends TestCase
{
    use RefreshDatabase;

    public function test_pack_formula_follows_project_rule(): void
    {
        $service = app(GenerateRestockRecommendations::class);

        // ceil((450 - 120) / 500) = ceil(0.66) = 1
        $this->assertSame(1, $service->recommendedPacks(450, 120, 500));

        // ceil((2000 - 180) / 500) = ceil(3.64) = 4
        $this->assertSame(4, $service->recommendedPacks(2000, 180, 500));

        // Stok sudah mencukupi -> 0, bukan nilai negatif.
        $this->assertSame(0, $service->recommendedPacks(100, 300, 500));
    }

    public function test_generating_recommendations_marks_them_as_baseline(): void
    {
        $supplier = Supplier::factory()->create();

        SupplyItem::query()->create([
            'supplier_id' => $supplier->supplier_id,
            'item_name' => 'Tutup Galon',
            'item_category' => 'TUTUP',
            'pack_size' => 500,
            'stock_qty' => 10,
            'reorder_point' => 100,
            'unit_cost' => 250,
            'is_active' => true,
        ]);

        $result = app(GenerateRestockRecommendations::class)->handle();

        $this->assertCount(1, $result);
        $this->assertSame(GenerateRestockRecommendations::MODEL_VERSION, $result->first()->model_version);
        $this->assertGreaterThan(0, $result->first()->recommended_packs);
    }

    public function test_inventory_page_can_generate_recommendations(): void
    {
        $admin = Employee::factory()->create(['role' => EmployeeRole::ADMIN]);
        User::factory()->create(['employee_id' => $admin->employee_id]);

        $supplier = Supplier::factory()->create();
        SupplyItem::query()->create([
            'supplier_id' => $supplier->supplier_id,
            'item_name' => 'Segel',
            'item_category' => 'SEGEL',
            'pack_size' => 1000,
            'stock_qty' => 5,
            'reorder_point' => 100,
            'unit_cost' => 180,
            'is_active' => true,
        ]);

        $this->actingAs(User::query()->first());

        Livewire::test(Index::class)
            ->call('generateRecommendations')
            ->assertHasNoErrors();
    }
}
