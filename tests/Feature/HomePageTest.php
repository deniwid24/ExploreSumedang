<?php

namespace Tests\Feature;

use Tests\Concerns\UsesIsolatedDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use UsesIsolatedDatabase;

    public function test_public_home_preserves_branding_and_excludes_student_navigation(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertViewIs('home')
            ->assertSee('ExploreSumedang')
            ->assertSee('Inspirasi wisata terbaru')
            ->assertSee('UMKM dummy')
            ->assertSee('Belum ada wisata yang dipublikasikan')
            ->assertDontSee('/mahasiswa')
            ->assertDontSee('KampusData');
    }
}
