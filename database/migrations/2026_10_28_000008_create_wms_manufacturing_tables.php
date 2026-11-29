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
        Schema::create('racks', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique()->comment('id_rak pada Class Diagram');
            $table->string('aisle', 80)->comment('lorong penyimpanan');
            $table->unsignedTinyInteger('level')->default(1)->comment('tingkat rak');
            $table->unsignedInteger('max_capacity')->default(500)->comment('kapasitas_maksimal');
            $table->unsignedInteger('used_capacity')->default(0)->comment('kapasitas_terisi');
            $table->timestamps();
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->foreignId('rack_id')
                ->nullable()
                ->after('supplier_id')
                ->constrained('racks')
                ->nullOnDelete();
            $table->string('warehouse_status', 40)
                ->default('Tersedia')
                ->after('rack_id')
                ->comment('Status lokasi gudang: Staging Area / Tersedia');
        });

        Schema::create('production_batches', function (Blueprint $table): void {
            $table->id();
            $table->string('batch_code', 50)->unique();
            $table->string('barcode', 60)->unique();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->unsignedInteger('quantity');
            $table->string('production_line', 100)->default('Lini Perakitan Elektronik PT INTI');
            $table->enum('status', ['selesai_packing', 'diterima_gudang', 'sudah_putaway'])
                ->default('selesai_packing')
                ->index();
            $table->string('received_by', 100)->nullable();
            $table->timestamp('received_at')->nullable();
            $table->foreignId('allocated_rack_id')->nullable()->constrained('racks')->nullOnDelete();
            $table->timestamp('allocated_at')->nullable();
            $table->timestamps();
        });

        Schema::create('picking_lists', function (Blueprint $table): void {
            $table->id();
            $table->string('document_number', 50)->unique()->comment('id_dokumen Surat Jalan / DO');
            $table->date('picking_date')->comment('tanggal dokumen');
            $table->string('customer_name', 140)->comment('Tujuan pengiriman proyek PT INTI');
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->unsignedInteger('requested_qty');
            $table->unsignedInteger('picked_qty')->default(0);
            $table->enum('status', ['menunggu_picking', 'selesai_siap_kirim', 'tertunda_selisih_stok'])
                ->default('menunggu_picking')
                ->index()
                ->comment('status_dokumen pada Class Diagram');
            $table->string('discrepancy_note', 255)->nullable();
            $table->string('picked_by', 100)->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('picking_lists');
        Schema::dropIfExists('production_batches');

        Schema::table('products', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('rack_id');
            $table->dropColumn('warehouse_status');
        });

        Schema::dropIfExists('racks');
    }
};
