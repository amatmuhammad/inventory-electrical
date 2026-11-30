@props([
    'label',
    'value',
    'icon' => 'chart-bar',
    'tone' => 'primary',
    'trend' => null,
    'trendTone' => 'success',
])

<div {{ $attributes->merge(['class' => 'card card-lg']) }}>
    <div class="card-body d-flex flex-column gap-8">
        <div class="d-flex align-items-center gap-3">
            <div class="icon-shape icon-lg rounded-circle bg-{{ $tone }}-darker text-{{ $tone }}-lighter">
                <i class="ti ti-{{ $icon }} fs-3"></i>
            </div>
            <div>{{ $label }}</div>
        </div>

        <div class="d-flex justify-content-between align-items-center lh-1">
            <div class="fs-3 fw-bold">{{ $value }}</div>

            @if ($trend)
                <div class="text-{{ $trendTone }} small d-flex align-items-center gap-1">
                    <span>{{ $trend }}</span>
                    <i class="ti ti-trending-up"></i>
                </div>
            @endif
        </div>
    </div>
</div>
