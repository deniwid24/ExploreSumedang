<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partner_applications', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('owner_whatsapp', 16);
            $table->string('business_name', 150);
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->text('business_address');
            $table->string('status', 30)->default('pending');
            $table->string('terms_version', 100);
            $table->timestamp('terms_accepted_at');
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_applications');
    }
};
