@extends('layouts.app')

@section('title', 'Tambah Alat Kelistrikan')

@section('content')
    <div class="ei-page-header">
        <div>
            <div class="ei-eyebrow">Operasional Elektrikal</div>
            <h1>Tambah Alat Kelistrikan</h1>
            <p class="mb-0 text-secondary">Daftarkan alat baru beserta kode unik untuk QR Code.</p>
        </div>
        <a href="{{ route('electrical.tools.index') }}" class="btn btn-white border">
            <i class="ti ti-arrow-left me-1"></i> Katalog
        </a>
    </div>

    <form method="POST" action="{{ route('electrical.tools.store') }}" enctype="multipart/form-data">
        @csrf
        @include('electrical.tools._form')
    </form>
@endsection
