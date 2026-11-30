@php
    use App\Support\Navigation;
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
    <li>
        <div class="text-center py-5">
            <div>
                <img src="{{ asset('assets/images/avatar/avatar-1.jpg') }}" alt="" class="avatar avatar-md rounded-circle">

                <div class="my-3">
                    <h5 class="mb-1 fs-6">{{ auth()->user()?->name ?? 'Guest' }}</h5>
                    <span class="text-secondary small">{{ auth()->user()?->email ?? 'guest@example.com' }}</span>
                </div>

                <span class="badge bg-primary-subtle text-primary-emphasis">
                    Core v{{ config('dasher.version') }}
                </span>
            </div>
        </div>
    </li>
</ul>
