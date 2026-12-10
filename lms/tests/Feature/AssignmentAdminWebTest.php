<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssignmentAdminWebTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_assignment_index_lists_assignments_from_all_courses(): void
    {
        $admin = User::factory()->admin()->create();
        $firstCourse = Course::factory()->create(['name' => 'Kelas Pertama Admin']);
        $secondCourse = Course::factory()->create(['name' => 'Kelas Kedua Admin']);
        Assignment::factory()->create([
            'course_id' => $firstCourse->id,
            'title' => 'Tugas Kelas Pertama',
        ]);
        Assignment::factory()->create([
            'course_id' => $secondCourse->id,
            'title' => 'Tugas Kelas Kedua',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.assignments.index'))
            ->assertOk()
            ->assertSee('Tugas Kelas Pertama')
            ->assertSee('Tugas Kelas Kedua')
            ->assertSee('Tambah Tugas')
            ->assertSee(route('admin.assignments.create'), false);
    }

    public function test_admin_create_assignment_form_lists_available_courses(): void
    {
        $admin = User::factory()->admin()->create();
        $lecturer = User::factory()->dosen()->create(['name' => 'Dosen Pilihan Admin']);
        $firstCourse = Course::factory()->create([
            'name' => 'Mata Kuliah Pilihan Satu',
            'code' => 'SI25ADM1',
            'lecturer_id' => $lecturer->id,
        ]);
        $secondCourse = Course::factory()->create([
            'name' => 'Mata Kuliah Pilihan Dua',
            'code' => 'SI25ADM2',
            'lecturer_id' => $lecturer->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.assignments.create'))
            ->assertOk()
            ->assertSee('Mata Kuliah')
            ->assertSee($firstCourse->name)
            ->assertSee($firstCourse->code)
            ->assertSee($secondCourse->name)
            ->assertSee($secondCourse->code)
            ->assertSee('name="course_id"', false)
            ->assertSee(route('admin.assignments.store'), false);
    }

    public function test_admin_can_create_assignment_for_selected_course(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create();

        $response = $this->actingAs($admin)->post(route('admin.assignments.store'), [
            'course_id' => $course->id,
            'title' => 'Tugas Baru oleh Admin',
            'instructions' => 'Instruksi tugas baru dari admin.',
            'due_at' => now()->addDays(7)->format('Y-m-d H:i:s'),
            'max_score' => 90,
            'allow_late' => '1',
            'status' => 'published',
        ]);

        $assignment = Assignment::query()->where('title', 'Tugas Baru oleh Admin')->firstOrFail();

        $response->assertRedirect(route('admin.assignments.show', $assignment));
        $this->assertDatabaseHas('assignments', [
            'id' => $assignment->id,
            'course_id' => $course->id,
            'created_by' => $admin->id,
            'status' => 'published',
        ]);
    }

    public function test_admin_must_select_a_course_when_creating_assignment(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.assignments.store'), [
                'title' => 'Tugas Tanpa Mata Kuliah',
                'instructions' => 'Tidak boleh tersimpan.',
                'due_at' => now()->addDay()->format('Y-m-d H:i:s'),
                'max_score' => 100,
                'allow_late' => '1',
                'status' => 'draft',
            ])
            ->assertSessionHasErrors('course_id');

        $this->assertDatabaseMissing('assignments', ['title' => 'Tugas Tanpa Mata Kuliah']);
    }

    public function test_admin_can_view_complete_assignment_detail_with_submission_summary(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Admin Detail Tugas']);
        $lecturer = User::factory()->dosen()->create(['name' => 'Dosen Pembuat Tugas']);
        $student = User::factory()->mahasiswa()->create();
        $course = Course::factory()->create([
            'name' => 'Mata Kuliah Detail Tugas',
            'code' => 'SI25DTL1',
            'lecturer_id' => $lecturer->id,
        ]);
        $course->students()->attach($student->id, ['enrolled_at' => now()]);
        $assignment = Assignment::factory()->create([
            'course_id' => $course->id,
            'created_by' => $lecturer->id,
            'title' => 'Detail Lengkap Tugas Admin',
            'instructions' => 'Instruksi lengkap yang harus terlihat pada halaman detail.',
            'status' => 'published',
        ]);
        Submission::factory()->create([
            'assignment_id' => $assignment->id,
            'user_id' => $student->id,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.assignments.show', $assignment));

        $response->assertOk()
            ->assertSee($assignment->title)
            ->assertSee($course->name)
            ->assertSee($course->code)
            ->assertSee($lecturer->name)
            ->assertSee($assignment->instructions)
            ->assertSee($assignment->created_at->format('d M Y H:i'))
            ->assertSee($assignment->due_at->format('d M Y H:i'))
            ->assertSee('Nilai Maksimum')
            ->assertSee('Dipublikasikan')
            ->assertSee('Lampiran Tugas')
            ->assertSee('Pengumpulan Mahasiswa')
            ->assertSee(route('admin.assignments.submissions.index', $assignment), false)
            ->assertViewHas('submissionSummary', function (array $summary): bool {
                return $summary['registered'] === 1
                    && $summary['submitted'] === 1
                    && $summary['not_submitted'] === 0
                    && $summary['graded'] === 0;
            });
    }

    public function test_admin_can_update_assignment_and_move_it_to_another_course(): void
    {
        $admin = User::factory()->admin()->create();
        $oldCourse = Course::factory()->create();
        $newCourse = Course::factory()->create();
        $assignment = Assignment::factory()->create([
            'course_id' => $oldCourse->id,
            'title' => 'Judul Tugas Sebelum Diubah',
        ]);

        $response = $this->actingAs($admin)->put(route('admin.assignments.update', $assignment), [
            'course_id' => $newCourse->id,
            'title' => 'Judul Tugas Setelah Diubah',
            'instructions' => 'Instruksi setelah diubah.',
            'due_at' => now()->addDays(3)->format('Y-m-d H:i:s'),
            'max_score' => 80,
            'allow_late' => '0',
            'status' => 'draft',
        ]);

        $response->assertRedirect(route('admin.assignments.show', $assignment));
        $this->assertDatabaseHas('assignments', [
            'id' => $assignment->id,
            'course_id' => $newCourse->id,
            'title' => 'Judul Tugas Setelah Diubah',
            'max_score' => 80,
            'status' => 'draft',
        ]);
    }

    public function test_admin_can_delete_assignment(): void
    {
        $admin = User::factory()->admin()->create();
        $assignment = Assignment::factory()->create();

        $this->actingAs($admin)
            ->delete(route('admin.assignments.destroy', $assignment))
            ->assertRedirect(route('admin.assignments.index'));

        $this->assertDatabaseMissing('assignments', ['id' => $assignment->id]);
    }

    public function test_admin_can_access_submission_monitoring_from_assignment_detail(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create();
        $student = User::factory()->mahasiswa()->create(['name' => 'Mahasiswa Monitoring Admin']);
        $course->students()->attach($student->id, ['enrolled_at' => now()]);
        $assignment = Assignment::factory()->create(['course_id' => $course->id]);
        Submission::factory()->create([
            'assignment_id' => $assignment->id,
            'user_id' => $student->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.assignments.submissions.index', $assignment))
            ->assertOk()
            ->assertSee('Monitoring Pengumpulan')
            ->assertSee($student->name)
            ->assertSee(route('admin.assignments.show', $assignment), false);
    }

    public function test_dosen_assignment_create_form_only_shows_their_course(): void
    {
        $lecturer = User::factory()->dosen()->create();
        $otherLecturer = User::factory()->dosen()->create();
        $course = Course::factory()->create([
            'name' => 'Kelas Milik Dosen Form',
            'lecturer_id' => $lecturer->id,
        ]);
        Course::factory()->create([
            'name' => 'Kelas Milik Dosen Lain Form',
            'lecturer_id' => $otherLecturer->id,
        ]);

        $this->actingAs($lecturer)
            ->get(route('dosen.courses.assignments.create', $course))
            ->assertOk()
            ->assertSee($course->name)
            ->assertDontSee('Kelas Milik Dosen Lain Form')
            ->assertDontSee('name="course_id"', false);
    }

    public function test_admin_can_open_grade_form_and_save_grade(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create();
        $student = User::factory()->mahasiswa()->create();
        $course->students()->attach($student->id, ['enrolled_at' => now()]);
        $assignment = Assignment::factory()->create([
            'course_id' => $course->id,
            'max_score' => 100,
        ]);
        $submission = Submission::factory()->create([
            'assignment_id' => $assignment->id,
            'user_id' => $student->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.submissions.grade.edit', $submission))
            ->assertOk()
            ->assertSee('Penilaian Tugas')
            ->assertSee(route('admin.submissions.grade.store', $submission), false);

        $this->post(route('admin.submissions.grade.store', $submission), [
            'score' => 87.5,
            'feedback' => 'Penilaian oleh admin.',
        ])->assertRedirect(route('admin.assignments.submissions.index', $assignment));

        $this->assertDatabaseHas('grades', [
            'submission_id' => $submission->id,
            'graded_by' => $admin->id,
            'score' => 87.5,
        ]);
    }
}
