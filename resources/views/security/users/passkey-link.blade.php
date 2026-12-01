@extends('layouts.app')

@section('title', 'Link Pendaftaran Passkey')

@section('content')
    <div class="ei-page-header">
        <div>
            <div class="ei-eyebrow">Keamanan &amp; Audit</div>
            <h1>Link Pendaftaran Passkey</h1>
            <p class="mb-0 text-secondary">Bagikan link ini hanya kepada pengguna yang bersangkutan.</p>
        </div>
        <a href="{{ route('security.users.index') }}" class="btn btn-white border">
            <i class="ti ti-arrow-left me-1"></i> Kembali
        </a>
    </div>

    <div class="card card-lg">
        <div class="card-body">
            <div class="d-flex flex-wrap align-items-center gap-3 mb-4">
                <span class="ei-avatar">{{ $user->initials() }}</span>
                <div>
                    <h5 class="mb-1">{{ $user->name }}</h5>
                    <div class="text-secondary small">{{ $user->email }}</div>
                    <div class="text-secondary small">
                        {{ $user->passkeys()->count() }} passkey terdaftar
                    </div>
                </div>
            </div>

            <div class="alert alert-info border-0">
                <i class="ti ti-info-circle me-1"></i>
                Link berlaku 24 jam dan hanya bisa dipakai saat pengguna belum login. Setelah passkey terdaftar,
                pengguna dapat masuk melalui halaman login dengan passkey tersebut.
            </div>

            <label for="passkey-link" class="form-label">Link pendaftaran</label>
            <div class="input-group mb-3">
                <input type="text" id="passkey-link" class="form-control mono" value="{{ $url }}" readonly>
                <button type="button" class="btn btn-primary" id="copy-passkey-link">
                    <i class="ti ti-copy me-1"></i> Salin
                </button>
            </div>

            <a href="{{ $url }}" class="btn btn-white border" target="_blank" rel="noopener">
                <i class="ti ti-external-link me-1"></i> Buka Link
            </a>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.querySelector('#copy-passkey-link')?.addEventListener('click', async function () {
            const input = document.querySelector('#passkey-link');

            try {
                await navigator.clipboard.writeText(input.value);
                this.innerHTML = '<i class="ti ti-check me-1"></i> Tersalin';
            } catch (error) {
                input.select();
                document.execCommand('copy');
                this.innerHTML = '<i class="ti ti-check me-1"></i> Tersalin';
            }
        });
    </script>
@endpush
