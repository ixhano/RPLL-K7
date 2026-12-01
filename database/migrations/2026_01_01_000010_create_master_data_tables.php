<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id('customer_id');
            $table->string('customer_name', 120);
            $table->string('phone', 30)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('customer_type', 30)->default('RETAIL');
            $table->date('registered_date')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('customer_name');
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id('product_id');
            $table->string('product_name', 120);
            $table->string('unit', 30)->default('galon');
            $table->decimal('unit_price', 14, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('is_active');
        });

        Schema::create('suppliers', function (Blueprint $table) {
            $table->id('supplier_id');
            $table->string('supplier_name', 120);
            $table->string('contact_person', 120)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('address', 255)->nullable();
            $table->unsignedSmallInteger('lead_time_days')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('supply_items', function (Blueprint $table) {
            $table->id('item_id');
            $table->foreignId('supplier_id')
                ->nullable()
                ->constrained('suppliers', 'supplier_id')
                ->nullOnDelete();
            $table->string('item_name', 120);
            $table->string('item_category', 60)->default('OPERASIONAL');
            $table->unsignedInteger('pack_size')->default(1);
            $table->integer('stock_qty')->default(0);
            $table->integer('reorder_point')->default(0);
            $table->unsignedSmallInteger('service_life_days')->nullable();
            $table->decimal('unit_cost', 14, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'item_category']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supply_items');
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('products');
        Schema::dropIfExists('customers');
    }
};
