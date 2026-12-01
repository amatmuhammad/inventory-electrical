<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head')
</head>
<body @auth data-user-id="{{ auth()->id() }}" @endauth>
    <div>
        @include('partials.sidebar')

        <div id="content" class="position-relative h-100">
            @include('partials.topbar')

            <main class="custom-container">
                @include('partials.due-alert')
                @include('partials.flash')

                @yield('content')
            </main>
        </div>
    </div>

    @stack('modals')

    @include('partials.scripts')
</body>
</html>
