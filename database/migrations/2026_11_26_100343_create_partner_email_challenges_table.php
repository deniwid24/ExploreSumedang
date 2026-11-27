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
        Schema::create('partner_email_challenges', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
            $table->string('email');
            $table->char('nonce', 32);
            $table->char('verifier', 64);
            $table->unsignedTinyInteger('attempts');
            $table->unsignedBigInteger('expires_at');
            $table->unsignedBigInteger('resend_available_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('partner_email_challenges');
    }
};
