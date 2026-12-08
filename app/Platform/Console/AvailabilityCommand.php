<?php

namespace App\Platform\Console;

use App\Platform\Availability;
use App\Platform\Models\Plan;
use Illuminate\Console\Command;

/** Relève ce que les fournisseurs peuvent livrer (chaque heure) ; les offres non livrables sont masquées. */
class AvailabilityCommand extends Command
{
    protected $signature = 'geniuspress:availability';

    protected $description = 'Vérifie que les offres en vente peuvent être livrées';

    public function handle(Availability $availability): int
    {
        $errors = $availability->refresh();
        foreach ($errors as $error) {
            $this->error(__('Vérification impossible : :error', ['error' => $error]));
        }
        foreach (Plan::query()->active()->orderBy('id')->get() as $plan) {
            $reason = $availability->reason($plan);
            $this->line(($reason === null ? '✓ ' : '✗ ').$plan->slug.($reason === null ? '' : ' : '.$reason));
        }

        return $errors ? self::FAILURE : self::SUCCESS;
    }
}
