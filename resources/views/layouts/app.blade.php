<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head')
</head>
<body @auth
    data-user-id="{{ auth()->id() }}"
    data-notifications-poll-url="{{ route('notifications.poll') }}"
    data-push-subscribe-url="{{ route('push-subscriptions.store') }}"
    data-push-unsubscribe-url="{{ route('push-subscriptions.destroy') }}"
    data-service-worker-url="{{ asset('service-worker.js') }}"
    data-vapid-public-key="{{ config('webpush.vapid.public_key') }}"
@endauth>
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
