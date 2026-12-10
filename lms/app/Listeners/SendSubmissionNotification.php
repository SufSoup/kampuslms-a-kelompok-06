<?php

namespace App\Listeners;

use App\Events\SubmissionSubmitted;
use App\Notifications\SubmissionReceivedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendSubmissionNotification implements ShouldQueue
{
    use InteractsWithQueue;

    public int $tries = 3;

    public int $backoff = 10;

    public function handle(SubmissionSubmitted $event): void
    {
        $submission = $event->submission;
        $submission->loadMissing(['assignment.course.lecturer', 'student']);

        $assignment = $submission->assignment;
        $course = $assignment?->course;
        $lecturer = $course?->lecturer;
        $student = $submission->student;

        if (! $assignment || ! $course || ! $lecturer || ! $student) {
            return;
        }

        if ($lecturer->role !== 'dosen') {
            return;
        }

        $alreadyNotified = $lecturer->notifications()
            ->where('type', SubmissionReceivedNotification::class)
            ->where('data->submission_id', $submission->id)
            ->exists();

        if ($alreadyNotified) {
            return;
        }

        $lecturer->notify(new SubmissionReceivedNotification($submission));
    }

    public function failed($event, ?Throwable $exception = null): void
    {
        $e = $exception ?? ($event instanceof Throwable ? $event : null);
        $id = $event instanceof SubmissionSubmitted ? $event->submission->id : 'unknown';
        Log::error("SendSubmissionNotification gagal untuk submission [ID: {$id}]: ".($e?->getMessage() ?? 'Unknown error'));
    }
}
