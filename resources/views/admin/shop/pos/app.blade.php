{{-- Caisse plein écran (resources/js/pos) : $boot vient de PosController::show. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <title>{{ __('Caisse') }} · {{ $boot['session']['register'] }}</title>
    @include('partials.brand-head')
    @vite(['resources/css/app.css', 'resources/js/pos/main.jsx'])
</head>
<body class="overflow-hidden antialiased">
    <div id="pos"></div>
    @php($boot['i18n'] = app('translator')->getLoader()->load(app()->getLocale(), '*', '*'))
    <script type="application/json" id="gp-boot">{!! json_encode($boot, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!}</script>
</body>
</html>
