@extends('layouts.auth')

@section('title', 'Masuk')

@section('content')
    <div class="ei-login">
        <div class="ei-auth-mobile-brand d-lg-none">
            <a href="{{ url('/') }}" class="d-inline-flex align-items-center gap-2 text-decoration-none">
                <span class="ei-brand-mark">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M13 2L4.5 13.5H11l-1 8.5L19.5 10.5H13z" />
                    </svg>
                </span>
                <span>
                    <span class="d-block fw-bold text-body lh-1">{{ config('dasher.brand.name') }}</span>
                    <span class="ei-brand-sub">Warehouse &amp; Electrical</span>
                </span>
            </a>
        </div>

        <header class="ei-login-heading">
            <span class="ei-eyebrow"><i class="ti ti-shield-lock me-1"></i> Akses aman</span>
            <h2>Selamat datang kembali</h2>
            <p>Masuk untuk melanjutkan ke ruang kerja inventaris Anda.</p>
        </header>

        @if (session('status'))
            <x-ui.alert type="success">{{ session('status') }}</x-ui.alert>
        @endif

        @if (request()->boolean('enrolled'))
            <x-ui.alert type="success">
                Passkey berhasil didaftarkan. Sekarang Anda bisa masuk lebih cepat dengan passkey.
            </x-ui.alert>
        @endif

        @if ($errors->any())
            <x-ui.alert type="danger">
                <ul class="mb-0 ps-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif

        <div id="passkey-error" class="alert alert-danger border-0 d-none" role="alert" aria-live="polite"></div>

        <div data-passkey-autofill class="d-none" aria-hidden="true"></div>

        <form method="POST" action="{{ route('login') }}" class="ei-login-form mt-3">
            @csrf

            <div class="ei-auth-field">
                <label for="email" class="form-label">Email</label>
                <div class="ei-auth-input">
                    <i class="ti ti-mail" aria-hidden="true"></i>
                    <input type="email" name="email" id="email"
                        class="form-control @error('email') is-invalid @enderror"
                        value="{{ old('email') }}" placeholder="nama@perusahaan.com"
                        autocomplete="username webauthn" inputmode="email" required autofocus
                        @error('email') aria-invalid="true" @enderror>
                </div>
                @error('email')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>

            <div class="ei-auth-field">
                <div class="d-flex align-items-center justify-content-between gap-2">
                    <label for="password" class="form-label mb-0">Password</label>
                    <a href="{{ route('password.request') }}" class="ei-auth-link small">Lupa password?</a>
                </div>
                <div class="ei-auth-input">
                    <i class="ti ti-lock" aria-hidden="true"></i>
                    <input type="password" name="password" id="password"
                        class="form-control ei-password-input @error('password') is-invalid @enderror"
                        placeholder="Masukkan password" autocomplete="current-password" required
                        @error('password') aria-invalid="true" @enderror>
                    <button type="button" class="ei-password-toggle" data-password-toggle data-target="#password"
                        aria-label="Tampilkan password" aria-pressed="false">
                        <i class="ti ti-eye" aria-hidden="true"></i>
                    </button>
                </div>
                @error('password')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 my-4">
                <div class="form-check mb-0">
                    <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1"
                        @checked(old('remember'))>
                    <label class="form-check-label small" for="remember">Ingat saya di perangkat ini</label>
                </div>
                <span class="ei-login-mini-note">
                    <i class="ti ti-lock me-1"></i> Koneksi terenkripsi
                </span>
            </div>

            <button type="submit" class="btn btn-primary ei-login-submit w-100">
                <span>Masuk ke Dashboard</span>
                <i class="ti ti-arrow-right" aria-hidden="true"></i>
            </button>
        </form>

        <div class="ei-login-divider">
            <span>atau masuk lebih cepat</span>
        </div>

        <div class="ei-passkey-card">
            <div class="ei-passkey-card-head">
                <span class="ei-passkey-icon">
                    <i class="ti ti-fingerprint" aria-hidden="true"></i>
                </span>
                <div class="ei-passkey-copy">
                    <div class="ei-passkey-title">Gunakan passkey</div>
                    <div class="ei-passkey-status" data-passkey-status aria-live="polite">
                        Windows Hello, Touch ID, Face ID, atau kunci keamanan.
                    </div>
                </div>
            </div>

            <button type="button" class="btn ei-passkey-button w-100" data-passkey-login
                data-error-target="#passkey-error">
                <i class="ti ti-fingerprint" aria-hidden="true"></i>
                <span>Masuk dengan Passkey</span>
            </button>
        </div>

        <p class="ei-login-note">
            Passkey bersifat opsional. Jika belum mendaftarkan perangkat, hubungi Super Admin untuk
            mendapatkan link pendaftaran passkey.
        </p>

        <div class="ei-login-trust">
            <span><i class="ti ti-shield-check" aria-hidden="true"></i> Akses berbasis peran</span>
            <span><i class="ti ti-history" aria-hidden="true"></i> Aktivitas diaudit</span>
        </div>
    </div>
@endsection
