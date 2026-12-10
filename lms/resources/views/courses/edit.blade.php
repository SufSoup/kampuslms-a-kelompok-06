<x-layout title="Edit Mata Kuliah - KampusLMS">
    <div class="container-medium" style="margin: 0 auto;">
        <div class="breadcrumb">
            <a href="{{ route('admin.courses.index') }}"><x-icon name="arrow-left" class="icon-sm" /> Daftar Mata Kuliah</a>
            <x-icon name="chevron-right" class="icon-sm" />
            <span>Edit</span>
        </div>

        <div class="page-header">
            <h1 class="page-title">Edit Mata Kuliah</h1>
            <p class="page-desc">Perbarui informasi mata kuliah {{ $course->name }}.</p>
        </div>

        <div class="card">
            @include('courses._form', [
                'formAction' => route('admin.courses.update', $course),
                'method' => 'PUT',
                'cancelUrl' => route('admin.courses.show', $course),
                'submitLabel' => 'Simpan Perubahan',
            ])
        </div>
    </div>
</x-layout>
