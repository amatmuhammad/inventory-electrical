<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>@yield('title')</title>
    <style>
        @page {
            margin: 26px 28px;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: "DejaVu Sans", sans-serif;
            font-size: 9.5px;
            color: #0f172a;
        }

        .brand {
            font-size: 15px;
            font-weight: bold;
            letter-spacing: .5px;
        }

        .brand span {
            color: #0d9488;
        }

        .header {
            width: 100%;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 8px;
            margin-bottom: 10px;
        }

        .header td {
            vertical-align: bottom;
        }

        .doc-title {
            font-size: 14px;
            font-weight: bold;
            margin: 0;
            text-align: right;
        }

        .doc-subtitle {
            text-align: right;
            color: #475569;
            font-size: 9px;
            margin-top: 2px;
        }

        .meta {
            width: 100%;
            margin-bottom: 12px;
        }

        .meta td {
            padding: 2px 0;
            width: 50%;
            color: #475569;
        }

        .meta strong {
            color: #0f172a;
        }

        .summary {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }

        .summary td {
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            padding: 7px 10px;
            width: 25%;
        }

        .summary .label {
            display: block;
            color: #64748b;
            font-size: 8px;
            text-transform: uppercase;
            letter-spacing: .4px;
            margin-bottom: 2px;
        }

        .summary .value {
            font-size: 13px;
            font-weight: bold;
        }

        table.data {
            width: 100%;
            border-collapse: collapse;
        }

        table.data th {
            background: #0f172a;
            color: #ffffff;
            text-align: left;
            padding: 6px 7px;
            font-size: 8.5px;
            text-transform: uppercase;
            letter-spacing: .3px;
        }

        table.data td {
            border-bottom: 1px solid #e2e8f0;
            padding: 6px 7px;
            vertical-align: top;
        }

        table.data tbody tr:nth-child(even) td {
            background: #f8fafc;
        }

        .mono {
            font-family: "DejaVu Sans Mono", monospace;
            font-size: 8.5px;
        }

        .right {
            text-align: right;
        }

        .muted {
            color: #64748b;
        }

        .empty {
            text-align: center;
            color: #64748b;
            padding: 18px;
        }

        .footer {
            position: fixed;
            bottom: -12px;
            left: 0;
            right: 0;
            border-top: 1px solid #e2e8f0;
            padding-top: 5px;
            font-size: 8px;
            color: #64748b;
        }

        .footer .right {
            float: right;
        }
    </style>
</head>

<body>
    <table class="header">
        <tr>
            <td>
                <div class="brand">E-<span>INVENTORY</span></div>
                <div class="muted" style="font-size:9px;margin-top:2px">
                    Kontrol Gudang Kontainer &amp; Transparansi Alat Kelistrikan
                </div>
            </td>
            <td>
                <div class="doc-title">@yield('title')</div>
                <div class="doc-subtitle">Periode {{ $from->format('d/m/Y') }} &ndash; {{ $to->format('d/m/Y') }}</div>
            </td>
        </tr>
    </table>

    <table class="meta">
        <tr>
            <td>
                Cakupan divisi: <strong>{{ $scopeLabel }}</strong>
            </td>
            <td class="right">
                Dicetak oleh: <strong>{{ $generatedBy }}</strong> &middot; {{ now()->format('d/m/Y H:i') }}
            </td>
        </tr>
    </table>

    @yield('content')

    <div class="footer">
        Laporan otomatis E-Inventory
        <span class="right">{{ $scopeLabel }} &middot; {{ now()->format('d/m/Y H:i') }}</span>
    </div>
</body>

</html>
