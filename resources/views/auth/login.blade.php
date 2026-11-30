@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
    <main class="min-vh-100 d-flex align-items-center justify-content-center p-4">
        <div class="w-100" style="max-width: 440px">
            <div class="text-center mb-6">
                <a href="{{ url('/') }}" class="d-inline-flex align-items-center gap-2 text-inherit text-decoration-none">
                    <img src="{{ asset(config('dasher.brand.logo')) }}" alt="" width="36" height="36">
                    <span class="fs-3 fw-bold">{{ config('dasher.brand.name') }}</span>
                </a>

                <p class="text-secondary mt-3 mb-0">Masuk untuk melanjutkan ke dashboard.</p>
            </div>

            <x-ui.card body-class="p-4 p-lg-5">
                @if (session('status'))
                    <x-ui.alert type="success">{{ session('status') }}</x-ui.alert>
                @endif

                <form method="POST" action="{{ route('login') }}">
                    @csrf

                    <x-ui.input
                        name="email"
                        label="Email"
                        type="email"
                        autocomplete="email"
                        placeholder="nama@email.com"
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
                            <input class="form-check-input" type="checkbox" name="remember" id="remember"
                                value="1" @checked(old('remember'))>
                            <label class="form-check-label" for="remember">Ingat saya</label>
                        </div>

                        <a href="{{ route('password.request') }}" class="small">Lupa password?</a>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">Masuk</button>
                </form>

                <p class="text-center text-secondary mt-4 mb-0">
                    Belum punya akun?
                    <a href="{{ route('register') }}">Daftar</a>
                </p>
            </x-ui.card>
        </div>
    </main>
@endsection
