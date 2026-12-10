<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CourseDetailTasksTest extends TestCase
{
    use RefreshDatabase;

    public function test_lecturer_course_detail_shows_assignments_and_management_actions(): void
    {
        $lecturer = User::factory()->dosen()->create();
        $course = Course::factory()->create(['lecturer_id' => $lecturer->id]);
        $published = Assignment::factory()->create([
            'course_id' => $course->id,
            'created_by' => $lecturer->id,
            'title' => 'Tugas Terbit di Detail Kelas',
            'status' => 'published',
        ]);
        $draft = Assignment::factory()->draft()->create([
            'course_id' => $course->id,
            'created_by' => $lecturer->id,
            'title' => 'Tugas Draf di Detail Kelas',
        ]);

        $response = $this->actingAs($lecturer)->get(route('dosen.courses.show', $course));

        $response->assertOk()
            ->assertSee('Tugas')
            ->assertSee($published->title)
            ->assertSee($draft->title)
            ->assertSee($published->due_at->format('d M Y H:i'))
            ->assertSee('Tambah Tugas')
            ->assertSee(route('dosen.courses.assignments.create', $course), false)
            ->assertSee(route('dosen.assignments.edit', $published), false)
            ->assertSee(route('dosen.assignments.submissions.index', $published), false)
            ->assertViewHas(
                'course',
                fn (Course $viewCourse) => $viewCourse->assignments->count() === 2
            );
    }

    public function test_student_course_detail_only_shows_published_assignments_and_submission_status(): void
    {
        $student = User::factory()->mahasiswa()->create();
        $course = Course::factory()->create();
        $course->students()->attach($student->id, ['enrolled_at' => now()]);

        $published = Assignment::factory()->create([
            'course_id' => $course->id,
            'title' => 'Tugas Terbit untuk Mahasiswa',
            'status' => 'published',
        ]);
        $notSubmitted = Assignment::factory()->create([
            'course_id' => $course->id,
            'title' => 'Tugas Terbit Belum Dikumpulkan',
            'status' => 'published',
        ]);
        $draft = Assignment::factory()->draft()->create([
            'course_id' => $course->id,
            'title' => 'Tugas Draf Tidak Terlihat',
        ]);
        Submission::factory()->create([
            'assignment_id' => $published->id,
            'user_id' => $student->id,
        ]);

        $response = $this->actingAs($student)->get(route('mahasiswa.courses.show', $course));

        $response->assertOk()
            ->assertSee($published->title)
            ->assertSee($notSubmitted->title)
            ->assertDontSee($draft->title)
            ->assertSee('Sudah dikumpulkan')
            ->assertSee('Belum dikumpulkan')
            ->assertSee(route('mahasiswa.assignments.show', $published), false)
            ->assertSee(route('mahasiswa.assignments.show', $notSubmitted), false)
            ->assertDontSee('Tambah Tugas')
            ->assertViewHas(
                'course',
                fn (Course $viewCourse) => $viewCourse->assignments->count() === 2
                    && $viewCourse->assignments->every(
                        fn (Assignment $assignment) => $assignment->status === 'published'
                    )
            );
    }

    public function test_admin_course_detail_shows_assignments_with_management_actions(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create();
        $assignment = Assignment::factory()->create([
            'course_id' => $course->id,
            'title' => 'Tugas Dilihat Admin',
            'status' => 'published',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.courses.show', $course));

        $response->assertOk()
            ->assertSee('Tugas')
            ->assertSee('Tugas Dilihat Admin')
            ->assertSee('Tambah Tugas')
            ->assertSee(route('admin.assignments.show', $assignment), false)
            ->assertSee(route('admin.assignments.edit', $assignment), false)
            ->assertSee(route('admin.assignments.submissions.index', $assignment), false);
    }

    public function test_student_can_open_assignment_from_course_detail_and_submit_submission(): void
    {
        Storage::fake('local');

        $student = User::factory()->mahasiswa()->create();
        $course = Course::factory()->create();
        $course->students()->attach($student->id, ['enrolled_at' => now()]);
        $assignment = Assignment::factory()->create([
            'course_id' => $course->id,
            'title' => 'Tugas Integrasi Detail Kelas',
            'status' => 'published',
        ]);

        $this->actingAs($student)
            ->get(route('mahasiswa.assignments.show', $assignment))
            ->assertOk()
            ->assertSee($assignment->title);

        $this->post(route('mahasiswa.assignments.submissions.store', $assignment), [
            'file' => UploadedFile::fake()->create('jawaban.pdf', 100, 'application/pdf'),
            'note' => 'Jawaban dari alur detail mata kuliah.',
        ])->assertRedirect();

        $this->assertDatabaseHas('submissions', [
            'assignment_id' => $assignment->id,
            'user_id' => $student->id,
        ]);

        $this->get(route('mahasiswa.courses.show', $course))
            ->assertOk()
            ->assertSee('Sudah dikumpulkan');
    }
}
