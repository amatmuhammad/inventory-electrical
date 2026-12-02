@extends('layouts.app')

@section('title', 'Keamanan Akun')

@section('content')
    <div class="ei-page-header">
        <div>
            <div class="ei-eyebrow">Keamanan &amp; Audit</div>
            <h1>Keamanan Akun</h1>
            <p class="mb-0 text-secondary">Kelola password, passkey, dan sesi aktif Anda.</p>
        </div>
        <a href="{{ route('dashboard') }}" class="btn btn-white border">
            <i class="ti ti-arrow-left me-1"></i> Kembali
        </a>
    </div>

    @if (session('warning'))
        <x-ui.alert type="warning">{{ session('warning') }}</x-ui.alert>
    @endif

    @if (session('status') && session('status') !== 'password-updated')
        <x-ui.alert type="success">{{ session('status') }}</x-ui.alert>
    @endif

    @if (session('error'))
        <x-ui.alert type="danger">{{ session('error') }}</x-ui.alert>
    @endif

    <div class="row g-6">
        <div class="col-xl-7">
            {{-- Identitas --}}
            <div class="card card-lg mb-6">
                <div class="card-body">
                    <div class="d-flex flex-wrap align-items-center gap-4">
                        <span class="ei-avatar ei-avatar-lg">{{ $user->initials() }}</span>
                        <div class="flex-grow-1">
                            <h5 class="mb-1">{{ $user->name }}</h5>
                            <div class="text-secondary small mb-2">{{ $user->email }}</div>
                            <div class="d-flex flex-wrap gap-2">
                                <span class="ei-pill" data-tone="info">{{ $user->primaryRoleLabel() }}</span>
                                <span class="ei-division-badge" data-division="{{ $user->division()->value }}">
                                    <i class="ti ti-{{ $user->division()->icon() }}"></i>
                                    {{ $user->division()->label() }}
                                </span>
                                @if ($user->employee_id)
                                    <span class="ei-pill" data-tone="secondary mono">{{ $user->employee_id }}</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Passkeys --}}
            <div class="card card-lg mb-6">
                <div class="card-header border-bottom px-4 py-3">
                    <h5 class="mb-0"><i class="ti ti-fingerprint me-1"></i> Passkey</h5>
                    <small class="text-secondary">Opsi login cepat memakai biometrik / kunci perangkat</small>
                </div>
                <div class="card-body">
                    @php
                        $passkeyHost = request()->getHost();
                        $passkeySecure = request()->isSecure() || in_array($passkeyHost, ['localhost', '127.0.0.1', '[::1]'], true);
                    @endphp

                    <div id="passkey-error" class="alert alert-danger border-0 d-none"></div>

                    @unless ($passkeySecure)
                        <div class="alert alert-warning border-0">
                            <i class="ti ti-alert-triangle me-1"></i>
                            Passkey memerlukan koneksi aman. Buka aplikasi melalui <strong>HTTPS</strong> atau
                            <strong>http://localhost</strong>, bukan alamat HTTP biasa.
                            <div class="small mt-1">
                                Domain WebAuthn saat ini: <code>{{ config('passkeys.relying_party_id') }}</code>
                            </div>
                        </div>
                    @endunless

                    @if ($passkeys->isEmpty())
                        <x-ui.empty-state icon="fingerprint" title="Belum ada passkey"
                            description="Daftarkan perangkat untuk login lebih cepat dan aman." />
                    @else
                        <div class="list-group list-group-flush mb-4">
                            @foreach ($passkeys as $passkey)
                                <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="ei-stat-icon" data-tone="teal" style="width:38px;height:38px;font-size:1rem">
                                            <i class="ti ti-device-laptop"></i>
                                        </span>
                                        <div>
                                            <div class="fw-semibold small">{{ $passkey->name }}</div>
                                            <div class="text-secondary" style="font-size:.75rem">
                                                {{ $passkey->authenticator ?? 'Perangkat' }} ·
                                                Ditambahkan {{ $passkey->created_at?->diffForHumans() }}
                                                @if ($passkey->last_used_at)
                                                    · Terakhir dipakai {{ $passkey->last_used_at->diffForHumans() }}
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                    <form method="POST" action="{{ route('passkey.destroy', $passkey) }}"
                                        onsubmit="return confirm('Hapus passkey ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                            <i class="ti ti-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <div class="d-flex flex-wrap gap-2 align-items-end">
                        <div class="flex-grow-1" style="min-width:220px">
                            <label for="passkey-name" class="form-label">Nama perangkat baru</label>
                            <input type="text" id="passkey-name" class="form-control" placeholder="Contoh: Laptop Kantor">
                        </div>
                        <button type="button" class="btn btn-primary" data-passkey-register data-name-input="#passkey-name">
                            <i class="ti ti-plus me-1"></i> Tambah Passkey
                        </button>
                    </div>

                    @if ($passkeys->count() === 1)
                        <div class="alert alert-info border-0 mt-4 mb-0">
                            <i class="ti ti-info-circle me-1"></i>
                            Disarankan mendaftarkan minimal dua passkey (misalnya laptop dan ponsel) agar tetap bisa masuk
                            jika satu perangkat hilang.
                        </div>
                    @endif
                </div>
            </div>

            {{-- Password --}}
            <div class="card card-lg">
                <div class="card-header border-bottom px-4 py-3">
                    <h5 class="mb-0"><i class="ti ti-key me-1"></i> Ubah Password</h5>
                    <small class="text-secondary">Minimal 10 karakter, kombinasikan huruf besar/kecil, angka, dan simbol</small>
                </div>
                <div class="card-body">
                    @if (session('status') === 'password-updated')
                        <x-ui.alert type="success">Password berhasil diperbarui.</x-ui.alert>
                    @endif

                    <form method="POST" action="{{ route('user-password.update') }}">
                        @csrf
                        @method('PUT')

                        <x-ui.input name="current_password" label="Password Saat Ini" type="password"
                            autocomplete="current-password" required />

                        <div class="row">
                            <div class="col-md-6">
                                <x-ui.input name="password" label="Password Baru" type="password"
                                    autocomplete="new-password" required />
                            </div>
                            <div class="col-md-6">
                                <x-ui.input name="password_confirmation" label="Konfirmasi Password Baru" type="password"
                                    autocomplete="new-password" required />
                            </div>
                        </div>

                        @error('current_password')
                            <div class="text-danger small mb-2">{{ $message }}</div>
                        @enderror

                        <button type="submit" class="btn btn-primary">Simpan Password</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-xl-5">
            {{-- Sesi aktif --}}
            <div class="card card-lg mb-6">
                <div class="card-header border-bottom px-4 py-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="ti ti-devices me-1"></i> Sesi Aktif</h5>
                        <span class="ei-pill" data-tone="secondary">{{ $sessions->count() }} sesi</span>
                    </div>
                </div>
                <div class="card-body">
                    <div class="list-group list-group-flush mb-4">
                        @foreach ($sessions as $session)
                            <div class="list-group-item px-0 d-flex justify-content-between align-items-start gap-3">
                                <div>
                                    <div class="fw-semibold small">
                                        {{ $session->browser }} · {{ $session->platform }}
                                        @if ($session->is_current)
                                            <span class="ei-pill ms-1" data-tone="success">Sesi ini</span>
                                        @endif
                                    </div>
                                    <div class="text-secondary" style="font-size:.75rem">
                                        IP {{ $session->ip_address ?: '-' }} · Aktif {{ $session->last_activity->diffForHumans() }}
                                    </div>
                                </div>
                                @unless ($session->is_current)
                                    <form method="POST" action="{{ route('security.sessions.destroy', $session->id) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Akhiri sesi">
                                            <i class="ti ti-x"></i>
                                        </button>
                                    </form>
                                @endunless
                            </div>
                        @endforeach
                    </div>

                    <form method="POST" action="{{ route('security.logout-others') }}"
                        onsubmit="return confirm('Akhiri semua sesi lain? Perangkat lain harus login ulang.')">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger w-100">
                            <i class="ti ti-logout me-1"></i> Akhiri Semua Sesi Lain
                        </button>
                    </form>
                </div>
            </div>

            {{-- Tips --}}
            <div class="card card-lg">
                <div class="card-body">
                    <h5 class="mb-3"><i class="ti ti-bulb me-1"></i> Tips Keamanan</h5>
                    <ul class="text-secondary small ps-3 mb-0 d-flex flex-column gap-2">
                        <li>Gunakan password yang kuat dan unik, atau passkey untuk login tanpa mengetik password.</li>
                        <li>Daftarkan lebih dari satu passkey agar tidak kehilangan akses.</li>
                        <li>Selalu akhiri sesi pada perangkat publik.</li>
                        <li>Laporkan aktivitas mencurigakan ke Super Admin.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
@endsection
