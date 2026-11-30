@php
    use App\Support\Navigation;

    $currentUser = auth()->user();
@endphp

<ul class="navbar-nav flex-column">
    @foreach (Navigation::items() as $item)
        @if (($item['type'] ?? 'link') === 'heading')
            <li class="nav-item">
                <div class="nav-heading">{{ $item['label'] }}</div>
                <hr class="mx-5 nav-line mb-1" />
            </li>
        @else
            @php($active = Navigation::isActive($item))

            <li class="nav-item">
                <a class="nav-link{{ $active ? ' active' : '' }}" href="{{ route($item['route']) }}"
                    @if ($active) aria-current="page" @endif>
                    <span class="nav-icon">
                        <i class="ti ti-{{ $item['icon'] ?? 'circle' }} fs-5"></i>
                    </span>
                    <span class="text">{{ $item['label'] }}</span>
                </a>
            </li>
        @endif
    @endforeach

    {{-- Kartu pengguna di bagian bawah sidebar --}}
    <li class="mt-auto">
        <div class="px-3 py-4">
            <div class="d-flex align-items-center gap-3 p-3 rounded-3" style="background:rgba(148,163,184,.08)">
                <span class="ei-avatar">{{ $currentUser?->initials() ?? 'GU' }}</span>
                <div class="min-w-0">
                    <div class="text-white fw-semibold text-truncate" style="max-width:150px">
                        {{ $currentUser?->name ?? 'Guest' }}
                    </div>
                    <div class="small text-truncate" style="max-width:150px;color:#94A3B8">
                        {{ $currentUser?->primaryRoleLabel() ?? 'Tamu' }}
                    </div>
                </div>
            </div>

            @if ($currentUser)
                <div class="d-flex align-items-center justify-content-between mt-3 px-1">
                    <span class="ei-division-badge" data-division="{{ $currentUser->division()->value }}">
                        <i class="ti ti-{{ $currentUser->division()->icon() }}"></i>
                        {{ $currentUser->division()->label() }}
                    </span>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-link text-decoration-none p-0" style="color:#94A3B8">
                            <i class="ti ti-logout"></i>
                        </button>
                    </form>
                </div>
            @endif
        </div>
    </li>
</ul>
