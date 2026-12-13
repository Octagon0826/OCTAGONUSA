<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('business_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->foreignId('customer_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('transaction_number', 50);
            $table->string('source', 20)->default('pos');

            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('discount', 15, 2)->default(0);
            $table->decimal('total', 15, 2)->default(0);

            $table->string('status', 20)->default('completed');

            $table->text('notes')->nullable();

            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();

            $table->timestamps();

            $table->unique([
                'business_id',
                'transaction_number',
            ]);

            $table->index([
                'business_id',
                'status',
                'created_at',
            ]);

            $table->index([
                'business_id',
                'source',
                'created_at',
            ]);

            $table->index('customer_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
