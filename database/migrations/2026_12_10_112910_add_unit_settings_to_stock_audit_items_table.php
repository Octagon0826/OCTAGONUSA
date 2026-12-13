<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_audit_items', function (Blueprint $table) {
            $table->string('unit', 30)->default('pcs')->after('sku');
            $table->boolean('allow_fraction')->default(false)->after('unit');
        });
    }

    public function down(): void
    {
        Schema::table('stock_audit_items', function (Blueprint $table) {
            $table->dropColumn(['unit', 'allow_fraction']);
        });
    }
};
