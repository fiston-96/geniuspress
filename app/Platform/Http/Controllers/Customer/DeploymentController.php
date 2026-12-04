<?php

namespace App\Platform\Http\Controllers\Customer;

use App\Hosting\Trials;
use App\Http\Controllers\Controller;
use App\Platform\Deploy\Deployer;
use App\Platform\Deploy\DeployException;
use App\Platform\Deploy\TokenCpanelApi;
use App\Platform\Models\Deployment;
use App\Platform\Models\Service;
use App\Platform\Suppliers\Whm\WhmClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * « Installer mon site sur mon hébergement » : le client copie lui-même un de ses sites GeniusPress
 * vers son hébergement cPanel (acheté chez nous, ou chez un autre hébergeur avec une clé d'API),
 * puis suit l'installation étape par étape, et la relance lui-même en cas d'erreur.
 */
class DeploymentController extends Controller
{
    private const HOST = '/^[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?(\.[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?)+$/i';

    public function create(Request $request, Trials $trials)
    {
        $customer = $request->user('customer');

        return view('platform.customer.deploy-create', [
            'sites' => $trials->sitesFor($customer)->filter->isLive()->values(),
            'services' => $this->services($customer),
            'selected' => (string) $request->query('site', ''),
            'deployments' => Deployment::query()->where('customer_id', $customer->id)->latest('id')->limit(10)->get(),
        ]);
    }

    public function store(Request $request, Trials $trials, WhmClient $whm)
    {
        $customer = $request->user('customer');
        $services = $this->services($customer);
        $data = $request->validate([
            'site' => ['required', 'string', Rule::in($trials->sitesFor($customer)->filter->isLive()->pluck('slug')->all())],
            'target' => ['required', Rule::in([Deployment::TARGET_SERVICE, Deployment::TARGET_CPANEL])],
            'service' => ['required_if:target,service', 'nullable', 'integer', Rule::in($services->pluck('id')->all())],
            'cpanel_host' => ['required_if:target,cpanel', 'nullable', 'string', 'max:190', 'regex:'.self::HOST],
            'cpanel_user' => ['required_if:target,cpanel', 'nullable', 'string', 'max:32', 'regex:/^[a-z][a-z0-9_-]{0,31}$/i'],
            'cpanel_token' => ['required_if:target,cpanel', 'nullable', 'string', 'max:128', 'regex:/^[A-Za-z0-9]{16,128}$/'],
            'domain' => ['required_if:target,cpanel', 'nullable', 'string', 'max:190', 'regex:'.self::HOST],
            'confirm' => ['accepted'],
        ], [
            'site.in' => __('Choisissez un de vos sites en ligne.'),
            'service.in' => __('Choisissez un de vos hébergements cPanel.'),
            'cpanel_host.regex' => __('Indiquez l’adresse de votre cPanel sans https:// ni port (ex. cpanel.monhebergeur.com ou mondomaine.com).'),
            'cpanel_token.regex' => __('Clé d’API invalide : collez-la telle que cPanel l’affiche (lettres et chiffres).'),
            'domain.regex' => __('Nom de domaine invalide (ex. monsite.com, sans https://).'),
            'confirm.accepted' => __('Confirmez que le contenu actuel du dossier du site peut être mis de côté.'),
        ]);
        $site = $trials->siteOf($customer, $data['site']);

        if ($data['target'] === Deployment::TARGET_SERVICE) {
            $service = $services->firstWhere('id', (int) $data['service']);
            if (! $whm->configured()) {
                throw ValidationException::withMessages(['service' => __('L’installation automatique sur cet hébergement n’est pas disponible pour le moment. Réessayez plus tard.')]);
            }
            $fields = ['target' => Deployment::TARGET_SERVICE, 'service_id' => $service->id, 'domain' => strtolower((string) $service->domain), 'server_ip' => $service->server_ip];
        } else {
            $host = strtolower(trim($data['cpanel_host']));
            $domain = strtolower(trim($data['domain']));
            // La clé est essayée tout de suite : une erreur de saisie se corrige sur ce formulaire.
            try {
                (new TokenCpanelApi($host, $data['cpanel_user'], $data['cpanel_token']))->uapi('DomainInfo', 'single_domain_data', ['domain' => $domain]);
            } catch (DeployException $e) {
                throw ValidationException::withMessages(['cpanel_token' => $e->getMessage()]);
            }
            $fields = ['target' => Deployment::TARGET_CPANEL, 'cpanel_host' => $host, 'cpanel_user' => $data['cpanel_user'], 'cpanel_token' => $data['cpanel_token'], 'domain' => $domain];
        }

        $running = Deployment::query()->where('customer_id', $customer->id)->where('domain', $fields['domain'])->whereIn('status', ['running', 'failed'])->first();
        if ($running) {
            return redirect()->route('platform.customer.deployments.show', $running)
                ->with('status', __('Une installation vers :domain est déjà en cours : reprenez-la ici.', ['domain' => $fields['domain']]));
        }

        $deployment = Deployment::create($fields + [
            'customer_id' => $customer->id, 'site_slug' => $site->slug, 'site_name' => $site->name, 'status' => 'running', 'step' => Deployer::STEPS[0],
        ]);

        return redirect()->route('platform.customer.deployments.show', $deployment);
    }

    public function show(Request $request, Deployment $deployment)
    {
        $this->own($request, $deployment);

        return view('platform.customer.deploy-show', ['deployment' => $deployment, 'state' => $this->state($deployment)]);
    }

    /** Étape suivante (appelée par la page de progression) ; une seule à la fois par installation. */
    public function advance(Request $request, Deployment $deployment, Deployer $deployer)
    {
        $this->own($request, $deployment);
        $lock = Cache::lock('deployment:'.$deployment->id, 1200);
        if ($deployment->isRunning() && $lock->get()) {
            try {
                ignore_user_abort(true);
                set_time_limit(1200);
                $deployer->advance($deployment);
            } finally {
                $lock->release();
            }
        }

        return response()->json($this->state($deployment->fresh()));
    }

    public function retry(Request $request, Deployment $deployment, Deployer $deployer)
    {
        $this->own($request, $deployment);
        $deployer->retry($deployment);

        return redirect()->route('platform.customer.deployments.show', $deployment);
    }

    private function own(Request $request, Deployment $deployment): void
    {
        abort_unless($deployment->customer_id === $request->user('customer')->id, 404);
    }

    /** Hébergements cPanel du client prêts à recevoir un site. */
    private function services($customer)
    {
        return Service::query()->where('customer_id', $customer->id)->where('provider', 'whm')->where('status', 'active')
            ->whereNotNull('account')->whereNotNull('domain')->latest('id')->get();
    }

    /** État pour la page de progression (et son rafraîchissement). */
    private function state(Deployment $d): array
    {
        $current = array_search($d->step, Deployer::STEPS, true);
        $steps = [];
        foreach (Deployer::labels() as $key => $label) {
            $i = array_search($key, Deployer::STEPS, true);
            $steps[] = ['key' => $key, 'label' => $label, 'state' => match (true) {
                $d->isDone() || $i < $current => 'done',
                $i === $current => $d->status === 'failed' ? 'failed' : 'current',
                default => 'todo',
            }];
        }
        $done = $d->isDone();

        return [
            'status' => $d->status,
            'step' => $d->step,
            'error' => $d->error,
            'steps' => $steps,
            'site_url' => $done ? $d->siteUrl() : null,
            'admin_url' => $done ? $d->siteUrl('admin') : null,
            'login_url' => $done ? $d->loginLink() : null,
            'backup_dir' => $d->backup_dir,
            'dns_ok' => $done && $d->server_ip && \App\Platform\Deploy\PublicAddress::lookup($d->domain) === $d->server_ip,
        ];
    }
}
