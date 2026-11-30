@php
    use App\Support\Dasher;
    use App\Support\Navigation;

    $user = auth()->user();
    $userName = $user?->name ?? 'Guest';
    $userEmail = $user?->email ?? 'guest@example.com';
@endphp

<!-- navbar -->
<div class="navbar-glass navbar navbar-expand-lg px-0 px-lg-4">
    <div class="container-fluid px-lg-0">
        <div class="d-flex align-items-center gap-4">
            <!-- Toggle sidebar di mobile -->
            <div class="d-block d-lg-none">
                <a class="text-inherit" data-bs-toggle="offcanvas" href="#offcanvasExample" role="button"
                    aria-controls="offcanvasExample">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                        class="icon icon-tabler icons-tabler-outline icon-tabler-menu-2">
                        <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                        <path d="M4 6l16 0" />
                        <path d="M4 12l16 0" />
                        <path d="M4 18l16 0" />
                    </svg>
                </a>
            </div>

            <!-- Collapse / expand sidebar di desktop -->
            <div class="d-none d-lg-block">
                <a class="sidebar-toggle d-flex texttooltip p-3" href="javascript:void(0)" data-template="collapseMessage">
                    <span class="collapse-mini">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"
                            class="icon icon-tabler icons-tabler-outline icon-tabler-arrow-bar-left text-secondary">
                            <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                            <path d="M4 12l10 0" />
                            <path d="M4 12l4 4" />
                            <path d="M4 12l4 -4" />
                            <path d="M20 4l0 16" />
                        </svg>
                    </span>
                    <span class="collapse-expanded">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"
                            class="icon icon-tabler icons-tabler-outline icon-tabler-arrow-bar-right text-secondary">
                            <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                            <path d="M20 12l-10 0" />
                            <path d="M20 12l-4 4" />
                            <path d="M20 12l-4 -4" />
                            <path d="M4 4l0 16" />
                        </svg>
                        <div id="collapseMessage" class="d-none">
                            <span class="small">Collapse</span>
                        </div>
                    </span>
                </a>
            </div>
        </div>

        <!-- Navbar nav -->
        <ul class="list-unstyled d-flex align-items-center mb-0 gap-2">
            <!-- Search -->
            <li>
                <button type="button" class="btn btn-white" data-bs-toggle="modal" data-bs-target="#searchModal">
                    <span>
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"
                            class="icon icon-tabler icons-tabler-outline icon-tabler-search">
                            <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                            <circle cx="10" cy="10" r="7" />
                            <line x1="21" y1="21" x2="15" y2="15" />
                        </svg>
                    </span>
                    <small class="ms-1">⌘K</small>
                </button>
            </li>

            <!-- Light / dark mode -->
            <li>
                <x-theme-toggle />
            </li>

            <!-- Notifikasi -->
            <li>
                <a class="position-relative btn-icon btn-ghost btn rounded-circle" data-bs-toggle="offcanvas"
                    href="#offcanvasNotification" role="button" aria-controls="offcanvasNotification">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"
                        class="icon icon-tabler icons-tabler-outline icon-tabler-bell">
                        <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                        <path d="M10 5a2 2 0 1 1 4 0a7 7 0 0 1 4 6v3a4 4 0 0 0 2 3h-16a4 4 0 0 0 2 -3v-3a7 7 0 0 1 4 -6" />
                        <path d="M9 17v1a3 3 0 0 0 6 0v-1" />
                    </svg>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger mt-2 ms-n2">
                        2
                        <span class="visually-hidden">unread messages</span>
                    </span>
                </a>
            </li>

            <!-- Profil -->
            <li class="ms-3 dropdown">
                <a href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <img src="{{ asset('assets/images/avatar/avatar-1.jpg') }}" alt="" class="avatar avatar-sm rounded-circle" />
                </a>
                <div class="dropdown-menu dropdown-menu-end dropdown-menu-md p-0">
                    <div>
                        <div class="d-flex gap-3 align-items-center border-dashed border-bottom px-4 py-4">
                            <img src="{{ asset('assets/images/avatar/avatar-1.jpg') }}" alt="" class="avatar avatar-md rounded-circle" />
                            <div>
                                <h4 class="mb-0 fs-5">{{ $userName }}</h4>
                                <p class="mb-0 text-secondary small">{{ $userEmail }}</p>
                            </div>
                        </div>
                        <div class="p-3 d-flex flex-column gap-1">
                            <a href="{{ Dasher::homeUrl() }}" class="dropdown-item d-flex align-items-center gap-2">
                                <span>
                                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none"
                                        stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"
                                        class="icon icon-tabler icons-tabler-outline icon-tabler-home-2">
                                        <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                                        <path d="M5 12l-2 0l9 -9l9 9l-2 0" />
                                        <path d="M5 12v7a2 2 0 0 0 2 2h10a2 2 0 0 0 2 -2v-7" />
                                        <path d="M10 12h4v4h-4z" />
                                    </svg>
                                </span>
                                <span>Home</span>
                            </a>
                            <a href="#!" class="dropdown-item d-flex align-items-center gap-2">
                                <span>
                                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none"
                                        stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"
                                        class="icon icon-tabler icons-tabler-outline icon-tabler-settings">
                                        <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                                        <path d="M10.325 4.317c.426 -1.756 2.924 -1.756 3.35 0a1.724 1.724 0 0 0 2.573 1.066c1.543 -.94 3.31 .826 2.37 2.37a1.724 1.724 0 0 0 1.065 2.572c1.756 .426 1.756 2.924 0 3.35a1.724 1.724 0 0 0 -1.066 2.573c.94 1.543 -.826 3.31 -2.37 2.37a1.724 1.724 0 0 0 -2.572 1.065c-.426 1.756 -2.924 1.756 -3.35 0a1.724 1.724 0 0 0 -2.573 -1.066c-1.543 .94 -3.31 -.826 -2.37 -2.37a1.724 1.724 0 0 0 -1.065 -2.572c-1.756 -.426 -1.756 -2.924 0 -3.35a1.724 1.724 0 0 0 1.066 -2.573c-.94 -1.543 .826 -3.31 2.37 -2.37c1 .608 2.296 .07 2.572 -1.065z" />
                                        <path d="M9 12a3 3 0 1 0 6 0a3 3 0 0 0 -6 0" />
                                    </svg>
                                </span>
                                <span>Account Settings</span>
                            </a>
                        </div>
                        <div class="border-dashed border-top mb-4 pt-4 px-6">
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="text-secondary d-flex align-items-center gap-2 border-0 bg-transparent p-0">
                                    <span>
                                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none"
                                            stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"
                                            class="icon icon-tabler icons-tabler-outline icon-tabler-login-2">
                                            <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                                            <path d="M9 8v-2a2 2 0 0 1 2 -2h7a2 2 0 0 1 2 2v12a2 2 0 0 1 -2 2h-7a2 2 0 0 1 -2 -2v-2" />
                                            <path d="M3 12h13l-3 -3" />
                                            <path d="M13 15l3 -3" />
                                        </svg>
                                    </span>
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

