@php
    use App\Support\Dasher;
@endphp

<div id="miniSidebar">
    <div class="brand-logo">
        <a class="d-none d-md-flex align-items-center gap-2 text-decoration-none" href="{{ Dasher::homeUrl() }}">
            <span class="ei-brand-mark">
                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M13 2L4.5 13.5H11l-1 8.5L19.5 10.5H13z" />
                </svg>
            </span>
            <span class="lh-1">
                <span class="fw-bold fs-4 site-logo-text d-block">{{ config('dasher.brand.name') }}</span>
                <span class="ei-brand-sub">Inventory System</span>
            </span>
        </a>
    </div>

    @include('partials.sidebar-nav', ['navPrefix' => 'desktop'])
</div>

{{-- Sidebar versi mobile --}}
<div class="offcanvasNav offcanvas offcanvas-start" tabindex="-1" id="offcanvasExample"
    aria-labelledby="offcanvasExampleLabel">
    <div class="offcanvas-header">
        <a class="d-flex align-items-center gap-2 text-decoration-none" href="{{ Dasher::homeUrl() }}">
            <span class="ei-brand-mark">
                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M13 2L4.5 13.5H11l-1 8.5L19.5 10.5H13z" />
                </svg>
            </span>
            <span class="lh-1">
                <span class="fw-bold fs-4 site-logo-text d-block text-white">{{ config('dasher.brand.name') }}</span>
                <span class="ei-brand-sub">Inventory System</span>
            </span>
        </a>

        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body p-0">
        @include('partials.sidebar-nav', ['navPrefix' => 'mobile'])
    </div>
</div>
