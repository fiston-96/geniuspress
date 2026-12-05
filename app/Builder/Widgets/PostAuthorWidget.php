<?php

namespace App\Builder\Widgets;

use App\Builder\RenderContext;
use App\Models\User;

/**
 * Encadré « auteur » d'un article : initiales, nom et présentation (users.bio, réglée dans
 * « Mon compte »). Rien d'autre du compte n'est publié (ni l'adresse e-mail, ni le rôle).
 */
class PostAuthorWidget extends ThemeWidget
{
    public function type(): string { return 'post-author'; }

    public function label(): string { return __('Auteur de l’article'); }

    public function rules(): array
    {
        return [
            'label' => 'string:60',
            'show_bio' => 'bool',
            'layout' => 'enum:row,center',
            'avatar_bg' => 'color',
            'bg_color' => 'color',
            'name_color' => 'color',
            'radius' => 'int:0:40',
        ];
    }

    public function translatable(): array { return ['label']; }

    /** Deux initiales du nom (« Marie Kabila » → « MK »). */
    public static function initials(string $name): string
    {
        $words = array_values(array_filter(preg_split('/[\s\-]+/u', trim($name)) ?: []));
        $letters = array_map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)), array_slice($words, 0, 2));

        return implode('', $letters) ?: '?';
    }

    public function render(array $s, string $id, RenderContext $ctx): string
    {
        $author = $this->post($ctx)?->author;
        if (! $author instanceof User) {
            return '';
        }
        $locale = $this->locale($ctx);
        $ctx->rule($id, ['background' => $s['bg_color'] ?? null, 'border-radius' => isset($s['radius']) ? $s['radius'].'px' : null], false, ' .gp-author');
        $ctx->rule($id, ['background' => $s['avatar_bg'] ?? null], false, ' .gp-author__avatar');
        $ctx->rule($id, ['color' => $s['name_color'] ?? null], false, ' .gp-author__name');

        $label = trim((string) ($s['label'] ?? '')) ?: __('Écrit par', [], $locale);
        $bio = ($s['show_bio'] ?? true) ? trim((string) $author->bio) : '';

        return '<aside class="gp-author gp-author--'.(($s['layout'] ?? 'row') === 'center' ? 'center' : 'row').'" aria-label="'.e(__('À propos de l’auteur', [], $locale)).'">'
            .'<span class="gp-author__avatar" aria-hidden="true">'.e(self::initials($author->name)).'</span>'
            .'<div class="gp-author__body"><p class="gp-author__label">'.e($label).'</p>'
            .'<p class="gp-author__name">'.e($author->name).'</p>'
            .($bio !== '' ? '<p class="gp-author__bio">'.nl2br(e($bio), false).'</p>' : '')
            .'</div></aside>';
    }
}