<!-- Offcanvas notifikasi (contoh, silakan ganti dengan data asli) -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="offcanvasNotification"
    aria-labelledby="offcanvasNotificationLabel">
    <div class="sticky-top bg-white">
        <div class="offcanvas-header gap-4">
            <div class="d-flex justify-content-between w-100">
                <h5 class="mb-0" id="offcanvasNotificationLabel">Notifications</h5>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
            </div>
        </div>
    </div>
    <div class="offcanvas-body p-0">
        <div class="list-group list-group-flush">
            <a href="#" class="list-group-item list-group-item-action p-5 border-dashed border-bottom">
                <div class="d-flex flex-column gap-1">
                    <div>New message from John Doe</div>
                    <small class="text-secondary">2 minutes ago</small>
                </div>
            </a>
            <a href="#" class="list-group-item list-group-item-action p-5 border-dashed border-bottom">
                <div class="d-flex flex-column gap-1">
                    <div>Your password will expire soon.</div>
                    <small class="text-secondary">2 minutes ago</small>
                </div>
            </a>
            <a href="#" class="list-group-item list-group-item-action p-5 border-dashed border-bottom">
                <div class="d-flex flex-column gap-1">
                    <div>Your order has been shipped!</div>
                    <small class="text-secondary">2 hours ago</small>
                </div>
            </a>
        </div>
    </div>
</div>

<!-- Modal search -->
<div class="modal fade" id="searchModal" tabindex="-1" aria-labelledby="searchModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0">
                <input type="search" class="form-control border-0 rounded-0 ps-0 form-focus-none" id="globalSearchInput"
                    placeholder="Search any word..." aria-label="Search" aria-describedby="search-addon" />
                <button type="button" class="btn btn-white btn-sm" data-bs-dismiss="modal" aria-label="Close">Esc</button>
            </div>
            <div class="modal-body">
                <ul class="list-unstyled mb-0">
                    @foreach (Navigation::links() as $item)
                        <li class="py-2">
                            <a href="{{ route($item['route']) }}" class="text-inherit d-flex align-items-center gap-2">
                                <i class="ti ti-{{ $item['icon'] ?? 'circle' }}"></i>
                                <span>{{ $item['label'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</div>
