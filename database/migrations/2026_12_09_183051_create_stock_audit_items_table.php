<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_audit_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('stock_audit_id')
                ->constrained('stock_audits')
                ->cascadeOnDelete();

            $table->foreignId('product_id')
                ->constrained()
                ->restrictOnDelete();

            // Snapshot informasi produk ketika audit dimulai.
            $table->string('product_name');
            $table->string('sku')->nullable();

            // Stok sistem ketika audit dimulai.
            $table->decimal('system_quantity', 15, 3)->default(0);

            // Diisi petugas setelah menghitung stok fisik.
            $table->decimal('physical_quantity', 15, 3)->nullable();

            // Hasil perhitungan stok fisik - stok sistem.
            $table->decimal('difference', 15, 3)->nullable();

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->unique(['stock_audit_id', 'product_id']);
            $table->index('product_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_audit_items');
    }
};
