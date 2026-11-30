@extends('layouts.guest')

@section('title', 'Reset Password')

@section('content')
    <main class="min-vh-100 d-flex align-items-center justify-content-center p-4">
        <div class="w-100" style="max-width: 440px">
            <div class="text-center mb-6">
                <a href="{{ url('/') }}" class="d-inline-flex align-items-center gap-2 text-inherit text-decoration-none">
                    <img src="{{ asset(config('dasher.brand.logo')) }}" alt="" width="36" height="36">
                    <span class="fs-3 fw-bold">{{ config('dasher.brand.name') }}</span>
                </a>

                <p class="text-secondary mt-3 mb-0">Buat password baru untuk akun kamu.</p>
            </div>

            <x-ui.card body-class="p-4 p-lg-5">
                <form method="POST" action="{{ route('password.store') }}">
                    @csrf

                    <input type="hidden" name="token" value="{{ $token }}">

                    <x-ui.input
                        name="email"
                        label="Email"
                        type="email"
                        autocomplete="email"
                        :value="$request->email"
                        required
                    />

                    <x-ui.input
                        name="password"
                        label="Password Baru"
                        type="password"
                        autocomplete="new-password"
                        placeholder="Minimal 8 karakter"
                        required
                        autofocus
                    />

                    <x-ui.input
                        name="password_confirmation"
                        label="Konfirmasi Password Baru"
                        type="password"
                        autocomplete="new-password"
                        placeholder="Ulangi password baru"
                        required
                    />

                    <button type="submit" class="btn btn-primary w-100">Simpan Password Baru</button>
                </form>
            </x-ui.card>
        </div>
    </main>
@endsection
