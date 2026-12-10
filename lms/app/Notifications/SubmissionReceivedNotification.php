<?php

namespace App\Notifications;

use App\Models\Submission;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Route;

class SubmissionReceivedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Submission $submission
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $this->submission->loadMissing(['assignment.course', 'student']);

        $assignment = $this->submission->assignment;
        $course = $assignment?->course;
        $student = $this->submission->student;

        $assignmentTitle = $assignment?->title ?? 'Tugas';
        $courseName = $course?->name ?? 'Mata Kuliah';
        $studentName = $student?->name ?? 'Mahasiswa';

        $url = $assignment && Route::has('dosen.assignments.submissions.index')
            ? route('dosen.assignments.submissions.index', $assignment)
            : ($assignment ? url("/dosen/assignments/{$assignment->id}/submissions") : url('/notifications'));

        return [
            'submission_id' => $this->submission->id,
            'assignment_id' => $assignment?->id,
            'assignment_title' => $assignmentTitle,
            'course_id' => $course?->id,
            'course_name' => $courseName,
            'student_id' => $student?->id,
            'student_name' => $studentName,
            'submitted_at' => $this->submission->submitted_at?->toIso8601String(),
            'title' => 'Pengumpulan Tugas Baru',
            'message' => "{$studentName} telah mengumpulkan tugas {$assignmentTitle} pada mata kuliah {$courseName}.",
            'url' => $url,
        ];
    }
}
