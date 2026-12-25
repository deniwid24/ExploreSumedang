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
        Schema::create('visitor_complaints', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->id();
            $table->text('full_name');
            $table->text('contact');
            $table->string('category', 32);
            $table->text('subject');
            $table->longText('message');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('visitor_complaints');
    }
};
