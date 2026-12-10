@php
    $isAdmin = auth()->user()->role === 'admin';
    $routePrefix = $isAdmin ? 'admin' : 'dosen';
    $backRoute = route($routePrefix . '.assignments.index');
    $storeRoute = $isAdmin
        ? route('admin.assignments.store')
        : route('dosen.courses.assignments.store', $course);
    $selectedCourseId = old('course_id', $course?->id ?? request('course_id'));
@endphp

<x-layout title="Buat Tugas - {{ $isAdmin ? 'KampusLMS' : $course->name }}">
    <div class="container-medium" style="margin: 0 auto;">
        <div class="breadcrumb">
            <a href="{{ $backRoute }}"><x-icon name="arrow-left" class="icon-sm" /> Daftar Tugas</a>
            <x-icon name="chevron-right" class="icon-sm" />
            <span>Buat Tugas</span>
        </div>

        <div class="page-header">
            <h1 class="page-title">Buat Tugas</h1>
            <p class="page-desc">
                @if ($isAdmin)
                    Pilih mata kuliah lalu lengkapi informasi tugas yang akan dibuat.
                @else
                    Mata kuliah: {{ $course->name }} ({{ $course->code }})
                @endif
            </p>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <x-icon name="alert-circle" class="icon" />
                <div>
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        <div class="card">
            <form method="POST" action="{{ $storeRoute }}" class="form form-grid">
                @csrf

                @if ($isAdmin)
                    <div class="field field-full">
                        <label for="course_id">Mata Kuliah</label>
                        <select id="course_id" name="course_id" class="input {{ $errors->has('course_id') ? 'is-invalid' : '' }}" required>
                            <option value="">Pilih mata kuliah</option>
                            @foreach ($courses as $courseOption)
                                <option value="{{ $courseOption->id }}" @selected($selectedCourseId == $courseOption->id)>
                                    {{ $courseOption->name }} ({{ $courseOption->code }})@if ($courseOption->lecturer) &middot; {{ $courseOption->lecturer->name }}@endif
                                </option>
                            @endforeach
                        </select>
                        <span class="help-text">Tugas akan disimpan pada mata kuliah yang dipilih.</span>
                        @error('course_id')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>
                @else
                    <div class="field field-full">
                        <label>Mata Kuliah</label>
                        <div class="detail-item">
                            <p class="detail-value">{{ $course->name }} ({{ $course->code }})</p>
                            <p class="help-text">Dosen pengampu: {{ $course->lecturer?->name ?? 'Belum ditentukan' }}</p>
                        </div>
                    </div>
                @endif

                <div class="field field-full">
                    <label for="title">Judul Tugas</label>
                    <input id="title" name="title" type="text" class="input {{ $errors->has('title') ? 'is-invalid' : '' }}" value="{{ old('title') }}" maxlength="255" required>
                    @error('title')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field field-full">
                    <label for="instructions">Instruksi</label>
                    <textarea id="instructions" name="instructions" rows="5" class="input {{ $errors->has('instructions') ? 'is-invalid' : '' }}" required>{{ old('instructions') }}</textarea>
                    @error('instructions')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label for="due_at">Batas Pengumpulan</label>
                    <input id="due_at" name="due_at" type="datetime-local" class="input {{ $errors->has('due_at') ? 'is-invalid' : '' }}" value="{{ old('due_at') }}" required>
                    @error('due_at')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label for="max_score">Nilai Maksimum</label>
                    <input id="max_score" name="max_score" type="number" min="1" max="100" class="input {{ $errors->has('max_score') ? 'is-invalid' : '' }}" value="{{ old('max_score', 100) }}" required>
                    @error('max_score')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label for="allow_late">Pengumpulan Terlambat</label>
                    <select id="allow_late" name="allow_late" class="input {{ $errors->has('allow_late') ? 'is-invalid' : '' }}" required>
                        <option value="1" @selected(old('allow_late', '1') === '1')>Diizinkan</option>
                        <option value="0" @selected(old('allow_late') === '0')>Tidak diizinkan</option>
                    </select>
                    @error('allow_late')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label for="status">Status</label>
                    <select id="status" name="status" class="input {{ $errors->has('status') ? 'is-invalid' : '' }}" required>
                        <option value="draft" @selected(old('status') === 'draft')>Draf</option>
                        <option value="published" @selected(old('status', 'published') === 'published')>Dipublikasikan</option>
                    </select>
                    @error('status')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="form-actions field-full">
                    <button type="submit" class="btn btn-primary">
                        <x-icon name="check" class="icon-sm" /> Simpan Tugas
                    </button>
                    <a href="{{ $backRoute }}" class="btn btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
</x-layout>
