<?php

namespace App\Commerce\Online;

use RuntimeException;

/** Erreur du panier ou de la commande ; le message (en français) est montré au visiteur. */
class CartException extends RuntimeException {}
