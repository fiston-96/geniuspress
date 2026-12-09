<?php

namespace App\Site;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Statistiques intégrées, sans cookie ni donnée personnelle : compteurs par jour (pages vues,
 * visiteurs, pages, sources, appareils) dans « site_stats ». Un visiteur est reconnu pour la journée
 * par une empreinte (adresse IP + navigateur + jour + clé du site) gardée en cache, jamais en base :
 * aucun consentement n'est nécessaire. Ni les personnes connectées, ni les robots ne sont comptés.
 */
final class Analytics
{
    private const BOTS = '/bot|crawl|spider|slurp|preview|facebookexternalhit|whatsapp|curl|wget|python|httpclient|headless|lighthouse|monitor|uptime/i';

    public static function enabled(): bool
    {
        return (bool) Setting::read('analytics_enabled', true);
    }

    /** Compte une page vue du site public. */
    public static function record(Request $request, SiteContext $site): void
    {
        if (! self::enabled() || $site->preview || ! $request->isMethod('GET') || $request->user()
            || $request->header('Purpose') === 'prefetch' || $request->header('Sec-Purpose') || $request->boolean('capture')
            || preg_match(self::BOTS, (string) $request->userAgent()) || ! $request->userAgent()) {
            return;
        }
        try {
            $day = now()->toDateString();
            $path = mb_substr('/'.trim($request->path(), '/'), 0, 190);
            $counts = [['views', ''], ['page', $path], ['device', self::device((string) $request->userAgent())], ['source', self::source($request)]];
            $fingerprint = hash('sha256', $day.'|'.$request->ip().'|'.$request->userAgent().'|'.config('app.key'));
            if (Cache::add('gp-visit:'.$fingerprint, 1, now()->endOfDay())) {
                $counts[] = ['visitors', ''];
            }
            foreach ($counts as [$kind, $key]) {
                DB::table('site_stats')->upsert(['day' => $day, 'kind' => $kind, 'key' => $key, 'views' => 1], ['day', 'kind', 'key'], ['views' => DB::raw('views + 1')]);
            }
        } catch (Throwable $e) {
            report($e); // Une statistique perdue n'empêche jamais d'afficher la page.
        }
    }

    /** Rapport sur les N derniers jours : totaux, série par jour, pages, sources, appareils. */
    public static function report(int $days): array
    {
        $from = now()->subDays($days - 1)->toDateString();
        $rows = DB::table('site_stats')->where('day', '>=', $from);
        $sum = fn (string $kind) => (int) (clone $rows)->where('kind', $kind)->sum('views');
        $top = fn (string $kind, int $limit = 10) => (clone $rows)->where('kind', $kind)->groupBy('key')
            ->selectRaw('`key` as label, sum(views) as total')->orderByDesc('total')->limit($limit)->get()
            ->map(fn ($r) => ['label' => (string) $r->label, 'total' => (int) $r->total])->all();
        $daily = (clone $rows)->whereIn('kind', ['views', 'visitors'])->get(['day', 'kind', 'views'])
            ->groupBy(fn ($r) => Carbon::parse($r->day)->toDateString());

        $series = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = now()->subDays($i)->toDateString();
            $series[] = [
                'day' => $date,
                'views' => (int) ($daily->get($date)?->firstWhere('kind', 'views')?->views ?? 0),
                'visitors' => (int) ($daily->get($date)?->firstWhere('kind', 'visitors')?->views ?? 0),
            ];
        }

        return [
            'views' => $sum('views'),
            'visitors' => $sum('visitors'),
            'series' => $series,
            'pages' => $top('page'),
            'sources' => $top('source'),
            'devices' => $top('device', 3),
        ];
    }

    private static function device(string $agent): string
    {
        return match (true) {
            (bool) preg_match('/ipad|tablet|kindle|silk|(android(?!.*mobile))/i', $agent) => 'tablet',
            (bool) preg_match('/mobi|iphone|ipod|android|blackberry|opera mini|windows phone/i', $agent) => 'mobile',
            default => 'desktop',
        };
    }

    /** Site d'où vient le visiteur (« direct » sans référent, ou depuis le site lui-même). */
    private static function source(Request $request): string
    {
        $host = strtolower((string) parse_url((string) $request->headers->get('referer'), PHP_URL_HOST));
        $host = preg_replace('/^(www\.|m\.|l\.|lm\.)/', '', $host);

        return $host === '' || $host === preg_replace('/^www\./', '', strtolower($request->getHost())) ? '' : mb_substr($host, 0, 190);
    }
}
