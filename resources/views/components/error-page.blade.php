@props([
    'code',
    'title',
    'message',
])

<main class="min-vh-100 d-flex align-items-center justify-content-center p-4">
    <div class="text-center" style="max-width: 520px">
        <div class="display-1 fw-bold text-primary lh-1 mb-3">{{ $code }}</div>

        <h1 class="h2 mb-3">{{ $title }}</h1>

        <p class="text-secondary fs-5 mb-6">{{ $message }}</p>

        <div class="d-flex flex-wrap justify-content-center gap-2">
            <a href="{{ \App\Support\Dasher::homeUrl() }}" class="btn btn-primary">Kembali ke Dashboard</a>
            <button type="button" class="btn btn-white" onclick="history.back()">Halaman Sebelumnya</button>
        </div>

        @isset($slot)
            {{ $slot }}
        @endisset
    </div>
</main>
