<?php

namespace Tests\Feature;

use App\Events\SubmissionSubmitted;
use App\Listeners\SendSubmissionNotification;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Submission;
use App\Models\User;
use App\Notifications\SubmissionReceivedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SubmissionNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_submission_notifies_only_the_course_lecturer(): void
    {
        Storage::fake('local');

        [$lecturer, $otherLecturer, $student, $course, $assignment] = $this->makeScenario();

        $this->actingAs($student)->post(
            route('mahasiswa.assignments.submissions.store', $assignment),
            [
                'file' => UploadedFile::fake()->create('jawaban.pdf', 100, 'application/pdf'),
                'note' => 'Jawaban tugas pertama.',
            ]
        )->assertRedirect();

        $submission = Submission::query()->firstOrFail();
        $notification = $lecturer->notifications()->first();

        $this->assertNotNull($notification);
        $this->assertSame(SubmissionReceivedNotification::class, $notification->type);
        $this->assertSame($student->id, $notification->data['student_id']);
        $this->assertSame($student->name, $notification->data['student_name']);
        $this->assertSame($assignment->id, $notification->data['assignment_id']);
        $this->assertSame($assignment->title, $notification->data['assignment_title']);
        $this->assertSame($course->id, $notification->data['course_id']);
        $this->assertSame($course->name, $notification->data['course_name']);
        $this->assertSame($submission->submitted_at->toIso8601String(), $notification->data['submitted_at']);
        $this->assertStringContainsString($student->name, $notification->data['message']);
        $this->assertStringContainsString($assignment->title, $notification->data['message']);
        $this->assertStringContainsString($course->name, $notification->data['message']);
        $this->assertSame(
            route('dosen.assignments.submissions.index', $assignment),
            $notification->data['url']
        );

        $this->assertDatabaseHas('notifications', [
            'id' => $notification->id,
            'notifiable_id' => $lecturer->id,
            'notifiable_type' => User::class,
            'type' => SubmissionReceivedNotification::class,
        ]);

        $this->assertSame(0, $otherLecturer->notifications()->count());
    }

    public function test_lecturer_notification_page_shows_submission_details_and_unread_badge(): void
    {
        Storage::fake('local');

        [$lecturer, , $student, $course, $assignment] = $this->makeScenario();

        $this->actingAs($student)->post(
            route('mahasiswa.assignments.submissions.store', $assignment),
            ['file' => UploadedFile::fake()->create('jawaban.pdf', 100, 'application/pdf')]
        )->assertRedirect();

        $this->actingAs($lecturer)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('data-notification-unread-count="1"', false)
            ->assertSee('Pengumpulan Tugas Baru')
            ->assertSee($student->name)
            ->assertSee($assignment->title)
            ->assertSee($course->name)
            ->assertSee('Dikumpulkan:');
    }

    public function test_lecturer_can_open_notification_and_be_redirected_to_submission_monitoring(): void
    {
        Storage::fake('local');

        [$lecturer, , $student, , $assignment] = $this->makeScenario();

        $this->actingAs($student)->post(
            route('mahasiswa.assignments.submissions.store', $assignment),
            ['file' => UploadedFile::fake()->create('jawaban.pdf', 100, 'application/pdf')]
        )->assertRedirect();

        $notification = $lecturer->notifications()->firstOrFail();

        $this->actingAs($lecturer)
            ->get(route('notifications.open', ['id' => $notification->id]))
            ->assertRedirect(route('dosen.assignments.submissions.index', $assignment));

        $this->assertNotNull($notification->fresh()->read_at);

        $this->actingAs($lecturer)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('data-notification-unread-count="0"', false);
    }

    public function test_resubmission_does_not_create_duplicate_notification(): void
    {
        Storage::fake('local');

        [$lecturer, , $student, , $assignment] = $this->makeScenario();

        $this->actingAs($student)->post(
            route('mahasiswa.assignments.submissions.store', $assignment),
            ['file' => UploadedFile::fake()->create('jawaban-awal.pdf', 100, 'application/pdf')]
        )->assertRedirect();

        $this->actingAs($student)->post(
            route('mahasiswa.assignments.submissions.store', $assignment),
            ['file' => UploadedFile::fake()->create('jawaban-revisi.pdf', 100, 'application/pdf')]
        )->assertRedirect();

        $this->assertSame(1, Submission::query()->count());
        $this->assertSame(1, $lecturer->notifications()
            ->where('type', SubmissionReceivedNotification::class)
            ->count());
    }

    public function test_listener_guard_prevents_duplicate_notification_from_repeated_event(): void
    {
        [$lecturer, , $student, , $assignment] = $this->makeScenario();

        $submission = Submission::factory()->create([
            'assignment_id' => $assignment->id,
            'user_id' => $student->id,
        ]);

        SubmissionSubmitted::dispatch($submission);
        SubmissionSubmitted::dispatch($submission);

        $this->assertSame(1, $lecturer->notifications()
            ->where('type', SubmissionReceivedNotification::class)
            ->count());
    }

    public function test_api_submission_also_notifies_the_course_lecturer(): void
    {
        Storage::fake('local');

        [$lecturer, , $student, , $assignment] = $this->makeScenario();

        $this->actingAs($student, 'sanctum')
            ->postJson("/api/v1/assignments/{$assignment->id}/submissions", [
                'file' => UploadedFile::fake()->create('jawaban-api.pdf', 100, 'application/pdf'),
            ])
            ->assertCreated();

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $lecturer->id,
            'notifiable_type' => User::class,
            'type' => SubmissionReceivedNotification::class,
        ]);
    }

    public function test_submission_notification_classes_are_queued(): void
    {
        $this->assertInstanceOf(ShouldQueue::class, new SendSubmissionNotification);
        $this->assertInstanceOf(ShouldQueue::class, new SubmissionReceivedNotification(new Submission));
    }

    /**
     * @return array{0: User, 1: User, 2: User, 3: Course, 4: Assignment}
     */
    private function makeScenario(): array
    {
        $lecturer = User::factory()->dosen()->create(['name' => 'Dosen Pengampu Notifikasi']);
        $otherLecturer = User::factory()->dosen()->create(['name' => 'Dosen Lain Notifikasi']);
        $student = User::factory()->mahasiswa()->create(['name' => 'Ahmad Mahasiswa']);
        $course = Course::factory()->create([
            'name' => 'Pemrograman Web',
            'lecturer_id' => $lecturer->id,
        ]);
        $course->students()->attach($student->id, ['enrolled_at' => now()]);

        $assignment = Assignment::factory()->create([
            'course_id' => $course->id,
            'created_by' => $lecturer->id,
            'title' => 'Dasar Pemrograman Web',
            'status' => 'published',
            'due_at' => now()->addDays(7),
        ]);

        return [$lecturer, $otherLecturer, $student, $course, $assignment];
    }
}
