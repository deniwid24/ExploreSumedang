<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $connection = Schema::getConnection();
        $table = $connection->getQueryGrammar()->wrapTable('visitor_reviews');
        $targetCheck = 'CONSTRAINT visitor_reviews_target_check CHECK ((destination_id IS NULL) <> (umkm_id IS NULL))';
        $auditCheck = "CONSTRAINT visitor_reviews_audit_check CHECK (
            (status = 'pending' AND reviewed_by IS NULL AND reviewed_at IS NULL AND decision_reason IS NULL)
            OR (status IN ('approved', 'rejected') AND reviewed_by IS NOT NULL AND reviewed_at IS NOT NULL
                AND decision_reason IS NOT NULL AND length(trim(decision_reason)) > 0)
        )";

        if ($connection->getDriverName() === 'sqlite') {
            $grammar = $connection->getQueryGrammar();
            $destinations = $grammar->wrapTable('destinations');
            $umkms = $grammar->wrapTable('umkms');
            $users = $grammar->wrapTable('users');
            $connection->statement("CREATE TABLE {$table} (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                destination_id INTEGER REFERENCES {$destinations}(id),
                umkm_id INTEGER REFERENCES {$umkms}(id),
                display_name VARCHAR(60),
                rating INTEGER NOT NULL CHECK (typeof(rating) = 'integer' AND rating BETWEEN 1 AND 5),
                body TEXT,
                status VARCHAR(8) NOT NULL DEFAULT 'pending',
                reviewed_by INTEGER REFERENCES {$users}(id),
                reviewed_at DATETIME,
                decision_reason TEXT,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                {$targetCheck},
                {$auditCheck}
            )");
        } else {
            Schema::create('visitor_reviews', function (Blueprint $table): void {
                $table->engine('InnoDB');
                $table->id();
                $table->foreignId('destination_id')->nullable()->constrained('destinations');
                $table->foreignId('umkm_id')->nullable()->constrained('umkms');
                $table->string('display_name', 60)->nullable();
                $table->unsignedTinyInteger('rating');
                $table->text('body')->nullable();
                $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
                $table->foreignId('reviewed_by')->nullable()->constrained('users');
                $table->dateTime('reviewed_at')->nullable();
                $table->text('decision_reason')->nullable();
                $table->dateTime('created_at');
                $table->dateTime('updated_at');
            });
            $connection->statement("ALTER TABLE {$table}
                ADD {$targetCheck},
                ADD CONSTRAINT visitor_reviews_rating_check CHECK (rating BETWEEN 1 AND 5),
                ADD {$auditCheck}");
        }

        Schema::table('visitor_reviews', function (Blueprint $table): void {
            $table->index(['destination_id', 'status', 'rating']);
            $table->index(['umkm_id', 'status', 'rating']);
            $table->index(['destination_id', 'status', 'id']);
            $table->index(['umkm_id', 'status', 'id']);
            $table->index(['status', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visitor_reviews');
    }
};
