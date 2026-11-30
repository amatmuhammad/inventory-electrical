@extends('layouts.guest')

@section('title', '429 - Terlalu Banyak Permintaan')

@section('content')
    <x-error-page
        code="429"
        title="Terlalu banyak permintaan"
        message="Kamu mengirim terlalu banyak permintaan. Tunggu sebentar lalu coba lagi."
    />
@endsection
