<?php

namespace App\Platform\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Essai d'encaissement ou de retrait dans le sandbox de CinetPay (App\Platform\Payments\CinetPayTests). */
#[Fillable(['country', 'direction', 'means', 'operator', 'phone', 'amount', 'currency', 'reference', 'transaction_id', 'status', 'checkout_url', 'notified_at', 'finished_at', 'operator_id'])]
class CinetPayTest extends Model
{
    protected $table = 'platform_cinetpay_tests';

    protected function casts(): array
    {
        return ['amount' => 'integer', 'notified_at' => 'datetime', 'finished_at' => 'datetime'];
    }
}
