<?php

namespace App\Platform\Deploy;

use App\Hosting\Site;
use App\Hosting\SiteCommandRunner;
use App\Platform\LicenseKeys;
use App\Platform\Models\Deployment;
use App\Platform\Models\License;
use App\Platform\Notifications\SiteDeployed;
use App\Platform\PlatformNotifier;
use App\Platform\Suppliers\Whm\WhmClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Installation d'un site GeniusPress hébergé sur un hébergement cPanel du client, faite par le
 * client lui-même depuis son espace : une étape à chaque appel de advance(), relançable à tout
 * moment (« Réessayer ») à partir de l'étape qui a échoué.
 *
 *  1. prepare   dossier du site et adresse du serveur (API cPanel), PHP 8.3 si l'hébergeur le permet
 *  2. database  base MySQL, utilisateur et droits (API cPanel), sans mot de passe montré au client
 *  3. export    export du site hébergé (zip au format d'export), dans son propre processus
 *  4. upload    dépôt d'un installateur à usage unique dans le dossier du site (API cPanel)
 *  5-10.        l'installateur, appelé à l'adresse du serveur : vérifications (PHP, extensions, place),
 *               téléchargement de GeniusPress, mise en place (l'ancien contenu est mis de côté, jamais
 *               supprimé), copie du site, installation + import, finalisation (clé de licence pour l'IA,
 *               lien pour choisir le mot de passe), puis il s'efface.
 *
 * Les erreurs sont en français et disent au client ce qu'il peut faire lui-même.
 */
class Deployer
{
    public const STEPS = ['prepare', 'database', 'export', 'upload', 'check', 'download', 'extract', 'site', 'install', 'finish'];

    /** Étapes exécutées par l'installateur déposé chez le client. */
    public const REMOTE = ['check', 'download', 'extract', 'site', 'install', 'finish'];

    /** Durée de validité de l'installateur et des liens de téléchargement. */
    public const LIFETIME_HOURS = 4;

    public function __construct(private WhmClient $whm, private SiteCommandRunner $runner, private LicenseKeys $keys) {}

    /** @return array<string, string> libellé de chaque étape, pour la page de progression */
    public static function labels(): array
    {
        return [
            'prepare' => __('Vérification de l’hébergement'),
            'database' => __('Création de la base de données'),
            'export' => __('Préparation de votre site'),
            'upload' => __('Envoi de l’installateur'),
            'check' => __('Vérification du serveur (PHP, extensions, place)'),
            'download' => __('Téléchargement de GeniusPress'),
            'extract' => __('Mise en place des fichiers'),
            'site' => __('Copie de votre site'),
            'install' => __('Installation et import de vos pages'),
            'finish' => __('Finalisation'),
        ];
    }

    public function api(Deployment $d): CpanelApi
    {
        return $d->target === Deployment::TARGET_SERVICE
            ? new WhmCpanelApi($this->whm, (string) $d->service?->account)
            : new TokenCpanelApi((string) $d->cpanel_host, (string) $d->cpanel_user, (string) $d->cpanel_token);
    }

    /** Exécute l'étape en cours ; en cas d'échec, l'installation s'arrête avec un message pour le client. */
    public function advance(Deployment $d): void
    {
        if (! $d->isRunning()) {
            return;
        }
        $step = $d->step;
        try {
            $next = match ($step) {
                'prepare' => $this->prepare($d),
                'database' => $this->database($d),
                'export' => $this->export($d),
                'upload' => $this->upload($d),
                default => $this->remote($d, $step),
            };
        } catch (DeployException $e) {
            $d->update(['status' => 'failed', 'error' => $e->getMessage()]);

            return;
        } catch (Throwable $e) {
            report($e);
            $d->update(['status' => 'failed', 'error' => __('Une erreur inattendue a interrompu l’installation. Cliquez sur Réessayer ; si elle revient, notre équipe est déjà prévenue.')]);

            return;
        }

        if ($next === null) {
            $this->complete($d);
        } else {
            $d->update(['step' => $next, 'error' => null]);
        }
    }

    /** « Réessayer » : reprise à l'étape qui a échoué. */
    public function retry(Deployment $d): void
    {
        if ($d->status === 'failed') {
            $d->update(['status' => 'running', 'error' => null]);
        }
    }

    private function next(string $step): ?string
    {
        $i = array_search($step, self::STEPS, true);

        return self::STEPS[$i + 1] ?? null;
    }

    private function prepare(Deployment $d): string
    {
        $api = $this->api($d);
        $info = (array) $api->uapi('DomainInfo', 'single_domain_data', ['domain' => $d->domain]);
        $docroot = rtrim((string) ($info['documentroot'] ?? ''), '/');
        if ($docroot === '' || ! str_starts_with($docroot, '/')) {
            throw new DeployException(__('Le domaine :domain n’est pas dans ce compte cPanel. Ajoutez-le dans cPanel (Domaines), ou choisissez le bon domaine, puis réessayez.', ['domain' => $d->domain]));
        }

        // Adresse du serveur qui répond pour ce domaine : celle du compte si elle est publique.
        $ip = (string) ($info['ip'] ?? '');
        if (! PublicAddress::isPublic($ip)) {
            $ip = $d->target === Deployment::TARGET_SERVICE ? (string) $d->service?->server_ip : PublicAddress::resolve((string) $d->cpanel_host);
        }
        if (! PublicAddress::isPublic($ip)) {
            throw new DeployException(__('Impossible de trouver l’adresse du serveur de votre hébergement. Réessayez dans quelques minutes.'));
        }
        $d->update(['docroot' => $docroot, 'server_ip' => $ip]);
        $this->preferPhp83($api, $d->domain);

        return 'database';
    }

    /** PHP 8.3 ou plus récent pour le domaine, si l'hébergeur le permet par l'API (sinon, l'étape « check » guide le client). */
    private function preferPhp83(CpanelApi $api, string $domain): void
    {
        try {
            $versions = (array) (($api->uapi('LangPHP', 'php_get_installed_versions') ?? [])['versions'] ?? []);
            $number = fn (string $v) => preg_match('/php(\d)(\d+)$/', $v, $m) ? (int) ($m[1].$m[2]) : 0;
            $best = collect($versions)->filter(fn ($v) => $number((string) $v) >= 83)->sortBy($number)->last();
            $current = collect((array) $api->uapi('LangPHP', 'php_get_vhost_versions'))->firstWhere('vhost', $domain);
            if ($best && $number((string) ($current['version'] ?? '')) < 83) {
                $api->uapi('LangPHP', 'php_set_vhost_versions', ['version' => $best, 'vhost' => $domain]);
            }
        } catch (DeployException) {
            // Sélecteur de PHP propre à l'hébergeur (CloudLinux…) : le client le règle lui-même si besoin.
        }
    }

    private function database(Deployment $d): string
    {
        $api = $this->api($d);
        if (! $d->db_name) {
            $rules = (array) $api->uapi('Mysql', 'get_restrictions');
            $prefix = (string) ($rules['prefix'] ?? '');
            $max = min((int) ($rules['max_database_name_length'] ?? 64) ?: 64, (int) ($rules['max_username_length'] ?? 32) ?: 32);
            $name = substr($prefix.'gp'.Str::lower(Str::random(6)), 0, max(8, $max));
            $d->update(['db_name' => $name, 'db_user' => $name, 'db_password' => Str::password(32, symbols: false)]);
        }
        if (! $d->did('db')) {
            $this->tolerateExisting(fn () => $api->uapi('Mysql', 'create_database', ['name' => $d->db_name]));
            $d->mark('db');
        }
        if (! $d->did('db_user')) {
            $this->tolerateExisting(fn () => $api->uapi('Mysql', 'create_user', ['name' => $d->db_user, 'password' => $d->db_password]));
            $d->mark('db_user');
        }
        if (! $d->did('db_grant')) {
            $api->uapi('Mysql', 'set_privileges_on_database', ['user' => $d->db_user, 'database' => $d->db_name, 'privileges' => 'ALL PRIVILEGES']);
            $d->mark('db_grant');
        }

        return 'export';
    }

    /** Une base ou un utilisateur déjà créé lors d'un essai précédent n'est pas une erreur. */
    private function tolerateExisting(callable $call): void
    {
        try {
            $call();
        } catch (DeployException $e) {
            if (! preg_match('/exist|déjà/i', $e->getMessage())) {
                throw $e;
            }
        }
    }

    public static function exportPath(Deployment $d): string
    {
        return storage_path('app/private/deployments/'.$d->id.'/site.zip');
    }

    private function export(Deployment $d): string
    {
        $site = Site::findLive($d->site_slug);
        if (! $site) {
            throw new DeployException(__('Ce site n’est plus disponible chez GeniusPress : il ne peut pas être copié.'));
        }
        $path = self::exportPath($d);
        File::ensureDirectoryExists(dirname($path));
        File::delete($path);
        try {
            $this->runner->run($site->slug, ['geniuspress:export', $path], 900);
        } catch (Throwable $e) {
            report($e);
            throw new DeployException(__('La copie de votre site n’a pas pu être préparée. Réessayez dans quelques minutes.'));
        }
        if (! is_file($path)) {
            throw new DeployException(__('La copie de votre site n’a pas pu être préparée. Réessayez dans quelques minutes.'));
        }

        return 'upload';
    }

    private function upload(Deployment $d): string
    {
        $package = Package::path();
        if (! $package) {
            throw new DeployException(__('Le paquet d’installation de GeniusPress n’est pas disponible pour le moment. Réessayez dans quelques minutes ; notre équipe est prévenue.'));
        }
        $customer = $d->customer;
        $script = $d->script ?: 'gp-installer-'.Str::lower(Str::random(20)).'.php';
        $key = Str::random(48);
        $download = Str::random(48);
        $expires = now()->addHours(self::LIFETIME_HOURS);

        // Une clé de licence propre au site installé : l'assistant IA y utilise les crédits du client.
        if ($d->license_id && ($old = License::find($d->license_id))) {
            $this->keys->revoke($old);
        }
        $license = $this->keys->issue($customer, $d->site_name ?: $d->domain, $d->siteUrl());

        $content = InstallerScript::render([
            'expires' => $expires->getTimestamp(),
            'key_hash' => hash('sha256', $key),
            'package_url' => route('platform.deployments.file', [$d, 'paquet']).'?t='.$download,
            'site_url' => route('platform.deployments.file', [$d, 'site']).'?t='.$download,
            'db' => ['name' => $d->db_name, 'user' => $d->db_user, 'password' => $d->db_password],
            'site' => ['name' => $d->site_name ?: $d->domain, 'locale' => $customer->locale ?: 'fr', 'url' => $d->siteUrl()],
            'admin' => ['name' => $customer->name, 'email' => $customer->email, 'password' => Str::password(24, symbols: false)],
            'license' => $license['key'],
            'platform_url' => rtrim((string) config('app.url'), '/'),
        ]);
        $this->api($d)->uapi('Fileman', 'save_file_content', ['dir' => $d->docroot, 'file' => $script, 'content' => $content]);

        $d->update([
            'script' => $script, 'script_key' => $key, 'download_hash' => hash('sha256', $download), 'download_expires_at' => $expires,
            'license_id' => $license['license']->id,
        ]);

        // Reprise après un installateur expiré : on retourne à l'étape distante interrompue.
        $resume = ($d->progress ?? [])['resume'] ?? null;
        if ($resume) {
            $d->mark('resume', null);

            return $resume;
        }

        return 'check';
    }

    private function remote(Deployment $d, string $step): ?string
    {
        $data = $this->callInstaller($d, $step);
        if ($data === null) {
            // Installateur expiré ou disparu : il est redéposé, puis l'étape reprend (deux fois au plus).
            $tries = (int) (($d->progress ?? [])['reuploads'] ?? 0);
            if ($tries >= 2) {
                $d->mark('reuploads', 0);
                throw new DeployException(__('L’installateur déposé sur votre hébergement ne répond pas à l’adresse :domain. Vérifiez que ce domaine est bien celui du dossier du site dans cPanel, puis réessayez.', ['domain' => $d->domain]));
            }
            $d->mark('reuploads', $tries + 1);
            $d->mark('resume', $step);

            return 'upload';
        }
        if ($step === 'extract' && ! empty($data['backup'])) {
            $d->update(['backup_dir' => mb_substr((string) $data['backup'], 0, 120)]);
        }
        if ($step === 'finish') {
            $d->update(['login_url' => (string) ($data['login_url'] ?? ''), 'login_expires_at' => now()->addMinutes(55)]);
        }

        return $this->next($step);
    }

    /** Réponse de l'installateur (« data »), null s'il faut le redéposer, exception sinon. */
    private function callInstaller(Deployment $d, string $step): ?array
    {
        $host = $d->domain;
        $ip = (string) $d->server_ip;
        $request = fn (string $scheme) => Http::withHeaders(['X-GP-Key' => (string) $d->script_key])
            ->withOptions(['verify' => false, 'curl' => [CURLOPT_RESOLVE => ["{$host}:443:{$ip}", "{$host}:80:{$ip}"]]])
            ->acceptJson()->timeout(900)->connectTimeout(20)
            ->post("{$scheme}://{$host}/{$d->script}?step={$step}");

        try {
            try {
                $response = $request('https');
            } catch (ConnectionException) {
                $response = $request('http');
            }
        } catch (ConnectionException) {
            throw new DeployException(__('Votre hébergement ne répond pas pour :domain. Réessayez dans quelques minutes.', ['domain' => $host]));
        }

        $json = $response->json();
        if (in_array($response->status(), [403, 404, 410], true) && (! is_array($json) || in_array($json['error'] ?? '', ['expired', 'forbidden'], true) || $response->status() === 404)) {
            return null;
        }
        if (! is_array($json)) {
            throw new DeployException(__('Votre hébergement a renvoyé une réponse inattendue (:status). Cliquez sur Réessayer.', ['status' => $response->status()]));
        }
        if (! empty($json['ok'])) {
            return $json;
        }

        throw new DeployException($this->explain($d, $step, $json));
    }

    /** Message pour le client d'après le code d'erreur de l'installateur. */
    private function explain(Deployment $d, string $step, array $r): string
    {
        $detail = trim((string) ($r['detail'] ?? ''));

        switch ($r['error'] ?? '') {
            case 'php':
                return __('Votre hébergement utilise PHP :version ; GeniusPress demande PHP 8.3 ou plus récent. Dans cPanel, ouvrez « Sélectionner une version de PHP » (ou « MultiPHP Manager »), choisissez 8.3 ou plus pour :domain, puis cliquez sur Réessayer.', ['version' => (string) ($r['php'] ?? '?'), 'domain' => $d->domain]);
            case 'extensions':
                return __('Il manque des extensions PHP sur votre hébergement : :list. Dans cPanel, ouvrez « Sélectionner une version de PHP » et cochez-les, puis cliquez sur Réessayer.', ['list' => implode(', ', (array) ($r['missing'] ?? []))]);
            case 'writable':
                return __('Le dossier du site n’est pas modifiable sur votre hébergement. Vérifiez ses droits dans le gestionnaire de fichiers de cPanel (755), puis réessayez.');
            case 'space':
                return __('Il reste moins de 300 Mo libres sur votre hébergement : libérez de la place ou passez à une offre plus grande, puis réessayez.');
            case 'download':
                return __('Votre hébergement n’a pas pu télécharger les fichiers depuis geniuspress.site. Réessayez dans quelques minutes ; si cela continue, votre hébergeur bloque peut-être les connexions sortantes.');
            case 'unzip':
            case 'missing_package':
                $d->update(['step' => 'download']);

                return __('Les fichiers de GeniusPress n’ont pas pu être décompressés. Cliquez sur Réessayer : ils seront téléchargés à nouveau.');
            case 'move':
                return __('Le fichier « :file » du site déjà présent n’a pas pu être mis de côté. Déplacez-le vous-même dans le gestionnaire de fichiers de cPanel, puis réessayez.', ['file' => mb_substr($detail, 0, 80)]);
            case 'install':
                return __('L’installation n’a pas abouti : :detail. Cliquez sur Réessayer.', ['detail' => mb_substr($detail !== '' ? $detail : '?', 0, 300)]);
            default:
                return __('L’installation s’est arrêtée sur une erreur de votre hébergement : :detail. Cliquez sur Réessayer.', ['detail' => mb_substr($detail !== '' ? $detail : (string) ($r['error'] ?? '?'), 0, 300)]);
        }
    }

    /** Fin : secrets effacés, copie du site supprimée, client prévenu. */
    private function complete(Deployment $d): void
    {
        $d->update([
            'status' => 'done', 'step' => 'finish', 'error' => null, 'finished_at' => now(),
            'cpanel_token' => null, 'db_password' => null, 'script_key' => null, 'download_hash' => null, 'download_expires_at' => null,
        ]);
        File::deleteDirectory(dirname(self::exportPath($d)));
        PlatformNotifier::send($d->customer, new SiteDeployed($d));
    }
}
