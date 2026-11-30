@extends('layouts.app')

@section('title', 'Kontainer Baru')

@section('content')
    <div class="ei-page-header">
        <div>
            <div class="ei-eyebrow">Inventaris Kontainer</div>
            <h1>Kontainer Baru</h1>
            <p class="mb-0 text-secondary">Catat kedatangan kontainer dan unggah dokumen manifest.</p>
        </div>
        <a href="{{ route('warehouse.containers.index') }}" class="btn btn-white border">
            <i class="ti ti-arrow-left me-1"></i> Kembali
        </a>
    </div>

    <div class="card card-lg">
        <div class="card-body">
            <form method="POST" action="{{ route('warehouse.containers.store') }}" enctype="multipart/form-data">
                @csrf
                @include('warehouse.containers._form')
            </form>
        </div>
    </div>
@endsection
