{{-- Gabarit d'impression de la boutique (sans le menu de l'administration) : A4 ou ticket 80 mm. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title')</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body { margin: 0; background: #eef0f3; color: #111827; font: 13px/1.45 system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif; }
        .sheet { background: #fff; margin: 24px auto; padding: 18mm 16mm; width: 210mm; min-height: 297mm; box-shadow: 0 1px 4px rgba(0,0,0,.12); position: relative; }
        .sheet.ticket { width: 80mm; min-height: 0; padding: 4mm 3mm; font-size: 12px; }
        .bar { position: sticky; top: 0; display: flex; justify-content: center; gap: 8px; padding: 10px; background: #111827; }
        .bar button, .bar a { border: 0; border-radius: 8px; padding: 8px 14px; font: 600 13px system-ui, sans-serif; cursor: pointer; text-decoration: none; background: #fff; color: #111827; }
        h1 { font-size: 20px; margin: 0; letter-spacing: -.01em; }
        h2 { font-size: 13px; margin: 0 0 4px; text-transform: uppercase; letter-spacing: .04em; color: #6b7280; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; font-size: 11px; text-transform: uppercase; letter-spacing: .04em; color: #6b7280; border-bottom: 1px solid #d1d5db; padding: 6px 4px; }
        td { padding: 6px 4px; border-bottom: 1px solid #eef0f3; vertical-align: top; }
        .r { text-align: right; } .c { text-align: center; } .muted { color: #6b7280; } .small { font-size: 11px; } .num { font-variant-numeric: tabular-nums; white-space: nowrap; }
        .strong { font-weight: 700; } .grid { display: flex; justify-content: space-between; gap: 24px; } .box { border: 1px solid #e5e7eb; border-radius: 8px; padding: 10px 12px; }
        .totals { margin-left: auto; width: 45%; margin-top: 12px; } .totals td { border: 0; padding: 3px 4px; } .totals tr.total td { border-top: 2px solid #111827; font-size: 15px; font-weight: 700; padding-top: 6px; }
        .footer { margin-top: 28px; padding-top: 10px; border-top: 1px solid #e5e7eb; font-size: 11px; color: #6b7280; text-align: center; white-space: pre-line; }
        .stamp { position: absolute; top: 40%; left: 0; right: 0; text-align: center; font-size: 80px; font-weight: 800; color: rgba(220,38,38,.12); transform: rotate(-18deg); pointer-events: none; }
        .ticket table td, .ticket table th { padding: 2px 0; border: 0; } .ticket .sep { border-top: 1px dashed #6b7280; margin: 6px 0; } .ticket h1 { font-size: 15px; }
        @page { size: A4; margin: 0; }
        @media print {
            body { background: #fff; } .bar { display: none; } .sheet { margin: 0; box-shadow: none; }
            .sheet.ticket { margin: 0; }
        }
        @yield('style')
    </style>
</head>
<body>
    <div class="bar"><button type="button" onclick="window.print()">{{ __('Imprimer') }}</button><button type="button" onclick="window.close()">{{ __('Fermer') }}</button></div>
    @yield('content')
    @if (! empty($autoprint))<script>window.addEventListener('load', () => setTimeout(() => window.print(), 150));</script>@endif
</body>
</html>
