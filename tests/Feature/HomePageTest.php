<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    public function test_public_home_shows_demo_content_without_student_navigation_or_database_queries(): void
    {
        DB::enableQueryLog();

        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertViewIs('home')
            ->assertSee('ExploreSumedang')
            ->assertSee('Inspirasi wisata unggulan')
            ->assertSee('UMKM dummy')
            ->assertSee('Wisata dummy')
            ->assertSee('Pencarian belum aktif')
            ->assertDontSee('/mahasiswa')
            ->assertDontSee('KampusData');

        $this->assertSame([], DB::getQueryLog());
    }
}
