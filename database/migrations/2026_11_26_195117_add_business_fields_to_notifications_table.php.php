<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->foreignId('business_id')
                ->nullable()
                ->after('notifiable_id')
                ->constrained()
                ->nullOnDelete();

            $table->string('category', 50)
                ->nullable()
                ->after('business_id');

            $table->index(['business_id', 'category']);
        });
    }

    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropIndex(['business_id', 'category']);

            $table->dropConstrainedForeignId('business_id');

            $table->dropColumn('category');
        });
    }
};
