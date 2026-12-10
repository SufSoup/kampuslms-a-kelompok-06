<x-layout title="Tambah Mata Kuliah - KampusLMS">
    <div class="container-medium" style="margin: 0 auto;">
        <div class="breadcrumb">
            <a href="{{ route('admin.courses.index') }}"><x-icon name="arrow-left" class="icon-sm" /> Daftar Mata Kuliah</a>
            <x-icon name="chevron-right" class="icon-sm" />
            <span>Tambah</span>
        </div>

        <div class="page-header">
            <h1 class="page-title">Tambah Mata Kuliah</h1>
            <p class="page-desc">Lengkapi informasi mata kuliah baru di bawah ini.</p>
        </div>

        <div class="card">
            @include('courses._form', [
                'formAction' => route('admin.courses.store'),
                'method' => 'POST',
                'cancelUrl' => route('admin.courses.index'),
                'submitLabel' => 'Simpan Mata Kuliah',
            ])
        </div>
    </div>
</x-layout>
