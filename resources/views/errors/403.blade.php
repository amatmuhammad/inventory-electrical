@extends('layouts.guest')

@section('title', '403 - Akses Ditolak')

@section('content')
    <x-error-page
        code="403"
        title="Akses ditolak"
        message="Kamu tidak memiliki izin untuk membuka halaman ini."
    />
@endsection
