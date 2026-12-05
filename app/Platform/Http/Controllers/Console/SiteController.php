<?php

namespace App\Platform\Http\Controllers\Console;

use App\Hosting\HostingException;
use App\Hosting\Site;
use App\Hosting\SiteProvisioner;
use App\Http\Controllers\Controller;
use App\Platform\PlatformHostingAccounts;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Sites hébergés sur la plateforme (essais et sites payés) : liste, place occupée, ouverture de
 * l'administration pour l'assistance, suspension, prolongation et suppression.
 */
class SiteController extends Controller
{
    public const FILTERS = ['all', 'active', 'trial', 'expired', 'suspended', 'failed', 'deleted'];

    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $filter = in_array($request->query('etat'), self::FILTERS, true) ? (string) $request->query('etat') : 'all';

        $sites = Site::query()
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('slug', 'like', "%{$search}%")
                ->orWhere('owner_email', 'like', "%{$search}%")->orWhere('host', 'like', "%{$search}%")))
            ->when($filter === 'all', fn ($q) => $q->where('status', '!=', Site::STATUS_DELETED))
            ->when($filter === 'active', fn ($q) => $q->where('status', Site::STATUS_ACTIVE)->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now())))
            ->when($filter === 'trial', fn ($q) => $q->where('kind', 'trial')->whereIn('status', Site::LIVE))
            ->when($filter === 'expired', fn ($q) => $q->where(fn ($q) => $q->where('status', Site::STATUS_EXPIRED)
                ->orWhere(fn ($q) => $q->where('status', Site::STATUS_ACTIVE)->where('expires_at', '<=', now()))))
            ->when(in_array($filter, ['suspended', 'failed', 'deleted'], true), fn ($q) => $q->where('status', $filter))
            ->latest('id')->paginate(30)->withQueryString();

        $customers = PlatformHostingAccounts::customers($sites->pluck('account_id')->all());

        return view('platform.admin.sites', [
            'sites' => $sites,
            'search' => $search,
            'filter' => $filter,
            'customers' => $customers,
            'sizes' => $sites->getCollection()->filter->isLive()->mapWithKeys(fn (Site $s) => [$s->id => self::size($s)])->all(),
            'counts' => [
                'live' => Site::query()->whereIn('status', Site::LIVE)->count(),
                'trial' => Site::query()->where('kind', 'trial')->whereIn('status', Site::LIVE)->count(),
                'suspended' => Site::query()->where('status', Site::STATUS_SUSPENDED)->count(),
                'failed' => Site::query()->where('status', Site::STATUS_FAILED)->count(),
            ],
            'max' => (int) config('hosting.max_sites'),
            'enabled' => (bool) config('hosting.enabled'),
        ]);
    }

    /** Ouvre l'administration du site (assistance), par son lien de connexion à usage unique. */
    public function open(Request $request, Site $site, SiteProvisioner $provisioner)
    {
        abort_unless($site->isLive(), 404);
        try {
            $url = $provisioner->loginUrl($site);
        } catch (HostingException $e) {
            return back()->withErrors(['site' => $e->getMessage()]);
        }
        Log::info('Console : administration d’un site hébergé ouverte.', ['site' => $site->slug, 'operator' => $request->user('operator')?->email]);

        return redirect()->away($url);
    }

    public function suspend(Request $request, Site $site, SiteProvisioner $provisioner)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:200']]);

        return $this->apply(fn () => $provisioner->suspend($site, $data['reason']), __('Site suspendu : ses visiteurs voient une page d’attente.'));
    }

    public function resume(Site $site, SiteProvisioner $provisioner)
    {
        return $this->apply(fn () => $provisioner->resume($site), __('Site rétabli.'));
    }

    public function extend(Request $request, Site $site, SiteProvisioner $provisioner)
    {
        $data = $request->validate(['days' => ['required', 'integer', 'min:1', 'max:365']]);

        return $this->apply(fn () => $provisioner->extend($site, (int) $data['days']), trans_choice('{1} Site prolongé d’un jour.|[2,*] Site prolongé de :count jours.', (int) $data['days']));
    }

    /** Suppression définitive (fichiers et base) : il faut retaper l'adresse du site. */
    public function destroy(Request $request, Site $site, SiteProvisioner $provisioner)
    {
        $request->validate(['confirm' => ['required', 'string', 'in:'.$site->slug]], ['confirm.in' => __('Tapez exactement l’adresse du site (:slug) pour confirmer.', ['slug' => $site->slug])]);
        Log::warning('Console : site hébergé supprimé.', ['site' => $site->slug, 'operator' => $request->user('operator')?->email]);

        return $this->apply(fn () => $provisioner->delete($site), __('Site supprimé, avec ses fichiers et sa base de données.'));
    }

    private function apply(callable $action, string $done)
    {
        try {
            $action();
        } catch (HostingException $e) {
            return back()->withErrors(['site' => $e->getMessage()]);
        } catch (Throwable $e) {
            report($e);

            return back()->withErrors(['site' => __('L’opération a échoué. Le détail est dans le journal du serveur.')]);
        }

        return back()->with('status', $done);
    }

    /**
     * Place occupée par le site (fichiers + base de données), en Mo. Calculée au plus une fois
     * toutes les six heures par site, pour que la liste reste rapide.
     */
    public static function size(Site $site): ?float
    {
        return Cache::remember('console-site-size:'.$site->id, now()->addHours(6), function () use ($site) {
            $bytes = 0;
            $dir = $site->directory();
            if (is_dir($dir)) {
                try {
                    foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)) as $file) {
                        $bytes += $file->isFile() && ! $file->isLink() ? $file->getSize() : 0;
                    }
                } catch (Throwable) {
                    // Dossier illisible : on garde ce qui a été compté.
                }
            }
            if ($site->database) {
                $bytes += (int) rescue(fn () => DB::connection()->getDriverName() === 'mysql'
                    ? DB::selectOne('SELECT COALESCE(SUM(data_length + index_length), 0) AS size FROM information_schema.tables WHERE table_schema = ?', [$site->database])->size
                    : 0, 0, report: false);
            }

            return round($bytes / 1048576, 1);
        });
    }
}
