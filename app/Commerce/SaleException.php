<?php

namespace App\Commerce;

use RuntimeException;

/** Opération de vente ou de règlement refusée (message en français, montré à l'utilisateur). */
class SaleException extends RuntimeException {}
