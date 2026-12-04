<?php

namespace App\Platform\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Platform\Deploy\Deployer;
use App\Platform\Deploy\Package;
use App\Platform\Models\Deployment;
use Illuminate\Http\Request;

/**
 * Fichiers téléchargés par l'installateur déposé chez le client : le paquet de GeniusPress et
 * l'export de son site. Lien à usage limité (jeton dont seule l'empreinte est gardée, quelques heures).
 */
class DeploymentFileController extends Controller
{
    public function __invoke(Request $request, Deployment $deployment, string $file)
    {
        $token = (string) $request->query('t', '');
        abort_unless($deployment->isRunning() && $deployment->download_hash && $token !== ''
            && hash_equals($deployment->download_hash, hash('sha256', $token)) && $deployment->download_expires_at?->isFuture(), 404);

        $path = $file === 'paquet' ? Package::path() : Deployer::exportPath($deployment);
        abort_unless($path && is_file($path), 404);

        return response()->download($path, $file === 'paquet' ? 'geniuspress.zip' : 'site.zip', ['Content-Type' => 'application/zip', 'Cache-Control' => 'no-store']);
    }
}
