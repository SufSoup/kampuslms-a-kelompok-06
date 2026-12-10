<x-layout title="Tambah Pengguna - KampusLMS">
    <div class="container-narrow" style="margin: 0 auto;">
        <div class="breadcrumb">
            <a href="{{ route('admin.users.index') }}"><x-icon name="arrow-left" class="icon-sm" /> Daftar Pengguna</a>
            <x-icon name="chevron-right" class="icon-sm" />
            <span>Tambah</span>
        </div>

        <div class="page-header">
            <h1 class="page-title">Tambah Pengguna</h1>
            <p class="page-desc">Buat akun baru dengan role tertentu.</p>
        </div>

        <div class="card">
            @include('users._form', [
                'formAction' => route('admin.users.store'),
                'method' => 'POST',
                'cancelUrl' => route('admin.users.index'),
                'submitLabel' => 'Simpan Pengguna',
            ])
        </div>
    </div>
</x-layout>
