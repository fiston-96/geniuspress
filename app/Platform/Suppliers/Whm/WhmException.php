<?php

namespace App\Platform\Suppliers\Whm;

use App\Platform\PlatformException;

/**
 * Erreur du serveur cPanel (WHM), message en français pour l'exploitant. Jamais montré tel quel
 * au client : l'espace client affiche un message neutre (Whm::forCustomer).
 */
class WhmException extends PlatformException {}
