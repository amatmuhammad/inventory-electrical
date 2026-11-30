<!-- Libs JS -->
<script src="{{ asset('assets/libs/bootstrap/dist/js/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('assets/libs/simplebar/dist/simplebar.min.js') }}"></script>

<!-- Theme JS -->
<script src="{{ asset('assets/js/main.js') }}"></script>
<script src="{{ asset('assets/js/vendors/sidebarnav.js') }}?v={{ @filemtime(public_path('assets/js/vendors/sidebarnav.js')) ?: '1' }}"></script>

<!-- App & Passkeys / WebAuthn client -->
@vite('resources/js/app.js')
@vite('resources/js/passkeys.js')

{{-- Script khusus per halaman: @push('scripts') ... @endpush --}}
@stack('scripts')
