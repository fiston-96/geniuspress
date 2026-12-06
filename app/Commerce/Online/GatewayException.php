<?php

namespace App\Commerce\Online;

use RuntimeException;

/** Erreur d'une passerelle de paiement ; le message (en français) peut être montré au client. */
class GatewayException extends RuntimeException {}
