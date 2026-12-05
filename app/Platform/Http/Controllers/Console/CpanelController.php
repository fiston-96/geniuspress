<?php

namespace App\Platform\Http\Controllers\Console;

use App\Http\Controllers\Controller;
use App\Platform\Models\Service;
use App\Platform\Suppliers\ServiceDesk;
use App\Platform\Suppliers\Whm\WhmAccounts;
use App\Platform\Suppliers\Whm\WhmClient;
use App\Platform\Suppliers\Whm\WhmException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Comptes cPanel du serveur revendeur : espace occupé (alertes à 70 % et 85 %), ouverture de cPanel
 * en un clic, suspension, changement de formule. Les comptes créés hors de la plateforme sont listés
 * à part, pour voir tout ce qui occupe le serveur.
 */
class CpanelController extends Controller
{
    /** Seuils d'alerte de l'espace disque d'un compte, en pourcentage. */
    public const WARN = 70;

    public const ALERT = 85;

    public function index(Request $request, WhmAccounts $whm)
    {
        $error = null;
        $accounts = [];
        $packages = [];
        if ($whm->configured()) {
            try {
                $accounts = $whm->accounts($request->boolean('actualiser'));
                $packages = $whm->packages($request->boolean('actualiser'));
            } catch (WhmException $e) {
                $error = $e->getMessage();
            }
        }

        $services = Service::query()->with(['customer', 'plan'])->where('provider', 'whm')->whereNotNull('account')->latest('id')->get()->keyBy('account');
        $used = array_sum(array_column($accounts, 'used'));
        $limits = array_filter(array_column($accounts, 'limit'));

        return view('platform.admin.cpanel', [
            'configured' => $whm->configured(),
            'error' => $error,
            'accounts' => $accounts,
            'services' => $services,
            'packages' => $packages,
            'totals' => ['used' => $used, 'allocated' => array_sum($limits), 'count' => count($accounts), 'unlimited' => count($accounts) - count($limits)],
        ]);
    }

    /** Ouvre cPanel (ou le webmail) du compte, sans mot de passe. */
    public function open(Request $request, string $user, WhmAccounts $whm)
    {
        $target = $request->query('vers') === 'webmail' ? 'webmail' : 'cpanel';
        try {
            $this->assertKnown($whm, $user);
            $url = $whm->sessionFor($user, $target);
        } catch (WhmException $e) {
            return back()->withErrors(['whm' => $e->getMessage()]);
        }
        Log::info('Console : session cPanel ouverte.', ['account' => $user, 'operator' => $request->user('operator')?->email]);

        return redirect()->away($url);
    }

    public function suspend(Request $request, string $user, WhmAccounts $whm, WhmClient $client, ServiceDesk $desk)
    {
        $suspend = $request->boolean('suspended');
        try {
            $this->assertKnown($whm, $user);
            $service = Service::query()->where('provider', 'whm')->where('account', $user)->first();
            if ($service) {
                $desk->setSuspended($service, $suspend);
            } else {
                $client->call($suspend ? 'suspendacct' : 'unsuspendacct', array_filter(['user' => $user, 'reason' => $suspend ? __('Suspendu depuis la console') : null]));
            }
        } catch (WhmException $e) {
            return back()->withErrors(['whm' => $e->getMessage()]);
        }
        $whm->accounts(true);

        return back()->with('status', $suspend ? __('Compte cPanel suspendu.') : __('Compte cPanel réactivé.'));
    }

    public function package(Request $request, string $user, WhmAccounts $whm)
    {
        try {
            $data = $request->validate(['package' => ['required', 'string', 'in:'.implode(',', $whm->packages())]]);
            $this->assertKnown($whm, $user);
            $whm->changePackage($user, $data['package']);
        } catch (WhmException $e) {
            return back()->withErrors(['whm' => $e->getMessage()]);
        }

        return back()->with('status', __('Formule du compte :user changée pour :package.', ['user' => $user, 'package' => $data['package']]));
    }

    private function assertKnown(WhmAccounts $whm, string $user): void
    {
        if (! array_key_exists($user, $whm->accounts())) {
            throw new WhmException(__('Ce compte n’existe pas sur le serveur cPanel.'));
        }
    }

    /** « 850 Mo », « 12,4 Go ». */
    public static function megabytes(?float $mb): string
    {
        if ($mb === null) {
            return __('illimité');
        }

        return $mb >= 1024
            ? __(':n Go', ['n' => number_format($mb / 1024, 1, ',', ' ')])
            : __(':n Mo', ['n' => number_format($mb, 0, ',', ' ')]);
    }

    /** Pourcentage utilisé, ou null sans limite. */
    public static function percent(array $account): ?int
    {
        return $account['limit'] ? (int) round($account['used'] / $account['limit'] * 100) : null;
    }
}
