<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 64)->unique();
            $table->string('label');
            $table->decimal('value', 12, 5);
            $table->string('description')->nullable();
            $table->timestamps();
        });

        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->integer('excel_no')->nullable();
            $table->string('name');
            $table->string('catalog_alias')->nullable()->index();
            $table->string('phone', 50)->nullable();
            $table->text('supplied_items')->nullable();
            $table->string('branches')->nullable();
            $table->string('address')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('needs_confirmation')->default(false);
            $table->timestamps();
        });

        Schema::create('materials', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name');
            $table->string('category', 50)->default('Bar');
            $table->string('unit', 30)->default('Pcs');
            $table->decimal('catalog_qty', 10, 2)->default(1);
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $table->string('supplier_catalog_name')->nullable();
            $table->string('purchase_frequency', 30)->nullable();
            $table->decimal('reference_price', 14, 2)->default(0);
            $table->integer('lead_time_days')->default(0);
            $table->integer('shelf_life_days')->nullable();
            $table->enum('fefo_required', ['Ya', 'Opsional', 'Tidak'])->default('Ya');
            $table->string('storage_location', 100)->nullable();
            $table->integer('stockout_per_month')->default(0);
            $table->decimal('manual_min_stock', 10, 2)->nullable();
            $table->enum('order_status', ['NONE', 'ORDERED'])->default('NONE');
            $table->timestamp('ordered_at')->nullable();
            $table->foreignId('ordered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('order_notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('materials');
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('inventory_settings');
    }
};
