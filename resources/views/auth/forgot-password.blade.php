@extends('layouts.guest')

@section('title', 'Lupa Password')

@section('content')
    <main class="min-vh-100 d-flex align-items-center justify-content-center p-4">
        <div class="w-100" style="max-width: 440px">
            <div class="text-center mb-6">
                <a href="{{ url('/') }}" class="d-inline-flex align-items-center gap-2 text-inherit text-decoration-none">
                    <img src="{{ asset(config('dasher.brand.logo')) }}" alt="" width="36" height="36">
                    <span class="fs-3 fw-bold">{{ config('dasher.brand.name') }}</span>
                </a>

                <p class="text-secondary mt-3 mb-0">
                    Masukkan email kamu. Kami akan mengirim link untuk membuat password baru.
                </p>
            </div>

            <x-ui.card body-class="p-4 p-lg-5">
                @if (session('status'))
                    <x-ui.alert type="success">{{ session('status') }}</x-ui.alert>
                @endif

                <form method="POST" action="{{ route('password.email') }}">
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

                    <button type="submit" class="btn btn-primary w-100">Kirim Link Reset</button>
                </form>

                <p class="text-center text-secondary mt-4 mb-0">
                    <a href="{{ route('login') }}">Kembali ke halaman masuk</a>
                </p>
            </x-ui.card>
        </div>
    </main>
@endsection
