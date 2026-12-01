@extends('layouts.auth')

@section('title', 'Daftarkan Passkey')

@section('content')
    <div class="mb-4">
        <div class="ei-eyebrow">Aktivasi Akun</div>
        <h2 class="h3 mb-1">Daftarkan passkey</h2>
        <p class="text-secondary mb-0">
            Akun <strong>{{ $user->email }}</strong> belum memiliki passkey. Daftarkan perangkat ini untuk bisa masuk.
        </p>
    </div>

    @if (session('status'))
        <x-ui.alert type="success">{{ session('status') }}</x-ui.alert>
    @endif

    <div id="passkey-error" class="alert alert-danger border-0 d-none" role="alert"></div>

    @php
        $passkeyHost = request()->getHost();
        $passkeySecure = request()->isSecure() || in_array($passkeyHost, ['localhost', '127.0.0.1', '[::1]'], true);
    @endphp

    @unless ($passkeySecure)
        <div class="alert alert-warning border-0">
            <i class="ti ti-alert-triangle me-1"></i>
            Passkey memerlukan koneksi aman. Buka link ini melalui <strong>HTTPS</strong> atau
            <strong>http://localhost</strong>.
        </div>
    @endunless

    <div class="mb-3">
        <label for="passkey-name" class="form-label">Nama perangkat</label>
        <input type="text" id="passkey-name" class="form-control" placeholder="Contoh: Laptop Kantor"
            autocomplete="off" autofocus>
    </div>

    <button type="button" class="btn btn-primary w-100 py-2" data-passkey-enroll
        data-name-input="#passkey-name" data-options-url="{{ $optionsUrl }}" data-submit-url="{{ $storeUrl }}">
        <i class="ti ti-fingerprint me-1 fs-5"></i> Daftarkan Passkey
    </button>

    <p class="text-center text-secondary small mt-4 mb-0">
        Gunakan Windows Hello, Touch ID, Face ID, atau kunci keamanan. Link ini berlaku 30 menit.
    </p>
@endsection
