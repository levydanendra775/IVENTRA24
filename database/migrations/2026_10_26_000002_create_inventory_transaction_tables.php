<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('material_id')->constrained('materials')->cascadeOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $table->string('batch_number', 64);
            $table->date('entry_date');
            $table->date('expiry_date')->nullable()->index();
            $table->decimal('initial_qty', 12, 2)->default(0);
            $table->decimal('remaining_qty', 12, 2)->default(0)->index();
            $table->decimal('unit_price', 14, 2)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('material_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('material_id')->constrained('materials')->cascadeOnDelete();
            $table->date('usage_date')->index();
            $table->decimal('quantity', 12, 2);
            $table->string('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('usage_batch_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('material_usage_id')->constrained('material_usages')->cascadeOnDelete();
            $table->foreignId('stock_batch_id')->constrained('stock_batches')->cascadeOnDelete();
            $table->decimal('quantity_taken', 12, 2);
            $table->timestamps();
        });

        Schema::create('stock_opnames', function (Blueprint $table) {
            $table->id();
            $table->foreignId('material_id')->constrained('materials')->cascadeOnDelete();
            $table->foreignId('stock_batch_id')->nullable()->constrained('stock_batches')->nullOnDelete();
            $table->date('opname_date')->index();
            $table->decimal('system_qty', 12, 2);
            $table->decimal('physical_qty', 12, 2);
            $table->decimal('difference', 12, 2);
            $table->enum('reason', ['PENYESUAIAN', 'KEDALUWARSA', 'RUSAK', 'HILANG'])->default('PENYESUAIAN');
            $table->decimal('waste_value', 14, 2)->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('inventory_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('material_id')->nullable()->constrained('materials')->cascadeOnDelete();
            $table->foreignId('stock_batch_id')->nullable()->constrained('stock_batches')->cascadeOnDelete();
            $table->enum('alert_type', ['KRITIS', 'PESAN_ULANG', 'MENIPIS', 'H_7', 'H_3', 'KEDALUWARSA']);
            $table->enum('severity', ['danger', 'warning', 'info'])->default('warning');
            $table->json('target_roles');
            $table->string('title');
            $table->text('message');
            $table->boolean('is_resolved')->default(false)->index();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('supplier_catalog_items', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->index();
            $table->string('name');
            $table->string('supplier_source')->nullable();
            $table->string('supplier_name')->nullable();
            $table->string('unit', 30)->nullable();
            $table->decimal('reference_price', 14, 2)->default(0);
            $table->string('category', 50)->nullable();
            $table->string('frequency', 30)->nullable();
            $table->decimal('catalog_qty', 10, 2)->default(1);
            $table->string('price_updated_at', 30)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_catalog_items');
        Schema::dropIfExists('inventory_notifications');
        Schema::dropIfExists('stock_opnames');
        Schema::dropIfExists('usage_batch_allocations');
        Schema::dropIfExists('material_usages');
        Schema::dropIfExists('stock_batches');
    }
};
