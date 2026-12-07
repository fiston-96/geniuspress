<?php

namespace App\Commerce\Models;

use App\Templates\DemoShop;

/**
 * Modèles lus par la boutique publique : dans la démonstration d'un modèle du catalogue, ils
 * lisent les produits d'exemple du modèle (base en mémoire), jamais ceux du site.
 */
trait UsesShopConnection
{
    public function getConnectionName(): ?string
    {
        return parent::getConnectionName() ?? DemoShop::connection();
    }
}
