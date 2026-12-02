<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head')
</head>
<body>
    <main class="ei-auth">
        <section class="ei-auth-hero">
            <div class="ei-auth-hero-top">
                <a href="{{ url('/') }}" class="d-inline-flex align-items-center gap-2 text-decoration-none">
                    <span class="ei-brand-mark">
                        <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M13 2L4.5 13.5H11l-1 8.5L19.5 10.5H13z" />
                        </svg>
                    </span>
                    <span>
                        <span class="d-block fw-bold fs-4 text-white lh-1">{{ config('dasher.brand.name') }}</span>
                        <span class="ei-brand-sub">Warehouse &amp; Electrical</span>
                    </span>
                </a>

                <span class="ei-auth-hero-badge">
                    <i class="ti ti-shield-check" aria-hidden="true"></i> Portal internal
                </span>
            </div>

            <div class="ei-auth-hero-content">
                <div class="ei-eyebrow text-white-50">Platform Inventaris Terpadu</div>
                <h1 class="mb-4">Kendali penuh stok kontainer &amp; alat kelistrikan.</h1>
                <p class="mb-0">
                    Satu sumber kebenaran untuk penerimaan kontainer, penempatan rak, mutasi stok,
                    hingga jejak audit lintas divisi.
                </p>

                <div class="ei-auth-hero-stats">
                    <div>
                        <strong>2</strong>
                        <span>Divisi terpadu</span>
                    </div>
                    <div>
                        <strong>Realtime</strong>
                        <span>Pergerakan stok</span>
                    </div>
                    <div>
                        <strong>WebAuthn</strong>
                        <span>Login passkey</span>
                    </div>
                </div>
            </div>

            <div class="ei-auth-hero-bottom">
                <div class="ei-auth-feature">
                    <span class="ei-auth-feature-icon"><i class="ti ti-container"></i></span>
                    <div>
                        <strong>Manifest &amp; import massal</strong>
                        <span>Catat barang kontainer lewat Excel/CSV dalam sekali unggah.</span>
                    </div>
                </div>
                <div class="ei-auth-feature">
                    <span class="ei-auth-feature-icon"><i class="ti ti-arrows-exchange"></i></span>
                    <div>
                        <strong>Mutasi stok terkunci transaksi</strong>
                        <span>Stok masuk, keluar, dan opname tercatat rapi tanpa selisih.</span>
                    </div>
                </div>
                <div class="ei-auth-feature">
                    <span class="ei-auth-feature-icon"><i class="ti ti-shield-lock"></i></span>
                    <div>
                        <strong>Password atau passkey</strong>
                        <span>Gunakan password, atau passkey untuk masuk lebih cepat dan aman.</span>
                    </div>
                </div>

                <div class="ei-auth-hero-footer">
                    <span>&copy; {{ now()->year }} {{ config('dasher.brand.name') }}. Semua hak dilindungi.</span>
                    <span class="ei-auth-hero-status"><span></span> Sistem beroperasi normal</span>
                </div>
            </div>
        </section>

        <section class="ei-auth-panel">
            <div class="ei-auth-card">
                @yield('content')
            </div>
        </section>
    </main>

    <div class="ei-auth-theme-toggle position-fixed end-0 bottom-0 m-4">
        <x-theme-toggle button-class="btn btn-light btn-icon rounded-circle d-flex align-items-center shadow-sm" />
    </div>

    @stack('modals')

    @include('partials.scripts')
</body>
</html>
