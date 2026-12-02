@props(['buttonClass' => 'btn btn-ghost btn-icon rounded-circle d-flex align-items-center'])

<button type="button" {{ $attributes->merge(['class' => $buttonClass]) }} data-theme-toggle
    aria-label="Ganti ke mode gelap" title="Ganti ke mode gelap" aria-pressed="false">
    <i class="ti ti-moon-stars fs-5" data-theme-icon aria-hidden="true"></i>
    <span class="visually-hidden">Ganti tema</span>
</button>
