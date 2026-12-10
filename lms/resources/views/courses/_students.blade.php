@php
    $enrollmentRoutePrefix = auth()->user()->role === 'admin' ? 'admin' : 'dosen';
@endphp

<section class="section">
    <div class="section-header">
        <div>
            <h2 class="section-title">Mahasiswa Terdaftar</h2>
            <p class="section-desc">{{ $course->students->count() }} mahasiswa terdaftar pada mata kuliah ini.</p>
        </div>
    </div>

    @if ($course->students->isEmpty())
        <div class="empty-state">
            <x-icon name="users" class="icon" />
            <span>Belum ada mahasiswa yang terdaftar.</span>
        </div>
    @else
        <div class="table-card">
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Email</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($course->students as $student)
                            <tr>
                                <td class="cell-strong">{{ $student->name }}</td>
                                <td class="cell-muted">{{ $student->email }}</td>
                                <td>
                                    <form method="POST" action="{{ route($enrollmentRoutePrefix . '.courses.enrollments.destroy', [$course, $student]) }}" onsubmit="return confirm('Apakah Anda yakin ingin menghapus pendaftaran mahasiswa ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">
                                            <x-icon name="trash" class="icon-sm" /> Hapus Pendaftaran
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if ($availableStudents->isNotEmpty())
        <div class="card" style="margin-top: 20px;">
            <form method="POST" action="{{ route($enrollmentRoutePrefix . '.courses.enrollments.store', $course) }}" class="form">
                @csrf
                <div class="field">
                    <label for="student_id">Daftarkan mahasiswa</label>
                    <select id="student_id" name="student_id" class="input {{ $errors->has('student_id') ? 'is-invalid' : '' }}" required>
                        <option value="">Pilih mahasiswa</option>
                        @foreach ($availableStudents as $student)
                            <option value="{{ $student->id }}" @selected(old('student_id') == $student->id)>
                                {{ $student->name }} ({{ $student->email }})
                            </option>
                        @endforeach
                    </select>
                    @error('student_id')
                        <p class="field-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <x-icon name="plus" class="icon-sm" /> Daftarkan
                    </button>
                </div>
            </form>
        </div>
    @endif
</section>
