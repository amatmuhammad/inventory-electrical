@extends('layouts.app')

@section('title', 'Manajemen Pengguna')

@section('content')
    <div class="ei-page-header">
        <div>
            <div class="ei-eyebrow">Keamanan &amp; Audit</div>
            <h1>Manajemen Pengguna</h1>
            <p class="mb-0 text-secondary">Kelola akun, peran, divisi, dan status keamanan pengguna.</p>
        </div>
        <a href="{{ route('security.users.create') }}" class="btn btn-primary">
            <i class="ti ti-user-plus me-1"></i> Tambah Pengguna
        </a>
    </div>

    <div class="row row-cols-2 row-cols-lg-4 g-4 mb-6">
        <div class="col">
            <div class="card card-lg h-100"><div class="card-body ei-stat">
                <div class="d-flex align-items-center gap-3">
                    <span class="ei-stat-icon"><i class="ti ti-users"></i></span>
                    <span class="ei-stat-label">Total Akun</span>
                </div>
                <div class="ei-stat-value">{{ number_format($stats['total']) }}</div>
            </div></div>
        </div>
        <div class="col">
            <div class="card card-lg h-100"><div class="card-body ei-stat">
                <div class="d-flex align-items-center gap-3">
                    <span class="ei-stat-icon" data-tone="success"><i class="ti ti-user-check"></i></span>
                    <span class="ei-stat-label">Akun Aktif</span>
                </div>
                <div class="ei-stat-value">{{ number_format($stats['active']) }}</div>
            </div></div>
        </div>
        <div class="col">
            <div class="card card-lg h-100"><div class="card-body ei-stat">
                <div class="d-flex align-items-center gap-3">
                    <span class="ei-stat-icon" data-tone="teal"><i class="ti ti-shield-check"></i></span>
                    <span class="ei-stat-label">2FA Aktif</span>
                </div>
                <div class="ei-stat-value">{{ number_format($stats['two_factor']) }}</div>
            </div></div>
        </div>
        <div class="col">
            <div class="card card-lg h-100"><div class="card-body ei-stat">
                <div class="d-flex align-items-center gap-3">
                    <span class="ei-stat-icon" data-tone="danger"><i class="ti ti-lock"></i></span>
                    <span class="ei-stat-label">Terkunci</span>
                </div>
                <div class="ei-stat-value">{{ number_format($stats['locked']) }}</div>
            </div></div>
        </div>
    </div>

    <div class="card card-lg">
        <div class="card-header border-bottom px-4 py-3">
            <form method="GET" class="row g-2 align-items-end">
                @if (request()->filled('per_page'))
                    <input type="hidden" name="per_page" value="{{ request('per_page') }}">
                @endif
                <div class="col-md-4">
                    <label class="form-label" for="q">Cari</label>
                    <input type="search" name="q" id="q" value="{{ request('q') }}" class="form-control"
                        placeholder="Nama, email, NIP, telepon">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="role">Role</label>
                    <select name="role" id="role" class="form-select">
                        <option value="">Semua role</option>
                        @foreach ($roles as $value => $label)
                            <option value="{{ $value }}" @selected(request('role') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="division">Divisi</label>
                    <select name="division" id="division" class="form-select">
                        <option value="">Semua divisi</option>
                        @foreach ($divisions as $value => $label)
                            <option value="{{ $value }}" @selected(request('division') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary w-100"><i class="ti ti-search"></i></button>
                    <a href="{{ route('security.users.index') }}" class="btn btn-white border"><i class="ti ti-refresh"></i></a>
                </div>
            </form>
        </div>

        @include('partials.table-toolbar', ['paginator' => $users])

        <div class="table-responsive">
            <table class="table ei-table align-middle">
                <thead>
                    <tr>
                        <th>Pengguna</th>
                        <th>Role &amp; Divisi</th>
                        <th>Status</th>
                        <th>2FA</th>
                        <th>Login Terakhir</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <span class="ei-avatar">{{ $user->initials() }}</span>
                                    <div>
                                        <div class="fw-semibold">{{ $user->name }}</div>
                                        <div class="text-secondary small">{{ $user->email }}</div>
                                        @if ($user->employee_id)
                                            <div class="mono text-muted" style="font-size:.7rem">{{ $user->employee_id }}</div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="small fw-semibold">{{ $user->primaryRoleLabel() }}</div>
                                <span class="ei-division-badge mt-1" data-division="{{ $user->division()->value }}">
                                    {{ $user->division()->label() }}
                                </span>
                            </td>
                            <td>
                                @if ($user->isLocked())
                                    <span class="ei-pill" data-tone="danger"><span class="ei-dot"></span> Terkunci</span>
                                @elseif ($user->is_active)
                                    <span class="ei-pill" data-tone="success"><span class="ei-dot"></span> Aktif</span>
                                @else
                                    <span class="ei-pill" data-tone="secondary"><span class="ei-dot"></span> Nonaktif</span>
                                @endif
                            </td>
                            <td>
                                @if ($user->hasConfirmedTwoFactor())
                                    <span class="ei-pill" data-tone="teal"><i class="ti ti-shield-check"></i> Aktif</span>
                                @elseif ($user->two_factor_secret)
                                    <span class="ei-pill" data-tone="warning">Pending</span>
                                @else
                                    <span class="ei-pill" data-tone="secondary">Belum</span>
                                @endif
                            </td>
                            <td class="text-secondary small">
                                {{ $user->last_login_at?->diffForHumans() ?? 'Belum pernah' }}
                            </td>
                            <td class="text-end">
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-white border" data-bs-toggle="dropdown">
                                        <i class="ti ti-dots"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li>
                                            <a class="dropdown-item" href="{{ route('security.users.edit', $user) }}">
                                                <i class="ti ti-edit me-2"></i> Edit
                                            </a>
                                        </li>
                                        <li>
                                            <form method="POST" action="{{ route('security.users.reset-two-factor', $user) }}"
                                                onsubmit="return confirm('Reset 2FA pengguna ini?')">
                                                @csrf
                                                <button class="dropdown-item" type="submit">
                                                    <i class="ti ti-shield-off me-2"></i> Reset 2FA
                                                </button>
                                            </form>
                                        </li>
                                        @unless ($user->is(auth()->user()))
                                            <li><hr class="dropdown-divider"></li>
                                            <li>
                                                <form method="POST" action="{{ route('security.users.toggle-active', $user) }}">
                                                    @csrf
                                                    <button class="dropdown-item {{ $user->is_active ? 'text-danger' : 'text-success' }}"
                                                        type="submit">
                                                        <i class="ti ti-{{ $user->is_active ? 'user-off' : 'user-check' }} me-2"></i>
                                                        {{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                    </button>
                                                </form>
                                            </li>
                                        @endunless
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <x-ui.empty-state icon="users" title="Pengguna tidak ditemukan"
                                    description="Ubah kata kunci atau tambahkan pengguna baru." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="card-footer border-top bg-transparent px-4 py-3">
                {{ $users->links() }}
            </div>
        @endif
    </div>
@endsection
