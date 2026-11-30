@props(['buttonClass' => 'btn btn-ghost btn-icon rounded-circle d-flex align-items-center'])

<div {{ $attributes->merge(['class' => 'dropdown']) }}>
    <button class="{{ $buttonClass }}" type="button" aria-expanded="false" data-bs-toggle="dropdown"
        aria-label="Toggle theme (auto)">
        <i class="ti theme-icon-active lh-1 fs-5"><i class="ti theme-icon ti-sun"></i></i>
        <span class="visually-hidden bs-theme-text">Toggle theme</span>
    </button>
    <ul class="dropdown-menu dropdown-menu-end shadow">
        <li>
            <button type="button" class="dropdown-item d-flex align-items-center active"
                data-bs-theme-value="light" aria-pressed="true">
                <i class="ti theme-icon ti ti-sun"></i>
                <span class="ms-2">Light</span>
            </button>
        </li>
        <li>
            <button type="button" class="dropdown-item d-flex align-items-center"
                data-bs-theme-value="dark" aria-pressed="false">
                <i class="ti theme-icon ti-moon-stars"></i>
                <span class="ms-2">Dark</span>
            </button>
        </li>
        <li>
            <button type="button" class="dropdown-item d-flex align-items-center"
                data-bs-theme-value="auto" aria-pressed="false">
                <i class="ti theme-icon ti-circle-half-2"></i>
                <span class="ms-2">Auto</span>
            </button>
        </li>
    </ul>
</div>
