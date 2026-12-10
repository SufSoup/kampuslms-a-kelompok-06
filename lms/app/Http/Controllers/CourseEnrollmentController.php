<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCourseEnrollmentRequest;
use App\Models\Course;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CourseEnrollmentController extends Controller
{
    public function store(StoreCourseEnrollmentRequest $request, Course $course): RedirectResponse
    {
        Gate::authorize('manageEnrollments', $course);

        $course->students()->attach($request->validated('student_id'), [
            'enrolled_at' => now(),
        ]);

        return $this->redirectToCourseDetail($request->user(), $course)
            ->with('success', 'Mahasiswa berhasil didaftarkan ke mata kuliah.');
    }

    public function destroy(Request $request, Course $course, User $student): RedirectResponse
    {
        Gate::authorize('manageEnrollments', $course);

        abort_unless(
            $student->role === 'mahasiswa'
                && $course->students()->whereKey($student->id)->exists(),
            404
        );

        $course->students()->detach($student->id);

        return $this->redirectToCourseDetail($request->user(), $course)
            ->with('success', 'Pendaftaran mahasiswa berhasil dihapus.');
    }

    private function redirectToCourseDetail(User $user, Course $course): RedirectResponse
    {
        $routePrefix = match ($user->role) {
            'admin' => 'admin',
            'dosen' => 'dosen',
            default => abort(403, 'Peran pengguna tidak memiliki akses ke halaman mata kuliah.'),
        };

        return redirect()->route($routePrefix.'.courses.show', $course);
    }
}
