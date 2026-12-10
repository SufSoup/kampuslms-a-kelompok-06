<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourseFormTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_create_course_page_with_consistent_form(): void
    {
        $admin = User::factory()->admin()->create();
        $lecturer = User::factory()->dosen()->create(['name' => 'Dosen Pengampu Form']);

        $response = $this->actingAs($admin)->get(route('admin.courses.create'));

        $response->assertOk()
            ->assertSee('Tambah Mata Kuliah')
            ->assertSee('Kode Mata Kuliah')
            ->assertSee('Nama Mata Kuliah')
            ->assertSee('Jumlah SKS')
            ->assertSee('Dosen Pengampu')
            ->assertSee('Deskripsi')
            ->assertSee('Simpan Mata Kuliah')
            ->assertSee($lecturer->name)
            ->assertSee(route('admin.courses.store'), false)
            ->assertSee(route('admin.courses.index'), false);
    }

    public function test_admin_can_view_edit_course_page_with_prefilled_values(): void
    {
        $admin = User::factory()->admin()->create();
        $lecturer = User::factory()->dosen()->create();
        $course = Course::factory()->create([
            'code' => 'SI25FORM1',
            'name' => 'Mata Kuliah Form Edit',
            'lecturer_id' => $lecturer->id,
            'status' => 'active',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.courses.edit', $course));

        $response->assertOk()
            ->assertSee('Edit Mata Kuliah')
            ->assertSee('Mata Kuliah Form Edit')
            ->assertSee('SI25FORM1')
            ->assertSee('Simpan Perubahan')
            ->assertSee(route('admin.courses.update', $course), false)
            ->assertSee(route('admin.courses.show', $course), false);
    }

    public function test_only_admin_can_access_course_create_page(): void
    {
        $lecturer = User::factory()->dosen()->create();
        $student = User::factory()->mahasiswa()->create();

        $this->actingAs($lecturer)
            ->get(route('admin.courses.create'))
            ->assertForbidden();

        $this->actingAs($student)
            ->get(route('admin.courses.create'))
            ->assertForbidden();
    }
}
