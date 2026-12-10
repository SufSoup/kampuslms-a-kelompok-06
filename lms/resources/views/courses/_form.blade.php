@php
    $statusLabels = [
        'draft' => 'Draf',
        'active' => 'Aktif',
        'archived' => 'Diarsipkan',
    ];
@endphp

<form method="POST" action="{{ $formAction }}" class="form form-grid">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="field">
        <label for="code">Kode Mata Kuliah</label>
        <input
            id="code"
            name="code"
            class="input {{ $errors->has('code') ? 'is-invalid' : '' }}"
            value="{{ old('code', $course->code ?? '') }}"
            placeholder="Contoh: SI25A001"
            maxlength="255"
            autocomplete="off"
            required
        >
        <span class="help-text">Kode unik yang digunakan untuk mengidentifikasi mata kuliah.</span>
        @error('code')
            <p class="field-error">{{ $message }}</p>
        @enderror
    </div>

    <div class="field">
        <label for="name">Nama Mata Kuliah</label>
        <input
            id="name"
            name="name"
            class="input {{ $errors->has('name') ? 'is-invalid' : '' }}"
            value="{{ old('name', $course->name ?? '') }}"
            placeholder="Contoh: Pemrograman Web"
            maxlength="255"
            required
        >
        <span class="help-text">Nama lengkap mata kuliah sesuai kurikulum.</span>
        @error('name')
            <p class="field-error">{{ $message }}</p>
        @enderror
    </div>

    <div class="field">
        <label for="sks">Jumlah SKS</label>
        <input
            id="sks"
            name="sks"
            type="number"
            min="1"
            max="6"
            class="input {{ $errors->has('sks') ? 'is-invalid' : '' }}"
            value="{{ old('sks', $course->sks ?? '') }}"
            placeholder="3"
            required
        >
        <span class="help-text">Rentang 1&ndash;6 SKS.</span>
        @error('sks')
            <p class="field-error">{{ $message }}</p>
        @enderror
    </div>

    <div class="field">
        <label for="status">Status</label>
        <select id="status" name="status" class="input {{ $errors->has('status') ? 'is-invalid' : '' }}" required>
            @foreach ($statusLabels as $status => $label)
                <option value="{{ $status }}" @selected(old('status', $course->status ?? 'draft') === $status)>
                    {{ $label }}
                </option>
            @endforeach
        </select>
        <span class="help-text">Gunakan Draf saat data belum siap, Aktif untuk kelas berjalan, dan Diarsipkan untuk kelas selesai.</span>
        @error('status')
            <p class="field-error">{{ $message }}</p>
        @enderror
    </div>

    <div class="field field-full">
        <label for="lecturer_id">Dosen Pengampu</label>
        <select id="lecturer_id" name="lecturer_id" class="input {{ $errors->has('lecturer_id') ? 'is-invalid' : '' }}" required>
            <option value="">Pilih dosen pengampu</option>
            @foreach ($lecturers as $lecturer)
                <option value="{{ $lecturer->id }}" @selected(old('lecturer_id', $course->lecturer_id ?? '') == $lecturer->id)>
                    {{ $lecturer->name }}@if ($lecturer->nim_nip) &middot; {{ $lecturer->nim_nip }}@endif
                </option>
            @endforeach
        </select>
        <span class="help-text">Dosen yang bertanggung jawab mengelola materi dan tugas pada mata kuliah ini.</span>
        @error('lecturer_id')
            <p class="field-error">{{ $message }}</p>
        @enderror
    </div>

    <div class="field field-full">
        <label for="description">Deskripsi</label>
        <textarea
            id="description"
            name="description"
            rows="4"
            class="input {{ $errors->has('description') ? 'is-invalid' : '' }}"
            placeholder="Tuliskan gambaran singkat mata kuliah..."
            required
        >{{ old('description', $course->description ?? '') }}</textarea>
        @error('description')
            <p class="field-error">{{ $message }}</p>
        @enderror
    </div>

    <div class="form-actions field-full">
        <button type="submit" class="btn btn-primary">
            <x-icon name="check" class="icon-sm" /> {{ $submitLabel ?? 'Simpan' }}
        </button>
        <a href="{{ $cancelUrl }}" class="btn btn-secondary">Batal</a>
    </div>
</form>
