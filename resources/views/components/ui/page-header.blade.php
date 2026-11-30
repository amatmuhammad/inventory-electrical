@props([
    'title',
    'subtitle' => null,
])

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-6">
    <div>
        <h1 class="mb-1 h2">{{ $title }}</h1>
        @if ($subtitle)
            <p class="mb-0 text-secondary">{{ $subtitle }}</p>
        @endif
    </div>

    @isset($actions)
        <div class="d-flex flex-wrap gap-2">{{ $actions }}</div>
    @endisset
</div>
