<?php

namespace App\Http\Controllers;

use App\Events\AssignmentPublished;
use App\Http\Requests\StoreAssignmentRequest;
use App\Http\Requests\UpdateAssignmentRequest;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AssignmentController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', Assignment::class);

        $user = $request->user();

        $assignments = Assignment::query()
            ->with(['course', 'creator'])
            ->when(
                $user->role === 'dosen',
                fn ($query) => $query->whereHas(
                    'course',
                    fn ($courseQuery) => $courseQuery
                        ->where('lecturer_id', $user->id)
                )
            )
            ->when(
                $user->role === 'mahasiswa',
                fn ($query) => $query->whereHas(
                    'course.students',
                    fn ($studentQuery) => $studentQuery
                        ->where('users.id', $user->id)
                )->where('status', 'published')
            )
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $courses = $user->role === 'dosen'
            ? $user->taughtCourses()->orderBy('name')->get()
            : collect();

        return view('assignments.index', compact('assignments', 'courses'));
    }

    public function create(?Course $course = null)
    {
        $user = auth()->user();

        if ($user->role === 'admin') {
            Gate::authorize('create', Assignment::class);

            $courses = Course::query()
                ->with('lecturer')
                ->orderBy('name')
                ->get();

            return view('assignments.create', compact('course', 'courses'));
        }

        Gate::authorize('create', [Assignment::class, $course]);

        return view('assignments.create', compact('course'));
    }

    public function store(StoreAssignmentRequest $request, ?Course $course = null)
    {
        $user = $request->user();
        $validated = $request->validated();

        if ($user->role === 'admin') {
            $course = Course::findOrFail($validated['course_id']);
        }

        Gate::authorize('create', [Assignment::class, $course]);

        $assignment = $course->assignments()->make([
            'title' => $validated['title'],
            'instructions' => $validated['instructions'],
            'due_at' => $validated['due_at'],
            'max_score' => $validated['max_score'],
            'allow_late' => $validated['allow_late'],
        ]);

        $assignment->creator()->associate($user);
        $assignment->status = $validated['status'];
        $assignment->save();

        if ($assignment->status === 'published') {
            AssignmentPublished::dispatch($assignment);
        }

        return redirect()
            ->route($this->routePrefix($user).'.assignments.show', $assignment)
            ->with('success', 'Tugas berhasil dibuat.');
    }

    public function show(Assignment $assignment)
    {
        Gate::authorize('view', $assignment);

        $user = auth()->user();

        $assignment->load(['course', 'creator']);

        $submission = null;
        if ($user->role === 'mahasiswa') {
            $submission = $assignment->submissions()
                ->where('user_id', $user->id)
                ->with('grade.grader')
                ->first();
        }

        $submissionSummary = null;
        if (in_array($user->role, ['admin', 'dosen'], true)) {
            $course = $assignment->course;
            $enrolledStudent = fn ($query) => $query
                ->where('role', 'mahasiswa')
                ->whereHas('courses', fn ($courseQuery) => $courseQuery->whereKey($course->id));

            $registeredCount = $course->students()
                ->where('users.role', 'mahasiswa')
                ->count();
            $submittedCount = $assignment->submissions()
                ->whereHas('student', $enrolledStudent)
                ->count();
            $gradedCount = $assignment->submissions()
                ->whereHas('student', $enrolledStudent)
                ->whereHas('grade')
                ->count();

            $submissionSummary = [
                'registered' => $registeredCount,
                'submitted' => $submittedCount,
                'not_submitted' => max(0, $registeredCount - $submittedCount),
                'graded' => $gradedCount,
            ];
        }

        return view('assignments.show', compact('assignment', 'submission', 'submissionSummary'));
    }

    public function edit(Assignment $assignment)
    {
        Gate::authorize('update', $assignment);

        $assignment->load('course');

        $courses = auth()->user()->role === 'admin'
            ? Course::query()->with('lecturer')->orderBy('name')->get()
            : collect();

        return view('assignments.edit', compact('assignment', 'courses'));
    }

    public function update(UpdateAssignmentRequest $request, Assignment $assignment)
    {
        Gate::authorize('update', $assignment);

        $validated = $request->validated();

        if ($request->user()->role === 'admin' && ! empty($validated['course_id'])) {
            $assignment->course_id = $validated['course_id'];
        }

        $assignment->fill([
            'title' => $validated['title'],
            'instructions' => $validated['instructions'],
            'due_at' => $validated['due_at'],
            'max_score' => $validated['max_score'],
            'allow_late' => $validated['allow_late'],
        ]);

        $wasPublished = $assignment->getOriginal('status') === 'published';
        $assignment->status = $validated['status'];
        $assignment->save();

        if ($assignment->status === 'published' && ! $wasPublished) {
            AssignmentPublished::dispatch($assignment);
        }

        return redirect()
            ->route($this->routePrefix($request->user()).'.assignments.show', $assignment)
            ->with('success', 'Tugas berhasil diperbarui.');
    }

    public function destroy(Assignment $assignment)
    {
        Gate::authorize('delete', $assignment);

        $assignment->submissions()->chunkById(100, static function ($submissions): void {
            $submissions->each(static function (Submission $submission): void {
                $submission->delete();
            });
        });

        $assignment->delete();

        return redirect()
            ->route($this->routePrefix(auth()->user()).'.assignments.index')
            ->with('success', 'Tugas berhasil dihapus.');
    }

    private function routePrefix(User $user): string
    {
        return $user->role === 'admin' ? 'admin' : 'dosen';
    }
}
