<?php

namespace Tests\MySql;

use Tests\Concerns\BuildsCatalogPublication;
use Tests\Concerns\UsesMySqlSchema;
use Tests\MySqlTestCase;

class MySqlCatalogPublicationTest extends MySqlTestCase
{
    use BuildsCatalogPublication, UsesMySqlSchema;

    public function test_guarded_database_applies_and_reverts_a_catalog_publication_with_journal(): void
    {
        [$business, $meal, $drink] = $this->culinaryDrafts();
        $this->writeVerification($this->culinaryVerification());
        $release = $this->publicationReport(['--verify' => 'verifikasi.json']);

        $this->assertCount(3, $this->applyPublication($release['approval'])['applied']);
        $this->assertDatabaseHas('umkms', ['id' => $business->id, 'status' => 'published']);
        $this->assertDatabaseHas('umkm_products', ['id' => $meal->id, 'is_available' => false]);
        $this->assertDatabaseHas('umkm_products', ['id' => $drink->id, 'is_available' => true]);
        $options = ['--rollback' => true, '--journal' => 'publikasi.json'];
        $rollback = $this->publicationReport($options);

        $this->assertCount(3, $this->publicationReport($options + ['--apply' => true, '--approve' => $rollback['approval']])['applied']);
        $this->assertDatabaseHas('umkms', ['id' => $business->id, 'published_at' => null, 'status' => 'draft']);
        $this->assertDatabaseHas('umkm_products', ['id' => $meal->id, 'status' => 'draft', 'is_available' => true]);
    }
}
