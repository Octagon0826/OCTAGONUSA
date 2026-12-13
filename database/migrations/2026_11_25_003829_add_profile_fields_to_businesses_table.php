<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('businesses', function (Blueprint $table) {
            $table->string('website')->nullable()->after('phone');

            $table->string('address')->nullable()->after('website');
            $table->string('city')->nullable()->after('address');
            $table->string('province')->nullable()->after('city');
            $table->string('postal_code', 20)->nullable()->after('province');
            $table->string('country', 100)->default('Indonesia')->after('postal_code');

            $table->json('operating_hours')->nullable()->after('timezone');
        });
    }

    public function down(): void
    {
        Schema::table('businesses', function (Blueprint $table) {
            $table->dropColumn([
                'website',
                'address',
                'city',
                'province',
                'postal_code',
                'country',
                'operating_hours',
            ]);
        });
    }
};
