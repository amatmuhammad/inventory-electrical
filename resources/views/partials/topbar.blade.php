@php
    use App\Support\Dasher;
    use App\Support\Navigation;

    $user = auth()->user();
    $userName = $user?->name ?? 'Guest';
    $userEmail = $user?->email ?? 'guest@example.com';
    $unreadCount = $user?->unreadNotifications->count() ?? 0;
    $notifications = $user?->notifications()->latest()->limit(8)->get() ?? collect();
@endphp

<!-- navbar -->
<div class="navbar-glass navbar navbar-expand-lg px-0 px-lg-4">
    <div class="container-fluid px-lg-0 d-flex align-items-center gap-2 gap-lg-3">
        <div class="ei-topbar-left d-flex align-items-center gap-2 flex-grow-1">
            <!-- Toggle sidebar di mobile -->
            <div class="d-block d-lg-none">
                <a class="text-inherit ei-icon-btn" data-bs-toggle="offcanvas" href="#offcanvasExample" role="button"
                    aria-controls="offcanvasExample" aria-label="Buka menu navigasi">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 6l16 0" />
                        <path d="M4 12l16 0" />
                        <path d="M4 18l16 0" />
                    </svg>
                </a>
            </div>

            <!-- Collapse / expand sidebar di desktop -->
            <div class="d-none d-lg-block">
                <button type="button" class="sidebar-toggle" aria-label="Ciutkan atau lebarkan sidebar"
                    aria-controls="miniSidebar" aria-expanded="true">
                    <span class="collapse-mini">
                        <i class="ti ti-layout-sidebar-left-expand fs-5 text-secondary"></i>
                    </span>
                    <span class="collapse-expanded">
                        <i class="ti ti-layout-sidebar-left-collapse fs-5 text-secondary"></i>
                    </span>
                </button>
            </div>

            @php
                $divisionScope = app(\App\Services\DivisionScope::class);
                $scopeOptions = $user ? $divisionScope->options($user) : [];
                $activeScope = $user ? $divisionScope->current($user) : null;
            @endphp

            @if (count($scopeOptions) > 1)
                <form method="POST" action="{{ route('division-scope.update') }}"
                    class="btn-group btn-group-sm d-none d-md-inline-flex ms-1" role="group"
                    aria-label="Pilih cakupan divisi">
                    @csrf
                    @foreach ($scopeOptions as $value => $label)
                        <button type="submit" name="scope" value="{{ $value }}"
                            class="btn {{ $activeScope === $value ? 'btn-primary' : 'btn-white border' }}"
                            @if ($activeScope === $value) aria-pressed="true" @endif>
                            {{ $label }}
                        </button>
                    @endforeach
                </form>
            @elseif ($activeScope)
                <span class="ei-pill d-none d-md-inline-flex ms-1" data-tone="teal">
                    <span class="ei-dot"></span> {{ $divisionScope->label($activeScope) }}
                </span>
            @endif
        </div>

        <!-- Navbar nav -->
        <ul class="list-unstyled d-flex align-items-center mb-0 gap-2 flex-shrink-0">
            <!-- Search -->
            <li class="d-none d-sm-block">
                <button type="button" class="ei-icon-btn" data-bs-toggle="modal" data-bs-target="#searchModal"
                    aria-label="Cari halaman">
                    <i class="ti ti-search fs-5"></i>
                </button>
            </li>

            <!-- Light / dark mode -->
            <li>
                <x-theme-toggle button-class="ei-icon-btn" />
            </li>

            <!-- Notifikasi -->
            <li>
                <a class="ei-icon-btn text-decoration-none" data-bs-toggle="offcanvas"
                    href="#offcanvasNotification" role="button" aria-controls="offcanvasNotification"
                    aria-label="Notifikasi">
                    <i class="ti ti-bell fs-5"></i>
                    <span id="notificationBadge" class="ei-notif-dot {{ $unreadCount > 0 ? '' : 'd-none' }}"
                        data-count="{{ $unreadCount }}" aria-live="polite">{{ $unreadCount > 9 ? '9+' : $unreadCount }}</span>
                </a>
            </li>

            <!-- Profil -->
            <li class="ms-2 dropdown">
                <a href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false" class="text-decoration-none">
                    <span class="ei-user-chip">
                        <span class="ei-avatar">{{ $user?->initials() ?? 'GU' }}</span>
                        <span class="d-none d-lg-block lh-1 text-start">
                            <span class="d-block fw-semibold small user-name">{{ $userName }}</span>
                            <span class="d-block user-role">{{ $user?->primaryRoleLabel() }}</span>
                        </span>
                        <i class="ti ti-chevron-down dropdown-toggle-icon d-none d-lg-block"></i>
                    </span>
                </a>
                <div class="dropdown-menu dropdown-menu-end dropdown-menu-md p-0">
                    <div>
                        <div class="d-flex gap-3 align-items-center border-dashed border-bottom px-4 py-4">
                            <span class="ei-avatar ei-avatar-lg">{{ $user?->initials() ?? 'GU' }}</span>
                            <div>
                                <h4 class="mb-0 fs-5">{{ $userName }}</h4>
                                <p class="mb-1 text-secondary small">{{ $userEmail }}</p>
                                @if ($user)
                                    <span class="ei-division-badge" data-division="{{ $user->division()->value }}">
                                        <i class="ti ti-{{ $user->division()->icon() }}"></i>
                                        {{ $user->primaryRoleLabel() }}
                                    </span>
                                @endif
                            </div>
                        </div>
                        <div class="p-3 d-flex flex-column gap-1">
                            <a href="{{ route('security.index') }}" class="dropdown-item d-flex align-items-center gap-2 rounded-2">
                                <i class="ti ti-shield-lock fs-5"></i>
                                <span>Keamanan Akun</span>
                            </a>
                            @can('users.manage')
                                <a href="{{ route('security.users.index') }}" class="dropdown-item d-flex align-items-center gap-2 rounded-2">
                                    <i class="ti ti-users-group fs-5"></i>
                                    <span>Manajemen Pengguna</span>
                                </a>
                            @endcan
                            @can('audit.view')
                                <a href="{{ route('security.audit.index') }}" class="dropdown-item d-flex align-items-center gap-2 rounded-2">
                                    <i class="ti ti-history fs-5"></i>
                                    <span>Audit Log</span>
                                </a>
                            @endcan
                        </div>
                        <div class="border-dashed border-top mb-4 pt-4 px-6">
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="text-secondary d-flex align-items-center gap-2 border-0 bg-transparent p-0">
                                    <i class="ti ti-logout fs-5"></i>
                                    <span>Logout</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </li>
        </ul>
    </div>
