
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('businesses', function (Blueprint $table) {
            $table->id();

            // Identitas bisnis
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();

            // Informasi bisnis
            $table->string('logo_path')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();

            // Pengaturan bisnis
            $table->string('status')->default('active');
            $table->boolean('is_marketplace_published')
                ->default(false);

            $table->string('timezone')->default('Asia/Jakarta');
            $table->json('settings')->nullable();

            // Pengguna yang pertama kali membuat bisnis
            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamps();
            $table->softDeletes();

            $table->index('status');
            $table->index('is_marketplace_published');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('businesses');
    }
};
