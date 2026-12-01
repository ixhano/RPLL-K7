<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('financial_journals', function (Blueprint $table) {
            $table->id('journal_id');
            $table->dateTime('journal_date');
            $table->string('journal_type', 20);
            $table->decimal('amount', 14, 2);
            $table->string('description', 255);

            // Tepat satu sumber bisnis per jurnal; unique mencegah jurnal ganda.
            $table->foreignId('sales_order_id')
                ->nullable()
                ->unique()
                ->constrained('sales_orders', 'order_id')
                ->restrictOnDelete();
            $table->foreignId('purchase_order_id')
                ->nullable()
                ->unique()
                ->constrained('purchase_orders', 'po_id')
                ->restrictOnDelete();
            $table->foreignId('defect_report_id')
                ->nullable()
                ->unique()
                ->constrained('defect_reports', 'defect_id')
                ->restrictOnDelete();

            $table->timestamps();

            $table->index(['journal_date', 'journal_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_journals');
    }
};
