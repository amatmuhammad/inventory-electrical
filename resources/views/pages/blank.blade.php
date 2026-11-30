@extends('layouts.app')

@section('title', 'Blank Page')

@section('content')
    <x-ui.page-header title="Blank Page" subtitle="Halaman contoh untuk mulai membangun fitur baru.">
        <x-slot:actions>
            <a href="{{ \App\Support\Dasher::homeUrl() }}" class="btn btn-primary">Kembali ke Dashboard</a>
            <button type="button" class="btn btn-white" data-bs-toggle="modal" data-bs-target="#searchModal">
                Buka Search Modal
            </button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="row g-6">
        <div class="col-xl-8">
            <x-ui.card title="Mulai dari sini" subtitle="Contoh penggunaan komponen core.">
                <p class="mb-4">
                    File ini ada di <code>resources/views/pages/blank.blade.php</code>. Isi konten di dalam
                    <code>&#64;section('content')</code> dan tambahkan script per halaman dengan
                    <code>&#64;push('scripts')</code>.
                </p>

                <div class="d-flex flex-wrap gap-2">
                    <x-ui.badge tone="primary">Blade component</x-ui.badge>
                    <x-ui.badge tone="success">Bootstrap 5</x-ui.badge>
                    <x-ui.badge tone="warning">Tabler Icons</x-ui.badge>
                </div>
            </x-ui.card>
        </div>

        <div class="col-xl-4">
            <x-ui.card title="Contoh empty state">
                <x-ui.empty-state
                    icon="folder-open"
                    title="Belum ada file"
                    description="Komponen ini bisa dipakai untuk tabel atau daftar yang masih kosong."
                >
                    <x-slot:actions>
                        <button type="button" class="btn btn-primary btn-sm">Tambah Data</button>
                    </x-slot:actions>
                </x-ui.empty-state>
            </x-ui.card>
        </div>
    </div>
@endsection
