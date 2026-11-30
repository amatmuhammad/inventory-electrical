@extends('layouts.guest')

@section('title', 'Daftar')

@section('content')
    <main class="min-vh-100 d-flex align-items-center justify-content-center p-4">
        <div class="w-100" style="max-width: 480px">
            <div class="text-center mb-6">
                <a href="{{ url('/') }}" class="d-inline-flex align-items-center gap-2 text-inherit text-decoration-none">
                    <img src="{{ asset(config('dasher.brand.logo')) }}" alt="" width="36" height="36">
                    <span class="fs-3 fw-bold">{{ config('dasher.brand.name') }}</span>
                </a>

                <p class="text-secondary mt-3 mb-0">Buat akun baru untuk mulai menggunakan aplikasi.</p>
            </div>

            <x-ui.card body-class="p-4 p-lg-5">
                <form method="POST" action="{{ route('register') }}">
                    @csrf

                    <x-ui.input
                        name="name"
                        label="Nama"
                        autocomplete="name"
                        placeholder="Nama lengkap"
                        required
                        autofocus
                    />

                    <x-ui.input
                        name="email"
                        label="Email"
                        type="email"
                        autocomplete="email"
                        placeholder="nama@email.com"
                        required
                    />

                    <x-ui.input
                        name="password"
                        label="Password"
                        type="password"
                        autocomplete="new-password"
                        placeholder="Minimal 8 karakter"
                        required
                    />

                    <x-ui.input
                        name="password_confirmation"
                        label="Konfirmasi Password"
                        type="password"
                        autocomplete="new-password"
                        placeholder="Ulangi password"
                        required
                    />

                    <button type="submit" class="btn btn-primary w-100">Daftar</button>
                </form>

                <p class="text-center text-secondary mt-4 mb-0">
                    Sudah punya akun?
                    <a href="{{ route('login') }}">Masuk</a>
                </p>
            </x-ui.card>
        </div>
    </main>
@endsection
