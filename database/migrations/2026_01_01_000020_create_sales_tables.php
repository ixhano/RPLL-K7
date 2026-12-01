<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales_orders', function (Blueprint $table) {
            $table->id('order_id');
            $table->string('invoice_no', 30)->unique();
            $table->foreignId('customer_id')
                ->nullable()
                ->constrained('customers', 'customer_id')
                ->restrictOnDelete();
            $table->foreignId('processed_by_employee_id')
                ->constrained('employees', 'employee_id')
                ->restrictOnDelete();
            $table->dateTime('order_date');
            $table->string('order_type', 20);
            $table->string('order_status', 20)->default('PAID');
            $table->string('delivery_address', 255)->nullable();
            $table->string('payment_method', 20);
            $table->dateTime('paid_at')->nullable();
            $table->decimal('total_amount', 14, 2)->default(0);
            $table->decimal('paid_amount', 14, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['order_date', 'order_type']);
            $table->index('order_status');
        });

        Schema::create('order_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')
                ->constrained('sales_orders', 'order_id')
                ->cascadeOnDelete();
            $table->foreignId('product_id')
                ->constrained('products', 'product_id')
                ->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 14, 2);
            $table->decimal('line_total', 14, 2);
            $table->timestamps();

            $table->unique(['order_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_lines');
        Schema::dropIfExists('sales_orders');
    }
};
