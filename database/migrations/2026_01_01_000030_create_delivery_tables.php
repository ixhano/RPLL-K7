<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_routes', function (Blueprint $table) {
            $table->id('route_id');
            $table->foreignId('driver_employee_id')
                ->constrained('employees', 'employee_id')
                ->restrictOnDelete();
            $table->date('route_date');
            $table->string('route_name', 120);
            $table->string('route_status', 20)->default('PLANNED');
            $table->timestamps();

            $table->index(['route_date', 'route_status']);
        });

        Schema::create('deliveries', function (Blueprint $table) {
            $table->id('delivery_id');
            $table->foreignId('route_id')
                ->constrained('delivery_routes', 'route_id')
                ->cascadeOnDelete();
            $table->foreignId('order_id')
                ->constrained('sales_orders', 'order_id')
                ->restrictOnDelete();
            $table->unsignedSmallInteger('sequence_no')->default(1);
            $table->string('delivery_status', 20)->default('ASSIGNED');
            $table->dateTime('assigned_at')->nullable();
            $table->dateTime('delivered_at')->nullable();
            $table->unsignedInteger('actual_qty_delivered')->nullable();
            $table->unsignedInteger('actual_qty_returned')->nullable();
            $table->string('report_received_via', 30)->nullable();
            $table->dateTime('reported_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['route_id', 'sequence_no']);
            $table->index('delivery_status');
        });

        Schema::create('delivery_receipts', function (Blueprint $table) {
            $table->id('receipt_id');
            $table->foreignId('delivery_id')
                ->constrained('deliveries', 'delivery_id')
                ->cascadeOnDelete();
            $table->string('photo_path')->nullable();
            $table->dateTime('captured_at')->nullable();
            $table->string('upload_status', 20)->default('PENDING_UPLOAD');
            $table->dateTime('uploaded_at')->nullable();
            $table->foreignId('uploaded_by_employee_id')
                ->nullable()
                ->constrained('employees', 'employee_id')
                ->nullOnDelete();

            $table->string('validation_status', 20)->default('PENDING');
            $table->longText('extracted_text')->nullable();
            $table->decimal('extracted_total', 14, 2)->nullable();
            $table->decimal('ocr_confidence', 5, 2)->nullable();
            $table->dateTime('validated_at')->nullable();
            $table->string('validation_note', 255)->nullable();
            $table->foreignId('validated_by_employee_id')
                ->nullable()
                ->constrained('employees', 'employee_id')
                ->nullOnDelete();

            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['validation_status', 'upload_status']);
        });

        Schema::create('gallon_ledger_entries', function (Blueprint $table) {
            $table->id('ledger_id');
            $table->foreignId('customer_id')
                ->constrained('customers', 'customer_id')
                ->restrictOnDelete();
            $table->foreignId('delivery_id')
                ->nullable()
                ->unique()
                ->constrained('deliveries', 'delivery_id')
                ->restrictOnDelete();
            $table->foreignId('order_id')
                ->nullable()
                ->constrained('sales_orders', 'order_id')
                ->restrictOnDelete();
            $table->date('entry_date');
            $table->unsignedInteger('qty_delivered')->default(0);
            $table->unsignedInteger('qty_returned')->default(0);
            $table->foreignId('recorded_by_employee_id')
                ->constrained('employees', 'employee_id')
                ->restrictOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['customer_id', 'entry_date']);
        });

        Schema::create('defect_reports', function (Blueprint $table) {
            $table->id('defect_id');
            $table->foreignId('item_id')
                ->constrained('supply_items', 'item_id')
                ->restrictOnDelete();
            $table->foreignId('customer_id')
                ->nullable()
                ->constrained('customers', 'customer_id')
                ->nullOnDelete();
            $table->foreignId('recorded_by_employee_id')
                ->constrained('employees', 'employee_id')
                ->restrictOnDelete();
            $table->date('report_date');
            $table->string('defect_source', 30);
            $table->string('defect_type', 60);
            $table->unsignedInteger('quantity');
            $table->string('action_taken', 120)->nullable();
            $table->string('compensation_status', 30)->default('NOT_APPLICABLE');
            $table->decimal('compensation_amount', 14, 2)->default(0);
            $table->dateTime('compensation_paid_at')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index(['report_date', 'compensation_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('defect_reports');
        Schema::dropIfExists('gallon_ledger_entries');
        Schema::dropIfExists('delivery_receipts');
        Schema::dropIfExists('deliveries');
        Schema::dropIfExists('delivery_routes');
    }
};
