@extends('layouts.auth')

@section('title', 'Konfirmasi Password')

@section('content')
    <div class="mb-4">
        <div class="ei-eyebrow">Area aman</div>
        <h2 class="h3 mb-1">Konfirmasi password</h2>
        <p class="text-secondary mb-0">
            Untuk alasan keamanan, masukkan kembali password Anda sebelum melanjutkan.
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

    <form method="POST" action="{{ route('password.confirm.store') }}">
        @csrf

        <x-ui.input
            name="password"
            label="Password"
            type="password"
            autocomplete="current-password"
            placeholder="Masukkan password Anda"
            required
            autofocus
        />

        <button type="submit" class="btn btn-primary w-100 py-2 mt-2">Konfirmasi</button>
    </form>
@endsection
