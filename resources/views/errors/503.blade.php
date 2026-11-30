@extends('layouts.guest')

@section('title', '503 - Sedang Maintenance')

@section('content')
    <x-error-page
        code="503"
        title="Sedang maintenance"
        message="Aplikasi sedang dalam perawatan. Silakan kembali lagi beberapa saat lagi."
    />
@endsection
