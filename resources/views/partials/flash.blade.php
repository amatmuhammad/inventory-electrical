@if (session('status'))
    <x-ui.alert type="success">{{ session('status') }}</x-ui.alert>
@endif

@if (session('error'))
    <x-ui.alert type="danger">{{ session('error') }}</x-ui.alert>
@endif

@if ($errors->any())
    <x-ui.alert type="danger">
        <strong>Periksa kembali input kamu.</strong>
        <ul class="mb-0 mt-2">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </x-ui.alert>
@endif
