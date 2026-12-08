<!doctype html>
{{-- Page d'attente pendant une mise à jour : enregistrée telle quelle, donc sans aucun fichier extérieur. --}}
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<meta http-equiv="refresh" content="20">
<title>{{ __('De retour dans un instant') }}</title>
<style>
body{margin:0;min-height:100vh;display:grid;place-items:center;font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:#faf8f4;color:#1b1f2a;text-align:center}
main{padding:2rem;max-width:26rem}h1{font-size:1.6rem;margin:0 0 .6rem}p{margin:0;color:#556;line-height:1.6}
i{display:block;width:2.2rem;height:2.2rem;margin:0 auto 1.4rem;border:3px solid #d9d4c8;border-top-color:#1b1f2a;border-radius:50%;animation:t 1s linear infinite}
@keyframes t{to{transform:rotate(1turn)}}@media (prefers-reduced-motion:reduce){i{animation:none}}
</style>
</head>
<body><main><i aria-hidden="true"></i><h1>{{ __('De retour dans un instant') }}</h1><p>{{ __('Ce site est en cours de mise à jour. La page se rechargera toute seule.') }}</p></main></body>
</html>
