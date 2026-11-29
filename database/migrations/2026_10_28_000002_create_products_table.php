<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table): void {
            if (Schema::getConnection()->getDriverName() === 'mysql') {
                $table->engine('InnoDB');
            }

            $table->id();
            $table->string('sku', 50)->unique();
            $table->string('name', 255);
            $table->string('unit', 30)->default('pcs');
            $table->decimal('unit_price', 15, 2)->default(0);
            $table->integer('current_stock')->default(0);
            $table->integer('min_safety_stock')->default(10);
            $table->integer('reorder_quantity')->default(50);
            $table->foreignId('supplier_id')->constrained('suppliers')->cascadeOnUpdate()->restrictOnDelete();
            $table->timestamps();

            $table->index('supplier_id');
            $table->index(['current_stock', 'min_safety_stock']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
