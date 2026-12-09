<?php

namespace App\Builder;

use App\Models\ContentRevision;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Enregistre le contenu du builder d'un article ou d'un gabarit (modèles qui
 * utilisent HasBuilderContent), comme pour les pages :
 *   - publier : le contenu devient visible, le brouillon disparaît ;
 *   - document en ligne : la version publiée reste intacte, le brouillon est gardé à part ;
 *   - brouillon : le contenu est remplacé.
 * Chaque enregistrement crée une version ; seules les 30 dernières sont gardées.
 */
final class DocumentSaver
{
    public const MAX_REVISIONS = 30;

    public function __construct(private ContentSanitizer $sanitizer) {}

    public const AUTO_NOTE = 'Enregistrement automatique';

    public function save(Model $doc, mixed $input, bool $publish, User $user, bool $auto = false): array
    {
        $content = $this->sanitizer->sanitize($input);

        DB::transaction(function () use ($doc, $content, $publish, $user, $auto) {
            if ($publish) {
                $doc->content = $content;
                $doc->draft_content = null;
                $doc->status = 'published';
                if ($doc->isFillable('published_at')) {
                    $doc->published_at ??= now();
                }
            } elseif ($doc->status === 'published') {
                $doc->draft_content = $content;
            } else {
                // Document hors ligne : un ancien brouillon (gardé quand il était en ligne)
                // serait sinon rechargé à la place de ce contenu.
                $doc->content = $content;
                $doc->draft_content = null;
            }
            $doc->save();

            self::revision($doc->revisions(), $user->id, $content, $publish ? 'Publication' : ($auto ? self::AUTO_NOTE : 'Enregistrement'));
            $keep = $doc->revisions()->limit(self::MAX_REVISIONS)->pluck('id');
            ContentRevision::query()->whereMorphedTo('revisable', $doc)->whereNotIn('id', $keep)->delete();
        });

        return [
            'content' => $content,
            'status' => $doc->status,
            'has_draft' => $doc->hasUnpublishedChanges(),
            'saved_at' => $doc->updated_at->toIso8601String(),
            'revisions' => self::revisions($doc),
        ];
    }

    /**
     * Nouvelle version, sauf pour un enregistrement automatique qui suit une version automatique
     * récente de la même personne : celle-ci est mise à jour (l'historique ne se remplit pas de copies).
     */
    public static function revision($relation, int $userId, array $content, string $note): void
    {
        $last = (clone $relation)->first();
        if ($note === self::AUTO_NOTE && $last && $last->note === self::AUTO_NOTE && (int) $last->user_id === $userId && $last->created_at?->gt(now()->subMinutes(30))) {
            $last->forceFill(['content' => $content])->save();

            return;
        }
        $relation->create(['user_id' => $userId, 'content' => $content, 'note' => $note]);
    }

    public static function revisions(Model $doc)
    {
        return $doc->revisions()->with('user:id,name')->limit(self::MAX_REVISIONS)->get(['id', 'user_id', 'note', 'created_at'])
            ->map->only(['id', 'note', 'created_at', 'user']);
    }

    /** Version restaurée (convertie au format actuel), si elle appartient bien au document. */
    public function restore(Model $doc, ContentRevision $revision): array
    {
        abort_unless($revision->revisable_type === $doc->getMorphClass() && (int) $revision->revisable_id === (int) $doc->getKey(), 404);

        return ['content' => $this->sanitizer->sanitize($revision->content)];
    }
}
