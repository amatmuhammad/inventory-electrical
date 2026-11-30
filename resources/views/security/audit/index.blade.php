@extends('layouts.app')

@section('title', 'Audit Log')

@section('content')
    <div class="ei-page-header">
        <div>
            <div class="ei-eyebrow">Keamanan &amp; Audit</div>
            <h1>Audit Log</h1>
            <p class="mb-0 text-secondary">Jejak aktivitas lintas divisi yang tidak dapat diubah.</p>
        </div>
        <span class="ei-pill" data-tone="teal"><i class="ti ti-lock"></i> Immutable</span>
    </div>

    <div class="row row-cols-2 row-cols-lg-4 g-4 mb-6">
        <div class="col">
            <div class="card card-lg h-100"><div class="card-body ei-stat">
                <div class="d-flex align-items-center gap-3">
                    <span class="ei-stat-icon" data-tone="teal"><i class="ti ti-history"></i></span>
                    <span class="ei-stat-label">Aktivitas Hari Ini</span>
                </div>
                <div class="ei-stat-value">{{ number_format($stats['today']) }}</div>
            </div></div>
        </div>
        <div class="col">
            <div class="card card-lg h-100"><div class="card-body ei-stat">
                <div class="d-flex align-items-center gap-3">
                    <span class="ei-stat-icon" data-tone="warning"><i class="ti ti-arrows-shuffle"></i></span>
                    <span class="ei-stat-label">Lintas Divisi</span>
                </div>
                <div class="ei-stat-value">{{ number_format($stats['cross']) }}</div>
            </div></div>
        </div>
        <div class="col">
            <div class="card card-lg h-100"><div class="card-body ei-stat">
                <div class="d-flex align-items-center gap-3">
                    <span class="ei-stat-icon" data-tone="danger"><i class="ti ti-shield-lock"></i></span>
                    <span class="ei-stat-label">Peristiwa Keamanan</span>
                </div>
                <div class="ei-stat-value">{{ number_format($stats['security']) }}</div>
            </div></div>
        </div>
        <div class="col">
            <div class="card card-lg h-100"><div class="card-body ei-stat">
                <div class="d-flex align-items-center gap-3">
                    <span class="ei-stat-icon"><i class="ti ti-users"></i></span>
                    <span class="ei-stat-label">Pelaku Unik</span>
                </div>
                <div class="ei-stat-value">{{ number_format($stats['actors']) }}</div>
            </div></div>
        </div>
    </div>

    <div class="card card-lg">
        <div class="card-header border-bottom px-4 py-3">
            <form method="GET" class="row g-2 align-items-end">
                @if (request()->filled('per_page'))
                    <input type="hidden" name="per_page" value="{{ request('per_page') }}">
                @endif
                <div class="col-md-3">
                    <label class="form-label" for="q">Cari</label>
                    <input type="search" name="q" id="q" value="{{ request('q') }}" class="form-control"
                        placeholder="Deskripsi, event, IP">
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="module">Modul</label>
                    <select name="module" id="module" class="form-select">
                        <option value="">Semua</option>
                        @foreach ($modules as $value => $label)
                            <option value="{{ $value }}" @selected(request('module') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="user">Pelaku</label>
                    <select name="user" id="user" class="form-select">
                        <option value="">Semua pengguna</option>
                        @foreach ($users as $actor)
                            <option value="{{ $actor->id }}" @selected(request('user') === $actor->id)>{{ $actor->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <div class="form-check mt-4">
                        <input class="form-check-input" type="checkbox" name="cross" id="cross" value="1"
                            @checked(request()->boolean('cross'))>
                        <label class="form-check-label small" for="cross">Hanya lintas divisi</label>
                    </div>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary w-100"><i class="ti ti-filter"></i></button>
                    <a href="{{ route('security.audit.index') }}" class="btn btn-white border"><i class="ti ti-refresh"></i></a>
                </div>
            </form>
        </div>

        @include('partials.table-toolbar', ['paginator' => $activities])

        <div class="table-responsive">
            <table class="table ei-table align-middle">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Pelaku</th>
                        <th>Modul</th>
                        <th>Aktivitas</th>
                        <th>IP</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($activities as $activity)
                        <tr>
                            <td class="text-nowrap">
                                <div class="mono small">{{ $activity->created_at?->format('d M Y') }}</div>
                                <div class="text-secondary" style="font-size:.72rem">{{ $activity->created_at?->format('H:i:s') }}</div>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="ei-avatar ei-avatar-sm">
                                        {{ $activity->causer instanceof \App\Models\User ? $activity->causer->initials() : 'SY' }}
                                    </span>
                                    <div>
                                        <div class="small fw-semibold">
                                            {{ $activity->causer?->name ?? 'Sistem' }}
                                        </div>
                                        <div class="text-muted" style="font-size:.7rem">{{ $activity->event }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="ei-pill {{ $activity->module === 'warehouse' ? '' : '' }}"
                                    data-tone="{{ $activity->module === 'warehouse' ? 'teal' : ($activity->module === 'auth' ? 'info' : 'secondary') }}">
                                    {{ $moduleLabel($activity->module) }}
                                </span>
                                @if ($activity->is_cross_division)
                                    <span class="ei-pill mt-1" data-tone="warning"><i class="ti ti-arrows-shuffle"></i> Lintas</span>
                                @endif
                            </td>
                            <td>
                                <div class="small">{{ $activity->description }}</div>
                                @if (! empty($activity->properties->toArray()))
                                    <details class="mt-1">
                                        <summary class="text-secondary" style="font-size:.72rem;cursor:pointer">Lihat detail</summary>
                                        <pre class="mt-2 mb-0 p-2 rounded bg-body-secondary mono" style="font-size:.68rem;white-space:pre-wrap">{{ json_encode($activity->properties, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                                    </details>
                                @endif
                            </td>
                            <td class="mono small text-secondary">{{ $activity->ip_address ?? '-' }}</td>
                            <td class="text-end">
                                @if ($activity->subject_type)
                                    <span class="text-muted small" title="{{ $activity->subject_type }}">
                                        {{ class_basename($activity->subject_type) }}
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <x-ui.empty-state icon="history" title="Belum ada aktivitas"
                                    description="Audit log akan terisi otomatis saat pengguna beraktivitas." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($activities->hasPages())
            <div class="card-footer border-top bg-transparent px-4 py-3">
                {{ $activities->links() }}
            </div>
        @endif
    </div>
@endsection
