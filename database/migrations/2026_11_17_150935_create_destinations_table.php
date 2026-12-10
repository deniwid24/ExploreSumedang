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
        Schema::create('destinations', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->id();
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 150);
            $table->string('slug', 180)->unique();
            $table->string('summary', 300)->nullable();
            $table->text('description');
            $table->text('address');
            $table->string('district', 100);
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->decimal('ticket_price', 12, 2)->nullable();
            $table->json('opening_hours')->nullable();
            $table->enum('status', ['draft', 'published', 'archived'])->default('draft');
            $table->dateTime('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['category_id', 'status', 'deleted_at']);
            $table->index(['status', 'deleted_at', 'published_at', 'id']);
        });

        $connection = Schema::getConnection();

        if (in_array($connection->getDriverName(), ['mysql', 'mariadb'], true)) {
            $table = $connection->getQueryGrammar()->wrapTable('destinations');

            $connection->statement("ALTER TABLE {$table}
                ADD CONSTRAINT destinations_latitude_check CHECK (latitude BETWEEN -90 AND 90),
                ADD CONSTRAINT destinations_longitude_check CHECK (longitude BETWEEN -180 AND 180),
                ADD CONSTRAINT destinations_coordinates_check CHECK ((latitude IS NULL AND longitude IS NULL) OR (latitude IS NOT NULL AND longitude IS NOT NULL)),
                ADD CONSTRAINT destinations_ticket_price_check CHECK (ticket_price >= 0),
                ADD CONSTRAINT destinations_publication_check CHECK (status <> 'published' OR published_at IS NOT NULL)");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('destinations');
    }
};
