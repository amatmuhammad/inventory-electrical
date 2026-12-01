@extends('layouts.auth')

@section('title', 'Masuk')

@section('content')
    <div class="mb-4">
        <div class="ei-eyebrow">Selamat datang kembali</div>
        <h2 class="h3 mb-1">Masuk dengan passkey</h2>
        <p class="text-secondary mb-0">
            Gunakan passkey yang sudah terdaftar pada perangkat Anda. Tidak perlu email atau password.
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

    <div class="form-check mb-4">
        <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1" @checked(old('remember'))>
        <label class="form-check-label small" for="remember">Ingat saya di perangkat ini</label>
    </div>

    <button type="button" class="btn btn-primary w-100 py-2" data-passkey-login>
        <i class="ti ti-fingerprint me-1 fs-5"></i> Masuk dengan Passkey
    </button>

    <p class="text-center text-secondary small mt-4 mb-0">
        Belum punya passkey? Hubungi Super Admin untuk mendapatkan link pendaftaran perangkat.
    </p>
@endsection
