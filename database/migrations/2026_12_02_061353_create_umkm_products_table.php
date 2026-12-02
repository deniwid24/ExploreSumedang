<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('umkm_products', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->id();
            $table->foreignId('umkm_id')->constrained('umkms')->cascadeOnDelete();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->unsignedInteger('price_rupiah');
            $table->string('unit', 40);
            $table->enum('kind', ['food', 'drink', 'other'])->default('other');
            $table->enum('status', ['draft', 'published', 'archived'])->default('draft');
            $table->boolean('is_available')->default(true);
            $table->string('photo_path')->nullable();
            $table->timestamps();
            $table->index(['umkm_id', 'status', 'id']);
        });

        Schema::table('umkms', function (Blueprint $table): void {
            $table->string('contact_email')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('umkms', function (Blueprint $table): void {
            $table->dropColumn('contact_email');
        });

        Schema::dropIfExists('umkm_products');
    }
};
