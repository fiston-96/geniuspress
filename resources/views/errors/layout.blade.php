{{--
    Pages d'erreur génériques (administration, formulaires, liens expirés…) : traduisibles, sans base
    de données ni script (elles doivent s'afficher même quand le site est en panne). La page 404 des
    visiteurs du site vient du thème (SiteResponder), pas d'ici.
--}}
@php
    $code = $code ?? 500;
    $siteName = rescue(fn () => \App\Models\Setting::read('site_name'), null, false) ?: config('app.name', 'GeniusPress');
    // Message explicite d'une erreur 4xx (abort avec un texte traduit) : déjà rédigé pour l'utilisateur.
    // Les messages techniques de Laravel (en anglais) ne sont jamais montrés.
    $raw = isset($exception) ? trim($exception->getMessage()) : '';
    $technical = $raw === '' || str_contains($raw, '\\') || str_starts_with($raw, 'No query results')
        || in_array($raw, ['This action is unauthorized.', 'Unauthenticated.', 'Invalid signature.', 'CSRF token mismatch.', 'Too Many Attempts.', 'Not Found', 'Forbidden', 'Unauthorized', 'Server Error', 'Service Unavailable', 'Page Expired'], true);
    $detail = $code < 500 && ! $technical ? $raw : null;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title }} · {{ $siteName }}</title>
    <style>
        :root { color-scheme: light; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #f8fafc; color: #0f172a; font: 16px/1.6 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; padding: 24px; box-sizing: border-box; }
        main { max-width: 460px; text-align: center; }
        .code { font-size: 14px; font-weight: 600; letter-spacing: .08em; color: #64748b; }
        h1 { margin: 8px 0 12px; font-size: 26px; line-height: 1.25; }
        p { margin: 0 0 12px; color: #475569; }
        .detail { background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 10px 14px; color: #334155; }
        a { display: inline-block; margin-top: 12px; padding: 10px 18px; border-radius: 10px; background: #0f172a; color: #fff; text-decoration: none; font-weight: 600; }
        a + a { background: transparent; color: #0f172a; border: 1px solid #cbd5e1; margin-left: 6px; }
    </style>
</head>
<body>
    <main>
        <div class="code">{{ __('Erreur :code', ['code' => $code]) }}</div>
        <h1>{{ $title }}</h1>
        <p>{{ $message }}</p>
        @if ($detail)<p class="detail">{{ $detail }}</p>@endif
        <a href="{{ url('/') }}">{{ __('Accueil du site') }}</a>@if (in_array($code, [403, 419, 429], true))<a href="javascript:history.back()">{{ __('Revenir en arrière') }}</a>@endif
    </main>
</body>
</html>
