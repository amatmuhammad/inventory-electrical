@extends('layouts.app')

@section('title', 'Hak Akses & Permission')

@section('content')
    <div class="ei-page-header">
        <div>
            <div class="ei-eyebrow">Keamanan &amp; Audit</div>
            <h1>Hak Akses &amp; Permission</h1>
            <p class="mb-0 text-secondary">Atur izin setiap role dan akses seluruh pengguna. Hanya Super Admin yang dapat membuka halaman ini.</p>
        </div>
    </div>

    <div class="card card-lg mb-5">
        <div class="card-header border-bottom px-4 py-3 d-flex align-items-start justify-content-between gap-3">
            <div>
                <h2 class="h5 mb-1">Matriks Hak Akses Role</h2>
                <p class="mb-0 text-secondary small">Centang izin yang dimiliki tiap role, lalu simpan. Role Super Admin selalu memiliki akses penuh.</p>
            </div>
        </div>

        <form method="POST" action="{{ route('security.permissions.roles.update') }}">
            @csrf
            @method('PUT')

            <div class="table-responsive">
                <table class="table ei-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="min-width:220px">Hak Akses</th>
                            @foreach ($roles as $role)
                                <th class="text-center" style="min-width:150px">
                                    {{ $roleLabels[$role->name] ?? $role->name }}
                                    <div class="small fw-normal text-secondary">
                                        {{ $role->permissions->count() }} izin
                                    </div>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($groups as $group)
                            <tr>
                                <td colspan="{{ $roles->count() + 1 }}" class="bg-light-subtle">
                                    <span class="fw-semibold small text-uppercase text-secondary" style="letter-spacing:.08em">
                                        {{ $group['label'] }}
                                    </span>
                                </td>
                            </tr>

                            @foreach ($group['permissions'] as $permission)
                                <tr>
                                    <td class="mono small">{{ $permission }}</td>
                                    @foreach ($roles as $role)
                                        <td class="text-center">
                                            @if ($role->name === $superAdminRole)
                                                <input class="form-check-input" type="checkbox" checked disabled
                                                    aria-label="Super Admin selalu memiliki akses penuh">
                                            @else
                                                <input class="form-check-input" type="checkbox"
                                                    name="permissions[{{ $role->name }}][]" value="{{ $permission }}"
                                                    @checked($role->permissions->contains('name', $permission))>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="card-footer border-top bg-transparent px-4 py-3 d-flex justify-content-end">
                <button type="submit" class="btn btn-primary">
                    <i class="ti ti-device-floppy me-1"></i> Simpan Hak Akses Role
                </button>
            </div>
        </form>
    </div>

    <div class="card card-lg">
        <div class="card-header border-bottom px-4 py-3">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div>
                    <h2 class="h5 mb-1">Akses Pengguna</h2>
                    <p class="mb-0 text-secondary small">Ubah role pengguna untuk menyesuaikan izin yang mereka miliki.</p>
                </div>

                <form method="GET" action="{{ route('security.permissions.index') }}" class="d-flex gap-2">
                    @if (request()->filled('per_page'))
                        <input type="hidden" name="per_page" value="{{ request('per_page') }}">
                    @endif
                    <input type="search" name="q" value="{{ request('q') }}" class="form-control"
                        placeholder="Cari nama, email, NIP" aria-label="Cari pengguna">
                    <button type="submit" class="btn btn-white border"><i class="ti ti-search"></i></button>
                </form>
            </div>
        </div>

        @include('partials.table-toolbar', ['paginator' => $users])

        <div class="table-responsive">
            <table class="table ei-table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Pengguna</th>
                        <th>Role Saat Ini</th>
                        <th style="min-width:280px">Atur Akses</th>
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
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="ei-pill" data-tone="{{ $user->isSuperAdmin() ? 'info' : 'secondary' }}">
                                    {{ $user->primaryRoleLabel() }}
                                </span>
                            </td>
                            <td>
                                <form method="POST" action="{{ route('security.permissions.users.update', $user) }}"
                                    class="d-flex gap-2">
                                    @csrf
                                    @method('PUT')

                                    <select name="role" class="form-select form-select-sm"
                                        aria-label="Role untuk {{ $user->name }}"
                                        @disabled($user->is(auth()->user()))>
                                        @foreach ($roleLabels as $value => $label)
                                            <option value="{{ $value }}" @selected($user->hasRole($value))>{{ $label }}</option>
                                        @endforeach
                                    </select>

                                    @if ($user->is(auth()->user()))
                                        <span class="btn btn-sm btn-white border disabled">Akun sendiri</span>
                                    @else
                                        <button type="submit" class="btn btn-sm btn-primary text-nowrap">Simpan</button>
                                    @endif
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3">
                                <x-ui.empty-state icon="users" title="Pengguna tidak ditemukan"
                                    description="Ubah kata kunci pencarian." />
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
