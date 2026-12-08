<?php

namespace App\Platform\Payments;

use App\Platform\Models\CinetPayTest;
use App\Platform\Models\Operator;
use App\Platform\PlatformException;
use Illuminate\Support\Str;

/**
 * Banc d'essai du sandbox CinetPay (console → Paiements → Essais) : CinetPay demande des opérations
 * réussies avec la clé de test avant d'ouvrir la production. Vrais appels à son sandbox, aucun argent ;
 * refusé avec une clé de production. Les essais ne touchent ni aux commandes ni aux marchands.
 */
final class CinetPayTests
{
    /** Opérations réussies à obtenir avant de demander la production. */
    public const REQUIRED = 5;

    /** Série proposée : [sens, moyen]. CinetPay n'a pas de retrait vers une carte. */
    public const PLAN = [
        ['deposit', 'mobile_money'], ['deposit', 'mobile_money'], ['deposit', 'card'], ['withdrawal', 'mobile_money'], ['withdrawal', 'mobile_money'],
    ];

    /** Numéros de test publiés par CinetPay (Côte d'Ivoire) et leur comportement. */
    public static function numbers(): array
    {
        return [
            '+2250707070700' => __('Succès immédiat'),
            '+2250707070701' => __('En attente 3 secondes, puis succès'),
            '+2250707070703' => __('Échec immédiat'),
            '+2250707070704' => __('En attente 3 secondes, puis échec'),
            '+2250707070706' => __('Reste en attente'),
        ];
    }

    /** @return array<string, string> pays dont la clé enregistrée est une clé de test → devise */
    public static function countries(): array
    {
        return array_filter(CinetPayClient::COUNTRIES, fn ($currency, $country) => (bool) CinetPayClient::load($country)?->testing(), ARRAY_FILTER_USE_BOTH);
    }

    public static function client(string $country): CinetPayClient
    {
        $client = CinetPayClient::load($country);

        return $client?->testing() ? $client : throw new PlatformException(__('Les essais demandent une clé de test CinetPay (sk_test_…) pour ce pays.'));
    }

    /** Dépôt : ouvre un guichet de test, à payer sur la page de CinetPay. */
    public function deposit(string $country, string $means, int $amount, Operator $operator): CinetPayTest
    {
        $client = self::client($country);
        $test = $this->create($client, 'deposit', $means, $amount, $operator);
        try {
            $url = $client->checkout([
                'reference' => $test->reference,
                'amount' => $amount,
                'description' => __('Essai du sandbox'),
                'name' => $operator->name,
                'email' => $operator->email,
                'locale' => app()->getLocale(),
                'return_url' => route('console.payments.tests', ['retour' => $test->id]),
                'notify_url' => route('platform.api.webhook', 'cinetpay'),
            ]);
        } catch (PlatformException $e) {
            $this->settle($test, 'failed');
            throw $e;
        }
        $test->update(['checkout_url' => $url]);

        return $test;
    }

    /** Retrait : transfert de test vers un numéro Mobile Money. */
    public function withdraw(string $country, string $method, string $phone, int $amount, Operator $operator): CinetPayTest
    {
        $client = self::client($country);
        $test = $this->create($client, 'withdrawal', 'mobile_money', $amount, $operator, $method, $phone);
        try {
            $result = $client->transfer([
                'reference' => $test->reference, 'amount' => $amount, 'phone' => $phone, 'operator' => $method,
                'reason' => __('Essai du sandbox'), 'notify_url' => route('platform.api.webhook', 'cinetpay'),
            ]);
        } catch (PlatformException $e) {
            $this->settle($test, 'failed');
            throw $e;
        }
        $test->update(['transaction_id' => $result['transaction_id']]);

        return $this->settle($test, $result['status']);
    }

    /** Redemande l'état à CinetPay ; $notified : appelé par sa notification. */
    public function check(CinetPayTest $test, bool $notified = false): CinetPayTest
    {
        if ($notified && ! $test->notified_at) {
            $test->update(['notified_at' => now()]);
        }
        if ($test->status !== 'pending') {
            return $test;
        }
        $client = self::client($test->country);

        return $this->settle($test, $test->direction === 'deposit'
            ? $client->status($test->reference)
            : $client->transferStatus($test->reference, $test->transaction_id));
    }

    /**
     * Avancement d'un compte : total réussi, et série proposée cochée au fur et à mesure.
     *
     * @return array{total: int, steps: list<array{direction: string, means: string, done: bool}>}
     */
    public function progress(string $country): array
    {
        $left = CinetPayTest::query()->where('country', $country)->where('status', 'succeeded')->get(['direction', 'means'])
            ->countBy(fn ($t) => $t->direction.':'.$t->means)->all();
        $total = array_sum($left);
        $steps = [];
        foreach (self::PLAN as [$direction, $means]) {
            $key = $direction.':'.$means;
            $done = ($left[$key] ?? 0) > 0;
            if ($done) {
                $left[$key]--;
            }
            $steps[] = ['direction' => $direction, 'means' => $means, 'done' => $done];
        }

        return ['total' => $total, 'steps' => $steps];
    }

    private function create(CinetPayClient $client, string $direction, string $means, int $amount, Operator $operator, ?string $method = null, ?string $phone = null): CinetPayTest
    {
        return CinetPayTest::create([
            'country' => $client->country, 'direction' => $direction, 'means' => $means, 'operator' => $method, 'phone' => $phone, 'amount' => $amount,
            'currency' => $client->currency(), 'reference' => 'GPT-'.Str::upper(Str::random(16)), 'status' => 'pending', 'operator_id' => $operator->id,
        ]);
    }

    private function settle(CinetPayTest $test, string $status): CinetPayTest
    {
        if ($status !== 'pending') {
            $test->update(['status' => $status, 'finished_at' => now()]);
        }

        return $test;
    }
}
