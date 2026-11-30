@extends('layouts.app')

@section('title', 'Keamanan Akun')

@section('content')
    <div class="ei-page-header">
        <div>
            <div class="ei-eyebrow">Keamanan &amp; Audit</div>
            <h1>Keamanan Akun</h1>
            <p class="mb-0 text-secondary">Kelola verifikasi dua langkah, passkey, password, dan sesi aktif Anda.</p>
        </div>
        <a href="{{ route('dashboard') }}" class="btn btn-white border">
            <i class="ti ti-arrow-left me-1"></i> Kembali
        </a>
    </div>

    @if (session('warning'))
        <x-ui.alert type="warning">{{ session('warning') }}</x-ui.alert>
    @endif

    @if ($user->requiresTwoFactor() && ! $user->hasConfirmedTwoFactor())
        <div class="alert alert-warning border-0 d-flex gap-3 align-items-start">
            <i class="ti ti-shield-exclamation fs-4"></i>
            <div>
                <strong>Akses dibatasi.</strong>
                Peran Anda mewajibkan verifikasi dua langkah. Selesaikan pengaturan 2FA di bawah untuk membuka seluruh modul.
            </div>
        </div>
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

            {{-- 2FA --}}
            <div class="card card-lg mb-6">
                <div class="card-header border-bottom px-4 py-3">
                    <div class="d-flex justify-content-between align-items-center gap-3">
                        <div>
                            <h5 class="mb-0"><i class="ti ti-shield-lock me-1"></i> Verifikasi Dua Langkah</h5>
                            <small class="text-secondary">Aplikasi authenticator (TOTP)</small>
                        </div>
                        @if ($user->hasConfirmedTwoFactor())
                            <span class="ei-pill" data-tone="success"><span class="ei-dot"></span> Aktif</span>
                        @elseif ($user->two_factor_secret)
                            <span class="ei-pill" data-tone="warning"><span class="ei-dot"></span> Menunggu konfirmasi</span>
                        @else
                            <span class="ei-pill" data-tone="danger"><span class="ei-dot"></span> Nonaktif</span>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    <div id="two-factor-error" class="alert alert-danger border-0 d-none"></div>

                    @if (! $user->two_factor_secret)
                        <p class="text-secondary">
                            Tambahkan lapisan keamanan kedua. Setelah diaktifkan, Anda akan diminta kode 6 digit setiap kali login.
                        </p>
                        <button type="button" class="btn btn-primary" id="enable-two-factor">
                            <i class="ti ti-lock me-1"></i> Aktifkan 2FA
                        </button>
                    @elseif (! $user->hasConfirmedTwoFactor())
                        <p class="text-secondary">
                            Pindai kode QR di bawah dengan aplikasi authenticator (Google Authenticator, Authy, Microsoft Authenticator),
                            lalu masukkan kode 6 digit untuk menyelesaikan pengaturan.
                        </p>

                        <div class="d-flex flex-wrap gap-4 align-items-start mb-4">
                            <div class="ei-qr">{!! $user->twoFactorQrCodeSvg() !!}</div>
                            <div class="flex-grow-1" style="min-width:220px">
                                <div class="ei-hint mb-1">Kunci manual (jika QR tidak terbaca)</div>
                                <code class="d-block p-2 rounded border mono small" style="word-break:break-all">
                                    {{ \Laravel\Fortify\Fortify::currentEncrypter()->decrypt($user->two_factor_secret) }}
                                </code>
                                <div class="ei-hint mt-3">Masukkan kode dari aplikasi:</div>
                                <div class="d-flex gap-2">
                                    <input type="text" id="two-factor-code" class="form-control ei-otp-input" maxlength="6"
                                        inputmode="numeric" placeholder="000000">
                                    <button type="button" class="btn btn-primary" id="confirm-two-factor">Konfirmasi</button>
                                </div>
                            </div>
                        </div>

                        <button type="button" class="btn btn-white border btn-sm" id="cancel-two-factor">
                            Batalkan pengaturan
                        </button>
                    @else
                        <p class="text-secondary mb-4">
                            2FA aktif sejak {{ $user->two_factor_confirmed_at?->translatedFormat('d M Y H:i') }}.
                            Simpan kode pemulihan Anda di tempat aman.
                        </p>

                        <div class="d-flex flex-wrap gap-2 mb-4">
                            <button type="button" class="btn btn-white border btn-sm" id="show-recovery-codes">
                                <i class="ti ti-key me-1"></i> Lihat kode pemulihan
                            </button>
                            <button type="button" class="btn btn-white border btn-sm" id="regenerate-recovery-codes">
                                <i class="ti ti-refresh me-1"></i> Buat ulang kode
                            </button>
                        </div>

                        <div id="recovery-codes" class="d-none">
                            <div class="ei-hint mb-2">Setiap kode hanya dapat dipakai satu kali.</div>
                            <div class="row g-2" id="recovery-codes-list"></div>
                        </div>

                        <hr class="my-4">

                        <button type="button" class="btn btn-outline-danger btn-sm" id="disable-two-factor">
                            Nonaktifkan 2FA
                        </button>
                    @endif
                </div>
            </div>

            {{-- Passkeys --}}
            <div class="card card-lg mb-6">
                <div class="card-header border-bottom px-4 py-3">
                    <h5 class="mb-0"><i class="ti ti-fingerprint me-1"></i> Passkey</h5>
                    <small class="text-secondary">Login tanpa password memakai biometrik / kunci perangkat</small>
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
                </div>
            </div>

            {{-- Password --}}
            <div class="card card-lg">
                <div class="card-header border-bottom px-4 py-3">
                    <h5 class="mb-0"><i class="ti ti-key me-1"></i> Ubah Password</h5>
                    <small class="text-secondary">Minimal 8 karakter, kombinasikan huruf, angka, dan simbol</small>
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

                    <form method="POST" action="{{ route('security.logout-others') }}">
                        @csrf
                        <label for="logout_password" class="form-label">Konfirmasi password untuk mengakhiri semua sesi lain</label>
                        <div class="d-flex gap-2">
                            <input type="password" name="password" id="logout_password" class="form-control"
                                placeholder="Password Anda" required>
                            <button type="submit" class="btn btn-outline-danger text-nowrap">Akhiri Sesi Lain</button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Tips --}}
            <div class="card card-lg">
                <div class="card-body">
                    <h5 class="mb-3"><i class="ti ti-bulb me-1"></i> Tips Keamanan</h5>
                    <ul class="text-secondary small ps-3 mb-0 d-flex flex-column gap-2">
                        <li>Gunakan passkey untuk login cepat tanpa mengetik password.</li>
                        <li>Simpan kode pemulihan 2FA di password manager atau tempat fisik aman.</li>
                        <li>Selalu akhiri sesi pada perangkat publik.</li>
                        <li>Laporkan aktivitas mencurigakan ke Super Admin.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

            const request = async (url, method = 'POST', body = null) => {
                const response = await fetch(url, {
                    method,
                    credentials: 'same-origin',
                    headers: {
                        'X-CSRF-TOKEN': csrf,
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: body ? JSON.stringify(body) : null,
                });

                if (!response.ok) {
                    let message = 'Permintaan gagal. Coba lagi.';

                    try {
                        const payload = await response.json();
                        message = payload.message || Object.values(payload.errors || {}).flat()[0] || message;
                    } catch (error) {
                        message = response.status === 419 ? 'Sesi kedaluwarsa. Muat ulang halaman.' : message;
                    }

                    throw new Error(message);
                }

                const type = response.headers.get('content-type') || '';

                return type.includes('application/json') ? response.json() : null;
            };

            const errorBox = document.querySelector('#two-factor-error');

            const showError = (message) => {
                if (!errorBox) return;
                errorBox.textContent = message;
                errorBox.classList.remove('d-none');
            };

            document.querySelector('#enable-two-factor')?.addEventListener('click', async function () {
                this.disabled = true;

                try {
                    await request('{{ route('two-factor.enable') }}');
                    window.location.reload();
                } catch (error) {
                    showError(error.message);
                    this.disabled = false;
                }
            });

            document.querySelector('#confirm-two-factor')?.addEventListener('click', async function () {
                const code = document.querySelector('#two-factor-code').value.trim();
                this.disabled = true;

                try {
                    await request('{{ route('two-factor.confirm') }}', 'POST', { code });
                    window.location.reload();
                } catch (error) {
                    showError(error.message);
                    this.disabled = false;
                }
            });

            document.querySelector('#cancel-two-factor')?.addEventListener('click', async function () {
                this.disabled = true;

                try {
                    await request('{{ route('two-factor.disable') }}', 'DELETE');
                    window.location.reload();
                } catch (error) {
                    showError(error.message);
                    this.disabled = false;
                }
            });

            document.querySelector('#disable-two-factor')?.addEventListener('click', async function () {
                if (!confirm('Nonaktifkan verifikasi dua langkah? Akun Anda menjadi kurang aman.')) {
                    return;
                }

                this.disabled = true;

                try {
                    await request('{{ route('two-factor.disable') }}', 'DELETE');
                    window.location.reload();
                } catch (error) {
                    showError(error.message);
                    this.disabled = false;
                }
            });

            const renderCodes = (codes) => {
                const container = document.querySelector('#recovery-codes');
                const list = document.querySelector('#recovery-codes-list');

                list.innerHTML = (codes || []).map((code) =>
                    `<div class="col-6"><code class="ei-recovery-code">${code}</code></div>`
                ).join('');

                container.classList.remove('d-none');
            };

            document.querySelector('#show-recovery-codes')?.addEventListener('click', async function () {
                try {
                    const codes = await request('{{ route('two-factor.recovery-codes') }}', 'GET');
                    renderCodes(codes);
                } catch (error) {
                    showError(error.message);
                }
            });

            document.querySelector('#regenerate-recovery-codes')?.addEventListener('click', async function () {
                if (!confirm('Kode pemulihan lama tidak akan berlaku lagi. Lanjutkan?')) {
                    return;
                }

                try {
                    await request('{{ route('two-factor.regenerate-recovery-codes') }}');
                    const codes = await request('{{ route('two-factor.recovery-codes') }}', 'GET');
                    renderCodes(codes);
                } catch (error) {
                    showError(error.message);
                }
            });
        });
    </script>
@endpush
