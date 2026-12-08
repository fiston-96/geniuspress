<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Updates\Release;
use App\Updates\Updates;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

/** Système → Mises à jour : version installée, vérification, mise à jour en un clic (App\Updates\Updates). */
class UpdateController extends Controller
{
    public function __construct(private Updates $updates)
    {
        abort_unless(Updates::visible(), 404);
    }

    public function index()
    {
        return view('admin.updates.index', [
            'current' => Updates::current(),
            'release' => $this->updates->available(),
            'blocker' => $this->updates->blocker(),
            'checkable' => Release::publicKey() !== null && config('geniuspress.updates.enabled'),
            'checkedAt' => $this->updates->checkedAt(),
            'last' => Setting::read('update_last'),
        ]);
    }

    public function check()
    {
        try {
            $release = $this->updates->check();
        } catch (RuntimeException $e) {
            return back()->withErrors(['update' => $e->getMessage()]);
        }

        return back()->with('status', $release ? __('La version :version est disponible.', ['version' => $release->version]) : __('Votre version est à jour.'));
    }

    /** Ménage après une mise à jour : l'écran n'attend pas la réponse. */
    public function clean()
    {
        $this->updates->cleanup();

        return response()->noContent();
    }

    /** Une étape de la mise à jour ; l'écran les enchaîne. */
    public function step(Request $request, string $step)
    {
        try {
            $result = match ($step) {
                'download' => $this->updates->download(),
                'extract' => $this->updates->extract(),
                'backup' => $this->updates->backup(),
                'install' => ['token' => $this->updates->install()],
                'finish' => $this->updates->finish((string) $request->header('X-GP-Update')),
            };
            $data = ['ok' => true] + (is_array($result) ? $result : []);
        } catch (RuntimeException $e) {
            $data = ['ok' => false, 'message' => $e->getMessage()];
        } catch (Throwable $e) {
            report($e);
            $data = ['ok' => false, 'message' => __('La mise à jour s’est arrêtée. Rien n’a été perdu : réessayez dans un instant.')];
        }

        // Le code vient de changer sur le disque : la réponse part tout de suite, sans charger d'autres
        // classes (celles en mémoire et celles du disque ne sont plus de la même version).
        if (in_array($step, ['install', 'finish'], true) && ! app()->runningUnitTests()) {
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
            http_response_code($data['ok'] ? 200 : 422);
            header('Content-Type: application/json');
            header('Cache-Control: no-store');
            echo json_encode($data);
            exit;
        }

        return response()->json($data, $data['ok'] ? 200 : 422);
    }
}
