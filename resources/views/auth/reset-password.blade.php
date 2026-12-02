@extends('layouts.auth')

@section('title', 'Reset Password')

@section('content')
    <div class="mb-4">
        <div class="ei-eyebrow">Pemulihan akun</div>
        <h2 class="h3 mb-1">Buat password baru</h2>
        <p class="text-secondary mb-0">Password minimal 10 karakter dengan huruf besar, huruf kecil, angka, dan simbol.</p>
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

    <form method="POST" action="{{ route('password.update') }}">
        @csrf

        <input type="hidden" name="token" value="{{ $request->route('token') }}">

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

        <button type="submit" class="btn btn-primary w-100 py-2">Simpan Password Baru</button>
    </form>

    <p class="text-center mt-4 mb-0">
        <a href="{{ route('login') }}" class="small fw-semibold">Kembali ke halaman masuk</a>
    </p>
@endsection
