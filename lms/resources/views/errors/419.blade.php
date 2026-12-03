<x-layout title="419 — Sesi Berakhir">
    <div class="empty-state" style="margin-top: 60px;">
        <span class="stat-label">Error</span>
        <p class="profile-title" style="margin: 0; color: var(--c-warning);">419</p>
        <span><strong>Sesi Berakhir.</strong> Halaman kedaluwarsa karena tidak ada aktivitas atau token keamanan tidak lagi valid.</span>
        <span class="text-secondary" style="font-size: 13.5px;">Silakan muat ulang halaman dan coba kirim ulang formulir Anda.</span>
        <a href="{{ route('home') }}" class="btn btn-primary" style="margin-top: 8px;">
            <x-icon name="home" class="icon-sm" /> Kembali ke Beranda
        </a>
    </div>
</x-layout>
