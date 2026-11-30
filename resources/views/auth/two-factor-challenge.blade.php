@extends('layouts.auth')

@section('title', 'Verifikasi Dua Langkah')

@section('content')
    <div class="mb-4">
        <div class="ei-eyebrow">Keamanan akun</div>
        <h2 class="h3 mb-1">Verifikasi dua langkah</h2>
        <p class="text-secondary mb-0">
            Masukkan kode 6 digit dari aplikasi authenticator Anda, atau gunakan salah satu kode pemulihan.
        </p>
    </div>

    @if ($errors->any())
        <x-ui.alert type="danger">
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-ui.alert>
    @endif

    <form method="POST" action="{{ route('two-factor.login.store') }}">
        @csrf

        <div id="otp-panel">
            <label for="code" class="form-label">Kode Authenticator</label>
            <input type="text" name="code" id="code" inputmode="numeric" autocomplete="one-time-code"
                maxlength="6" pattern="[0-9]*" class="form-control ei-otp-input @error('code') is-invalid @enderror"
                placeholder="000000" autofocus>
            @error('code')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div id="recovery-panel" class="d-none">
            <label for="recovery_code" class="form-label">Kode Pemulihan</label>
            <input type="text" name="recovery_code" id="recovery_code" autocomplete="one-time-code"
                class="form-control mono @error('recovery_code') is-invalid @enderror"
                placeholder="xxxxx-xxxxx">
            @error('recovery_code')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2 mt-4">Verifikasi &amp; Masuk</button>
    </form>

    <div class="text-center mt-4">
        <button type="button" class="btn btn-link btn-sm text-decoration-none" id="toggle-recovery">
            Gunakan kode pemulihan
        </button>
        <span class="text-muted">·</span>
        <a href="{{ route('login') }}" class="small">Kembali ke login</a>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const toggle = document.querySelector('#toggle-recovery');
            const otpPanel = document.querySelector('#otp-panel');
            const recoveryPanel = document.querySelector('#recovery-panel');
            const code = document.querySelector('#code');
            const recovery = document.querySelector('#recovery_code');

            toggle?.addEventListener('click', function () {
                const usingRecovery = recoveryPanel.classList.contains('d-none');

                otpPanel.classList.toggle('d-none', usingRecovery);
                recoveryPanel.classList.toggle('d-none', !usingRecovery);
                toggle.textContent = usingRecovery ? 'Gunakan kode authenticator' : 'Gunakan kode pemulihan';

                (usingRecovery ? recovery : code)?.focus();
            });

            code?.addEventListener('input', function () {
                this.value = this.value.replace(/\D/g, '').slice(0, 6);
            });
        });
    </script>
@endpush
