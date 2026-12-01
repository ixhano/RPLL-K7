<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id('po_id');
            $table->string('po_no', 30)->unique();
            $table->foreignId('supplier_id')
                ->constrained('suppliers', 'supplier_id')
                ->restrictOnDelete();
            $table->foreignId('created_by_employee_id')
                ->constrained('employees', 'employee_id')
                ->restrictOnDelete();
            $table->date('po_date');
            $table->date('expected_date')->nullable();
            $table->string('po_status', 30)->default('DRAFT');
            $table->dateTime('received_date')->nullable();
            $table->decimal('total_amount', 14, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['po_date', 'po_status']);
        });

        Schema::create('po_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('po_id')
                ->constrained('purchase_orders', 'po_id')
                ->cascadeOnDelete();
            $table->foreignId('item_id')
                ->constrained('supply_items', 'item_id')
                ->restrictOnDelete();
            $table->unsignedInteger('qty_ordered');
            $table->unsignedInteger('pack_size_snapshot');
            $table->decimal('pack_price', 14, 2);
            $table->unsignedInteger('qty_received')->default(0);
            $table->timestamps();

            $table->unique(['po_id', 'item_id']);
        });

        Schema::create('restock_recommendations', function (Blueprint $table) {
            $table->id('recommendation_id');
            $table->foreignId('item_id')
                ->constrained('supply_items', 'item_id')
                ->restrictOnDelete();
            $table->foreignId('purchase_order_id')
                ->nullable()
                ->constrained('purchase_orders', 'po_id')
                ->nullOnDelete();
            $table->dateTime('generated_at');
            $table->integer('predicted_demand_30d')->default(0);
            $table->unsignedSmallInteger('predicted_filter_life')->nullable();
            $table->integer('recommended_packs')->default(0);
            $table->string('model_version', 60)->default('baseline-average-v1');
            $table->string('recommendation_status', 20)->default('PENDING');
            $table->timestamps();

            $table->index(['item_id', 'generated_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('restock_recommendations');
        Schema::dropIfExists('po_lines');
        Schema::dropIfExists('purchase_orders');
    }
};
