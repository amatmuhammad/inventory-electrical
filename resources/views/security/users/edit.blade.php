@extends('layouts.app')

@section('title', 'Edit Pengguna')

@section('content')
    <div class="ei-page-header">
        <div>
            <div class="ei-eyebrow">Manajemen Pengguna</div>
            <h1>Edit Pengguna</h1>
            <p class="mb-0 text-secondary">Perbarui profil, role, divisi, atau status akun {{ $user->name }}.</p>
        </div>
        <a href="{{ route('security.users.index') }}" class="btn btn-white border">
            <i class="ti ti-arrow-left me-1"></i> Kembali
        </a>
    </div>

    <div class="card card-lg">
        <div class="card-body">
            <form method="POST" action="{{ route('security.users.update', $user) }}">
                @csrf
                @method('PUT')
                @include('security.users._form', ['user' => $user])
            </form>
        </div>
    </div>
@endsection
