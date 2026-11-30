@props([
    'icon' => 'inbox',
    'title' => 'Belum ada data',
    'description' => null,
])

<div {{ $attributes->merge(['class' => 'text-center py-8']) }}>
    <div class="icon-shape icon-xl rounded-circle bg-body-secondary text-secondary mx-auto mb-4">
        <i class="ti ti-{{ $icon }} fs-2"></i>
    </div>

    <h5 class="mb-1">{{ $title }}</h5>

    @if ($description)
        <p class="mb-0 text-secondary">{{ $description }}</p>
    @endif

    @isset($actions)
        <div class="d-flex justify-content-center gap-2 mt-4">{{ $actions }}</div>
    @endisset
</div>
