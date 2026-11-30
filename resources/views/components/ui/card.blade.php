@props([
    'title' => null,
    'subtitle' => null,
    'bodyClass' => 'p-4 p-lg-5',
])

<div {{ $attributes->merge(['class' => 'card card-lg']) }}>
    @if ($title || isset($header))
        <div class="card-header border-dashed border-bottom px-4 px-lg-5 py-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    @isset($header)
                        {{ $header }}
                    @else
                        <h5 class="mb-0">{{ $title }}</h5>
                        @if ($subtitle)
                            <p class="mb-0 text-secondary small">{{ $subtitle }}</p>
                        @endif
                    @endisset
                </div>

                @isset($actions)
                    <div class="d-flex flex-wrap gap-2">{{ $actions }}</div>
                @endisset
            </div>
        </div>
    @endif

    <div class="card-body {{ $bodyClass }}">
        {{ $slot }}
    </div>

    @isset($footer)
        <div class="card-footer border-dashed border-top bg-transparent px-4 px-lg-5 py-4">
            {{ $footer }}
        </div>
    @endisset
</div>
