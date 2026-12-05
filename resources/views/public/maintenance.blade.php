{{-- Écran « Bientôt disponible » du mode maintenance (App\Site\Maintenance), sans page choisie. --}}
@php($primary = preg_match('/^#[0-9a-fA-F]{6}$/', $settings['primary_color'] ?? '') ? $settings['primary_color'] : '#1e3a8a')
<!DOCTYPE html>
<html lang="{{ $locale }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title }} · {{ $settings['site_name'] ?? 'GeniusPress' }}</title>
    <link rel="icon" href="{{ $settings['favicon_url'] ?? asset('favicon.svg') }}">
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px; box-sizing: border-box; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; color: #0f172a; background: linear-gradient(160deg, #f8fafc, color-mix(in srgb, {{ $primary }} 10%, #fff)); }
        main { max-width: 560px; text-align: center; }
        img { max-height: 64px; max-width: 220px; margin-bottom: 24px; }
        .name { margin: 0 0 28px; font-weight: 700; letter-spacing: .02em; color: {{ $primary }}; }
        h1 { margin: 0 0 14px; font-size: clamp(2rem, 6vw, 3rem); line-height: 1.1; }
        p { margin: 0; font-size: 1.1rem; line-height: 1.6; color: #475569; white-space: pre-line; }
        .bar { width: 72px; height: 4px; margin: 28px auto 0; border-radius: 4px; background: {{ $primary }}; }
    </style>
</head>
<body>
    <main>
        @if (! empty($settings['logo_url']) && preg_match('#^(https?://|/(?!/))#', $settings['logo_url']))
            <img src="{{ $settings['logo_url'] }}" alt="{{ $settings['site_name'] ?? '' }}">
        @else
            <p class="name">{{ $settings['site_name'] ?? '' }}</p>
        @endif
        <h1>{{ $title }}</h1>
        <p>{{ $message }}</p>
        <div class="bar" aria-hidden="true"></div>
    </main>
</body>
</html>
