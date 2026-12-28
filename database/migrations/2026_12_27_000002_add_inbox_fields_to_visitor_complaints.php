<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('visitor_complaints', function (Blueprint $table): void {
            $table->string('source', 16)->default('legacy');
            $table->string('status', 16)->default('new');
        });
    }

    public function down(): void
    {
        Schema::table('visitor_complaints', function (Blueprint $table): void {
            $table->dropColumn(['source', 'status']);
        });
    }
};
