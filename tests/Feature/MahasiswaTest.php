<?php

namespace Tests\Feature;

use App\Models\Mahasiswa;
use App\Models\User;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Concerns\UsesIsolatedDatabase;
use Tests\TestCase;

class MahasiswaTest extends TestCase
{
    use UsesIsolatedDatabase;

    private function data(array $overrides = []): array
    {
        return array_merge(['nim' => '20260001', 'nama' => 'Ayu Lestari', 'email' => 'ayu@example.com', 'program_studi' => 'Informatika', 'angkatan' => 2026, 'status' => 'Aktif', 'telepon' => '081234567890', 'alamat' => 'Bandung'], $overrides);
    }

    public function test_student_index_shows_dashboard_and_empty_state(): void
    {
        $this->signInAdmin();
        $this->get(route('mahasiswa.index'))->assertOk()->assertSee('Data mahasiswa')->assertSee('Mulai dari mahasiswa pertama')->assertDontSee('DENI');
        $this->get(route('mahasiswa.create'))->assertOk()->assertSee('Simpan mahasiswa');
    }

    public function test_student_can_be_created_edited_and_deleted(): void
    {
        $this->signInAdmin();
        $this->post(route('mahasiswa.store'), $this->data())->assertSessionHasNoErrors()->assertRedirect(route('mahasiswa.index'));
        $student = Mahasiswa::firstOrFail();
        $this->get(route('mahasiswa.edit', $student))->assertOk()->assertSee('Ayu Lestari');
        $this->put(route('mahasiswa.update', $student), $this->data(['nama' => 'Ayu Putri']))->assertSessionHasNoErrors()->assertRedirect(route('mahasiswa.index'));
        $this->assertDatabaseHas('mahasiswa', ['id' => $student->id, 'nama' => 'Ayu Putri']);
        $this->delete(route('mahasiswa.destroy', $student))->assertRedirect(route('mahasiswa.index'));
        $this->assertDatabaseMissing('mahasiswa', ['id' => $student->id]);
    }

    public function test_duplicate_and_invalid_data_are_rejected_without_creating_student(): void
    {
        $this->signInAdmin();
        Mahasiswa::create($this->data());
        $this->post(route('mahasiswa.store'), $this->data())->assertSessionHasErrors(['nim', 'email']);
        $this->post(route('mahasiswa.store'), $this->data(['nim' => 'abc', 'email' => 'invalid', 'nama' => '', 'angkatan' => 1900, 'status' => 'Other']))->assertSessionHasErrors(['nim', 'nama', 'email', 'angkatan', 'status']);
        $this->assertDatabaseCount('mahasiswa', 1);
    }

    public function test_search_and_status_filters_work_together(): void
    {
        $this->signInAdmin();
        Mahasiswa::create($this->data());
        Mahasiswa::create($this->data(['nim' => '20260002', 'nama' => 'Budi Santoso', 'email' => 'budi@example.com', 'status' => 'Cuti']));
        $this->get(route('mahasiswa.index', ['q' => 'Ayu', 'status' => 'Aktif']))->assertOk()->assertSee('Ayu Lestari')->assertDontSee('Budi Santoso');
        $this->get(route('mahasiswa.index', ['q' => 'Ayu', 'status' => 'Cuti']))->assertOk()->assertSee('Mahasiswa tidak ditemukan')->assertDontSee('Ayu Lestari');
    }

    public function test_pagination_preserves_filters_and_output_is_escaped(): void
    {
        $this->signInAdmin();
        for ($i = 1; $i <= 11; $i++) {
            Mahasiswa::create($this->data(['nim' => '2026'.str_pad((string) $i, 4, '0', STR_PAD_LEFT), 'email' => 'student'.$i.'@example.com']));
        }
        $this->get(route('mahasiswa.index', ['q' => 'Ayu', 'status' => 'Aktif']))->assertOk()->assertSee('page=2', false)->assertSee('status=Aktif', false);
        Mahasiswa::create($this->data(['nim' => '20269999', 'email' => 'safe@example.com', 'nama' => '<script>alert(1)</script>']));
        $this->get(route('mahasiswa.index'))->assertOk()->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_missing_student_returns_not_found(): void
    {
        $this->signInAdmin();
        $this->get('/mahasiswa/999/edit')->assertNotFound();
        $this->delete('/mahasiswa/999')->assertNotFound();
    }

    #[TestWith([null, 401])]
    #[TestWith(['user', 403])]
    #[TestWith(['mitra', 403])]
    public function test_student_records_require_an_administrator(?string $role, int $status): void
    {
        $student = Mahasiswa::create($this->data());
        if ($role !== null) {
            $this->actingAs(User::factory()->create(['role' => $role]));
        }

        $this->getJson(route('mahasiswa.index'))->assertStatus($status)->assertDontSee($student->email);
        $this->getJson(route('mahasiswa.create'))->assertStatus($status);
        $this->getJson(route('mahasiswa.edit', $student))->assertStatus($status)->assertDontSee($student->email);
        $this->postJson(route('mahasiswa.store'), $this->data(['nim' => '20260002']))->assertStatus($status);
        $this->putJson(route('mahasiswa.update', $student), $this->data(['nama' => 'Nama Baru']))->assertStatus($status);
        $this->deleteJson(route('mahasiswa.destroy', $student))->assertStatus($status);
        $this->assertDatabaseHas('mahasiswa', ['id' => $student->id, 'nama' => $student->nama]);
        $this->assertDatabaseCount('mahasiswa', 1);
    }

    private function signInAdmin(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
    }
}
