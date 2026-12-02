<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $sqlite = DB::connection()->getDriverName() === 'sqlite';
        Schema::table('users', function (Blueprint $table) use ($sqlite): void {
            $table->unsignedBigInteger('session_revision')->default(0);
            $table->dateTime('partner_suspended_at')->nullable();
            $table->string('partner_suspension_reason', 800)->nullable();
            if (! $sqlite) {
                $table->foreignId('partner_suspended_by')->nullable()->constrained('users')->nullOnDelete();
            }
        });

        Schema::table('partner_applications', function (Blueprint $table) use ($sqlite): void {
            $table->dateTime('reviewed_at')->nullable();
            $table->string('decision_reason', 800)->nullable();
            $table->index(['status', 'created_at']);
            if (! $sqlite) {
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('approved_umkm_id')->nullable()->unique()->constrained('umkms')->restrictOnDelete();
            }
        });

        if ($sqlite) {
            // Inline foreign keys avoid a SQLite table rebuild that would discard the existing role CHECK constraint.
            DB::statement('ALTER TABLE users ADD COLUMN partner_suspended_by INTEGER REFERENCES users(id) ON DELETE SET NULL');
            DB::statement('ALTER TABLE partner_applications ADD COLUMN reviewed_by INTEGER REFERENCES users(id) ON DELETE SET NULL');
            DB::statement('ALTER TABLE partner_applications ADD COLUMN approved_umkm_id INTEGER REFERENCES umkms(id) ON DELETE RESTRICT');
            Schema::table('partner_applications', fn (Blueprint $table) => $table->unique('approved_umkm_id'));
        }
    }

    public function down(): void
    {
        $sqlite = DB::connection()->getDriverName() === 'sqlite';
        Schema::table('partner_applications', function (Blueprint $table) use ($sqlite): void {
            $table->dropIndex(['status', 'created_at']);
            if (! $sqlite) {
                $table->dropForeign(['approved_umkm_id']);
                $table->dropForeign(['reviewed_by']);
            }
            $table->dropUnique(['approved_umkm_id']);
            $table->dropColumn(['approved_umkm_id', 'reviewed_by', 'reviewed_at', 'decision_reason']);
        });

        Schema::table('users', function (Blueprint $table) use ($sqlite): void {
            if (! $sqlite) {
                $table->dropForeign(['partner_suspended_by']);
            }
            $table->dropColumn(['partner_suspended_by', 'session_revision', 'partner_suspended_at', 'partner_suspension_reason']);
        });
    }
};
