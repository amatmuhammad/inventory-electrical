@extends('layouts.app')

@section('title', 'Edit Kontainer')

@section('content')
    <div class="ei-page-header">
        <div>
            <div class="ei-eyebrow">Inventaris Kontainer</div>
            <h1>Edit Kontainer</h1>
            <p class="mb-0 text-secondary">
                Perbarui data kontainer <span class="mono fw-semibold">{{ $container->container_number }}</span>.
            </p>
        </div>
        <a href="{{ route('warehouse.containers.show', $container) }}" class="btn btn-white border">
            <i class="ti ti-arrow-left me-1"></i> Kembali
        </a>
    </div>

    <div class="card card-lg">
        <div class="card-body">
            <form method="POST" action="{{ route('warehouse.containers.update', $container) }}"
                enctype="multipart/form-data">
                @csrf
                @method('PUT')
                @include('warehouse.containers._form', ['container' => $container])
            </form>
        </div>
    </div>
@endsection
