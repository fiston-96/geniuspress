<?php

namespace App\Builder;

use App\Models\Layout;
use App\Models\Page;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Plusieurs personnes sur le même document du builder :
 *   - présence : chaque builder ouvert le signale toutes les 30 s ; les autres voient qui modifie aussi ;
 *   - conflit : un enregistrement part de la version connue du builder (« base ») ; si quelqu'un a
 *     enregistré entre-temps, rien n'est écrasé sans le demander (réponse 409).
 */
final class EditGuard
{
    public const TYPES = ['page' => Page::class, 'post' => Post::class, 'layout' => Layout::class];

    /** Une présence non renouvelée depuis ce délai (secondes) est oubliée. */
    private const TTL = 75;

    /** Date du dernier enregistrement, au format envoyé au builder. */
    public static function stamp(Model $doc): ?string
    {
        return $doc->updated_at?->toIso8601String();
    }

    /** Réponse 409 si le document a été enregistré depuis la version du builder (sauf « force »). */
    public static function conflict(Model $doc, Request $request): ?JsonResponse
    {
        $base = $request->input('base');
        if (! is_string($base) || $base === '' || $request->boolean('force') || $base === self::stamp($doc)) {
            return null;
        }
        $revision = $doc->revisions()->with('user:id,name')->first();
        $by = $revision?->user?->name;
        $mine = $revision && (int) $revision->user_id === (int) $request->user()->id;

        return response()->json([
            'conflict' => true,
            'message' => $mine
                ? __('Vous avez enregistré ce document ailleurs (autre onglet ?) à :time. Enregistrer ici remplacera cette version.', ['time' => $doc->updated_at->format('H:i')])
                : __(':name a enregistré ce document à :time, après l’ouverture de votre builder. Enregistrer ici remplacera sa version.', ['name' => $by ?? __('Quelqu’un'), 'time' => $doc->updated_at->format('H:i')]),
        ], 409);
    }

    /** Signale que l'utilisateur modifie ce document ; renvoie les noms des autres personnes dessus. */
    public static function ping(string $type, int $id, User $user): array
    {
        $key = 'gp-editing:'.$type.':'.$id;
        $now = time();
        $list = array_filter((array) Cache::get($key, []), fn ($e) => ($e['at'] ?? 0) > $now - self::TTL);
        $list[$user->id] = ['name' => $user->name, 'at' => $now];
        Cache::put($key, $list, self::TTL * 2);

        return array_values(array_map(fn ($e) => $e['name'], array_diff_key($list, [$user->id => true])));
    }

    /** Le builder se ferme : la présence disparaît tout de suite. */
    public static function leave(string $type, int $id, User $user): void
    {
        $key = 'gp-editing:'.$type.':'.$id;
        $list = (array) Cache::get($key, []);
        unset($list[$user->id]);
        Cache::put($key, $list, self::TTL * 2);
    }
}
