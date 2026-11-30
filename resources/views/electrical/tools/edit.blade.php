@extends('layouts.app')

@section('title', 'Edit Alat Kelistrikan')

@section('content')
    <div class="ei-page-header">
        <div>
            <div class="ei-eyebrow">Operasional Elektrikal</div>
            <h1 class="mb-0 mono">{{ $tool->tool_code }}</h1>
            <p class="mb-0 text-secondary">Perbarui data alat, stok total, atau status operasional.</p>
        </div>
        <a href="{{ route('electrical.tools.show', $tool) }}" class="btn btn-white border">
            <i class="ti ti-arrow-left me-1"></i> Detail
        </a>
    </div>

    <form method="POST" action="{{ route('electrical.tools.update', $tool) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('electrical.tools._form', ['tool' => $tool])
    </form>
@endsection
