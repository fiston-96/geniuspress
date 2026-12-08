<?php

namespace App\Platform\Payments;

use App\Platform\PlatformException;

/** Réponse du prestataire perdue : le paiement a peut-être démarré. Il reste en attente et sera revérifié. */
class PaymentUncertain extends PlatformException {}
