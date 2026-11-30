<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head')
</head>
<body>
    @yield('content')

    <div class="position-fixed end-0 bottom-0 m-4">
        <x-theme-toggle button-class="btn btn-light btn-icon rounded-circle d-flex align-items-center shadow-sm" />
    </div>

    @stack('modals')

    @include('partials.scripts')
</body>
</html>
