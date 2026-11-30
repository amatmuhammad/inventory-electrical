@extends('layouts.auth')

@section('title', 'Lupa Password')

@section('content')
    <div class="mb-4">
        <div class="ei-eyebrow">Pemulihan akun</div>
        <h2 class="h3 mb-1">Lupa password?</h2>
        <p class="text-secondary mb-0">
            Masukkan email terdaftar. Kami akan mengirim tautan untuk membuat password baru.
        </p>
    </div>

    @if (session('status'))
        <x-ui.alert type="success">{{ session('status') }}</x-ui.alert>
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

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <x-ui.input
            name="email"
            label="Email"
            type="email"
            autocomplete="email"
            placeholder="nama@e-inventory.local"
            required
            autofocus
        />

        <button type="submit" class="btn btn-primary w-100 py-2">Kirim Tautan Reset</button>
    </form>

    <p class="text-center mt-4 mb-0">
        <a href="{{ route('login') }}" class="small fw-semibold">Kembali ke halaman masuk</a>
    </p>
@endsection
