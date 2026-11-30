@extends('layouts.guest')

@section('title', '500 - Kesalahan Server')

@section('content')
    <x-error-page
        code="500"
        title="Terjadi kesalahan"
        message="Server mengalami masalah saat memproses permintaan kamu. Silakan coba beberapa saat lagi."
    />
@endsection
