<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\User;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class ErrorPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_404_page_uses_formal_copy_and_home_route(): void
    {
        $this->withoutVite();

        $response = $this->get('/halaman-yang-tidak-tersedia-di-lms');

        $response->assertNotFound()
            ->assertSee('404')
            ->assertSee('Halaman yang Anda cari tidak ditemukan.')
            ->assertSee('Kembali ke Beranda')
            ->assertSee(route('home'), false)
            ->assertDontSee('kamu')
            ->assertDontSee('SQLSTATE');
    }

    public function test_403_page_renders_formal_copy_and_home_route(): void
    {
        $this->withoutVite();
        $student = User::factory()->mahasiswa()->create();

        $response = $this->actingAs($student)
            ->get(route('admin.users.index'));

        $response->assertForbidden()
            ->assertSee('403')
            ->assertSee('Akses Ditolak')
            ->assertSee('Kembali ke Beranda')
            ->assertSee(route('home'), false);
    }

    public function test_419_page_renders_session_expired_copy_without_leaking_details(): void
    {
        $this->withoutVite();
        config(['app.debug' => false]);

        $request = Request::create('/login', 'POST');
        $response = app(ExceptionHandler::class)->render(
            $request,
            new TokenMismatchException('CSRF token mismatch secret internal hint')
        );

        $this->assertSame(419, $response->getStatusCode());
        $content = $response->getContent();
        $this->assertIsString($content);
        $this->assertStringContainsString('419', $content);
        $this->assertStringContainsString('Sesi Berakhir', $content);
        $this->assertStringContainsString('Anda', $content);
        $this->assertStringContainsString('Kembali ke Beranda', $content);
        $this->assertStringContainsString(route('home'), $content);
        $this->assertStringNotContainsString('CSRF token mismatch secret internal hint', $content);
    }

    public function test_500_page_is_standalone_and_does_not_leak_sensitive_errors(): void
    {
        config(['app.debug' => false]);

        $viewSource = file_get_contents(resource_path('views/errors/500.blade.php'));
        $this->assertIsString($viewSource);
        $this->assertStringNotContainsString('<x-layout', $viewSource);
        $this->assertStringNotContainsString('auth()', $viewSource);
        $this->assertStringNotContainsString('@vite', $viewSource);

        $request = Request::create('/dashboard', 'GET');
        $response = app(ExceptionHandler::class)->render(
            $request,
            new RuntimeException('SQLSTATE[HY000] [2002] DB_PASSWORD=super-secret-leak')
        );

        $this->assertSame(500, $response->getStatusCode());
        $content = $response->getContent();
        $this->assertIsString($content);
        $this->assertStringContainsString('500', $content);
        $this->assertStringContainsString('Kesalahan Server', $content);
        $this->assertStringContainsString('Kembali ke Beranda', $content);
        $this->assertStringContainsString('href="/"', $content);
        $this->assertStringNotContainsString('SQLSTATE', $content);
        $this->assertStringNotContainsString('super-secret-leak', $content);
    }

    public function test_notifications_and_dashboard_format_dates_in_jakarta_timezone(): void
    {
        $this->withoutVite();
        $this->assertSame('Asia/Jakarta', config('app.timezone'));

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Panduan Pengelolaan Sistem')
            ->assertDontSee('Panduan Ujian Tengah Semester');

        $student = User::factory()->mahasiswa()->create();
        $course = Course::factory()->create();
        $course->students()->attach($student->id, ['enrolled_at' => now()]);
        Assignment::factory()->active()->create([
            'course_id' => $course->id,
            'due_at' => '2030-05-10 10:30:00',
        ]);

        $student->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'App\\Notifications\\NewAssignmentNotification',
            'data' => [
                'title' => 'Tugas Uji Zona Waktu',
                'course_name' => $course->name,
                'due_at' => '2030-05-10T10:30:00+00:00',
            ],
        ]);

        $this->actingAs($student)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Batas waktu: 10 May 2030 17:30')
            ->assertDontSee('2030-05-10T10:30:00+00:00');

        $this->actingAs($student)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Tenggat 10 May 2030 10:30')
            ->assertDontSee('10 May 2030, 10:30');
    }
}
