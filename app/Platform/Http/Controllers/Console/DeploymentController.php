<?php

namespace App\Platform\Http\Controllers\Console;

use App\Http\Controllers\Controller;
use App\Platform\Deploy\Deployer;
use App\Platform\Models\Deployment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Installations « mon site sur mon hébergement » : où en est chacune, l'erreur rencontrée, et la
 * reprise à l'étape qui a échoué (le client voit la suite dans son espace).
 */
class DeploymentController extends Controller
{
    public const FILTERS = ['all', 'running', 'failed', 'done'];

    public function index(Request $request)
    {
        $filter = in_array($request->query('etat'), self::FILTERS, true) ? (string) $request->query('etat') : 'all';

        return view('platform.admin.deployments', [
            'filter' => $filter,
            'deployments' => Deployment::query()->with(['customer', 'service'])
                ->when($filter !== 'all', fn ($q) => $q->where('status', $filter))
                ->latest('id')->paginate(30)->withQueryString(),
            'counts' => Deployment::query()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status')->all(),
            'labels' => Deployer::labels(),
        ]);
    }

    /** Remet l'installation en route à partir de l'étape qui a échoué. */
    public function retry(Deployment $deployment, Deployer $deployer)
    {
        if ($deployment->status !== 'failed') {
            return back()->withErrors(['deployment' => __('Seule une installation en échec peut être reprise.')]);
        }
        $deployer->retry($deployment);

        return back()->with('status', __('Installation remise en route : suivez-la ici, ou elle reprendra quand le client ouvrira sa page d’installation.'));
    }

    /**
     * Fait avancer l'installation d'une étape depuis la console (même verrou que l'espace client,
     * pour qu'une étape ne tourne jamais deux fois). Le lien de connexion du client n'est pas renvoyé.
     */
    public function advance(Deployment $deployment, Deployer $deployer)
    {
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
        $d = $deployment->fresh();

        return response()->json([
            'status' => $d->status,
            'step' => $d->step,
            'label' => $d->isDone() ? __('Terminée') : (Deployer::labels()[$d->step] ?? $d->step),
            'error' => $d->error,
        ]);
    }
}
