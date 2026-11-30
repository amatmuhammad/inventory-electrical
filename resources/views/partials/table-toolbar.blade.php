@php
    $perPageOptions = \App\Support\PerPage::OPTIONS;
    $currentPerPage = $paginator->perPage();
    $firstItem = $paginator->firstItem() ?? 0;
    $lastItem = $paginator->lastItem() ?? 0;
@endphp

<div class="ei-table-toolbar">
    <div class="ei-table-count">
        Menampilkan
        <strong>{{ number_format($firstItem, 0, ',', '.') }}</strong>&ndash;<strong>{{ number_format($lastItem, 0, ',', '.') }}</strong>
        dari <strong>{{ number_format($paginator->total(), 0, ',', '.') }}</strong> data
    </div>

    <label class="ei-per-page">
        <span>Tampilkan</span>
        <select class="form-select form-select-sm ei-per-page-select" aria-label="Jumlah data per halaman"
            onchange="window.location.href=this.value">
            @foreach ($perPageOptions as $option)
                <option value="{{ request()->fullUrlWithQuery(['per_page' => $option, 'page' => 1]) }}"
                    @selected($currentPerPage === $option)>{{ $option }}</option>
            @endforeach
        </select>
        <span>data</span>
    </label>
</div>
