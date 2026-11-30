@extends('layouts.guest')

@section('title', '419 - Sesi Kedaluwarsa')

@section('content')
    <x-error-page
        code="419"
        title="Sesi kedaluwarsa"
        message="Halaman terlalu lama dibiarkan. Silakan muat ulang halaman lalu coba lagi."
    />
@endsection
