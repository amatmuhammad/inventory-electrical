@extends('layouts.app')

@section('title', 'Tambah Pengguna')

@section('content')
    <div class="ei-page-header">
        <div>
            <div class="ei-eyebrow">Manajemen Pengguna</div>
            <h1>Tambah Pengguna</h1>
            <p class="mb-0 text-secondary">Buat akun baru dan tentukan role serta divisinya.</p>
        </div>
        <a href="{{ route('security.users.index') }}" class="btn btn-white border">
            <i class="ti ti-arrow-left me-1"></i> Kembali
        </a>
    </div>

    <div class="card card-lg">
        <div class="card-body">
            <form method="POST" action="{{ route('security.users.store') }}">
                @csrf
                @include('security.users._form')
            </form>
        </div>
    </div>
@endsection