</div>

<!-- Offcanvas notifikasi -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="offcanvasNotification"
    aria-labelledby="offcanvasNotificationLabel" style="width:380px">
    <div class="sticky-top bg-body">
        <div class="offcanvas-header gap-4 border-bottom">
            <div class="d-flex justify-content-between align-items-center w-100">
                <div>
                    <h5 class="mb-0" id="offcanvasNotificationLabel">Notifikasi</h5>
                    <small class="text-secondary"><span id="notificationUnreadCount">{{ $unreadCount }}</span> belum dibaca</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
            </div>
        </div>
    </div>
    <div class="offcanvas-body p-0">
        <div id="notificationList" class="list-group list-group-flush">
            @forelse ($notifications as $notification)
                @php
                    $data = $notification->data;
                    $level = $data['level'] ?? 'info';
                    $icon = match ($level) {
                        'danger' => 'alert-triangle',
                        'warning' => 'clock-exclamation',
                        'success' => 'circle-check',
                        default => 'bell',
                    };
                @endphp
                <a href="{{ $data['url'] ?? '#' }}"
                    class="list-group-item list-group-item-action p-4 border-bottom text-reset text-decoration-none {{ $notification->read_at ? '' : 'bg-primary-subtle bg-opacity-10' }}"
                    data-notification-item>
                    <div class="d-flex gap-3">
                        <span class="ei-stat-icon" data-tone="{{ $level === 'info' ? 'teal' : $level }}" style="width:36px;height:36px;font-size:1rem">
                            <i class="ti ti-{{ $icon }}"></i>
                        </span>
                        <div class="flex-grow-1">
                            <div class="fw-semibold small">{{ $data['title'] ?? 'Notifikasi' }}</div>
                            <p class="mb-1 text-secondary small">{{ $data['message'] ?? '' }}</p>
                            <small class="text-muted">{{ $notification->created_at->diffForHumans() }}</small>
                        </div>
                    </div>
                </a>
            @empty
                <div id="notificationEmpty" class="p-5 text-center text-secondary">
                    <i class="ti ti-bell-off fs-1 d-block mb-2"></i>
                    <p class="mb-0 small">Belum ada notifikasi.</p>
                </div>
            @endforelse
        </div>

        <div id="pushNotificationPanel" class="p-4 border-top">
            <div class="d-flex gap-3 align-items-start">
                <span class="ei-stat-icon flex-shrink-0" data-tone="info" style="width:36px;height:36px;font-size:1rem">
                    <i class="ti ti-device-mobile-message"></i>
                </span>
                <div class="flex-grow-1 min-w-0">
                    <div class="fw-semibold small">Notifikasi Browser</div>
                    <p id="pushNotificationStatus" class="mb-2 text-secondary small" aria-live="polite">
                        Aktifkan agar notifikasi tetap muncul saat aplikasi ditutup.
                    </p>
                    <button type="button" id="enablePushButton" class="btn btn-primary btn-sm w-100">
                        <i class="ti ti-bell-plus me-1"></i> Aktifkan Notifikasi Browser
                    </button>
                </div>
            </div>
        </div>

        <div id="notificationActions" class="p-4 border-top {{ $unreadCount > 0 ? '' : 'd-none' }}">
            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf
                <button type="submit" class="btn btn-white border w-100 btn-sm">
                    <i class="ti ti-checks me-1"></i> Tandai semua dibaca
                </button>
            </form>
        </div>
    </div>
</div>

<!-- Modal search -->
<div class="modal fade" id="searchModal" tabindex="-1" aria-labelledby="searchModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0">
                <input type="search" class="form-control border-0 rounded-0 ps-0 form-focus-none" id="globalSearchInput"
                    placeholder="Cari halaman atau modul…" aria-label="Search" />
                <button type="button" class="btn btn-white btn-sm" data-bs-dismiss="modal" aria-label="Close">Esc</button>
            </div>
            <div class="modal-body">
                <ul class="list-unstyled mb-0" id="searchResults">
                    @foreach (Navigation::links() as $item)
                        <li class="py-2 search-item" data-label="{{ strtolower($item['label']) }}">
                            <a href="{{ route($item['route']) }}" class="text-inherit d-flex align-items-center gap-2 text-decoration-none">
                                <i class="ti ti-{{ $item['icon'] ?? 'circle' }} fs-5 text-secondary"></i>
                                <span>{{ $item['label'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</div>

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const input = document.querySelector('#globalSearchInput');
            const items = Array.from(document.querySelectorAll('.search-item'));

            input?.addEventListener('input', function () {
                const term = this.value.toLowerCase().trim();

                items.forEach(function (item) {
                    item.classList.toggle('d-none', term !== '' && !item.dataset.label.includes(term));
                });
            });
        });
    </script>
@endpush
