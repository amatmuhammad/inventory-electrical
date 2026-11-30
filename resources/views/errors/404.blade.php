@extends('layouts.guest')

@section('title', '404 - Halaman Tidak Ditemukan')

@section('content')
    <x-error-page
        code="404"
        title="Halaman tidak ditemukan"
        message="Halaman yang kamu cari tidak tersedia atau sudah dipindahkan."
    />
@endsection
