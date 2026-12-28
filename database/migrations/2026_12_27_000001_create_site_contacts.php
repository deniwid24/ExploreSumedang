<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_contacts', function (Blueprint $table): void {
            $table->unsignedTinyInteger('id')->primary();
            $table->string('email', 254)->nullable();
            $table->string('instagram', 31)->nullable();
            $table->string('whatsapp', 24)->nullable();
            $table->string('address', 300)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_contacts');
    }
};
