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
        Schema::create('catalog_photo_reviews', function (Blueprint $table): void {
            $table->id();
            $table->string('batch', 80);
            $table->string('asset_path');
            $table->char('sha256', 64);
            $table->string('source_ref', 80)->nullable();
            $table->string('target_type', 16)->nullable();
            $table->unsignedBigInteger('target_id')->nullable();
            $table->string('origin', 16)->nullable();
            $table->string('rights_evidence', 1000)->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->string('attached_path')->nullable();
            $table->timestamps();
            $table->unique(['batch', 'asset_path']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('catalog_photo_reviews');
    }
};
