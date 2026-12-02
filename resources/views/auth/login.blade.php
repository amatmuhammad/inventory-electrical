@extends('layouts.auth')

@section('title', 'Masuk')

@section('content')
    <div class="mb-4">
        <div class="ei-eyebrow">Selamat datang kembali</div>
        <h2 class="h3 mb-1">Masuk ke akun Anda</h2>
        <p class="text-secondary mb-0">
            Gunakan email dan password yang terdaftar, atau masuk lebih cepat dengan passkey.
        </p>
    </div>

    <div data-passkey-autofill></div>

    @if (session('status'))
        <x-ui.alert type="success">{{ session('status') }}</x-ui.alert>
    @endif

    @if (request()->boolean('enrolled'))
        <x-ui.alert type="success">Passkey berhasil didaftarkan. Silakan masuk menggunakan passkey tersebut.</x-ui.alert>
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

    <div id="passkey-error" class="alert alert-danger border-0 d-none" role="alert"></div>

    <form method="POST" action="{{ route('login') }}" class="mt-3">
        @csrf

        <x-ui.input
            name="email"
            label="Email"
            type="email"
            autocomplete="username webauthn"
            placeholder="nama@e-inventory.local"
            required
            autofocus
        />

        <x-ui.input
            name="password"
            label="Password"
            type="password"
            autocomplete="current-password"
            placeholder="Masukkan password"
            required
        />

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1" @checked(old('remember'))>
                <label class="form-check-label small" for="remember">Ingat saya di perangkat ini</label>
            </div>

            <a href="{{ route('password.request') }}" class="small fw-semibold">Lupa password?</a>
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2">
            <i class="ti ti-login-2 me-1"></i> Masuk
        </button>
    </form>

    <div class="d-flex align-items-center gap-3 my-4">
        <span class="ei-divider flex-grow-1"></span>
        <span class="text-muted small">atau</span>
        <span class="ei-divider flex-grow-1"></span>
    </div>

    <button type="button" class="btn btn-white border w-100 py-2" data-passkey-login>
        <i class="ti ti-fingerprint me-1 fs-5"></i> Masuk dengan Passkey
    </button>

    <p class="text-center text-secondary small mt-4 mb-0">
        Passkey bersifat opsional. Hubungi Super Admin untuk mendapatkan link pendaftaran perangkat.
    </p>
@endsection
