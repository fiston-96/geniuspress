<?php

namespace App\Builder\Widgets;

use App\Builder\RenderContext;
use App\Models\Comment;
use Illuminate\Support\Facades\Crypt;

/**
 * Commentaires d'un article : liste des commentaires approuvés et formulaire d'envoi
 * (CommentController@store). Chaque commentaire attend la relecture d'un administrateur ;
 * l'adresse e-mail n'est jamais affichée.
 */
class PostCommentsWidget extends ThemeWidget
{
    public function type(): string { return 'post-comments'; }

    public function label(): string { return __('Commentaires'); }

    public function rules(): array
    {
        return [
            'title' => 'string:120',
            'show_form' => 'bool',
            'button_text' => 'string:60',
            'accent' => 'color',
            'card_bg' => 'color',
            'radius' => 'int:0:40',
        ];
    }

    public function translatable(): array { return ['title', 'button_text']; }

    public function render(array $s, string $id, RenderContext $ctx): string
    {
        $post = $this->post($ctx);
        if (! $post?->exists) {
            return '';
        }
        $locale = $this->locale($ctx);
        $ctx->rule($id, ['--gp-comments-accent' => $s['accent'] ?? null], false, ' .gp-comments');
        $ctx->rule($id, ['background' => $s['card_bg'] ?? null, 'border-radius' => isset($s['radius']) ? $s['radius'].'px' : null], false, ' .gp-comments__item');
        $ctx->rule($id, ['background' => $s['accent'] ?? null, 'border-color' => $s['accent'] ?? null], false, ' .gp-comments .gp-btn');

        $comments = $post->comments()->where('status', Comment::APPROVED)->oldest()->limit(200)->get(['id', 'name', 'body', 'created_at']);
        $count = $comments->count();
        $title = trim((string) ($s['title'] ?? '')) ?: trans_choice(':count commentaire|:count commentaires', $count, [], $locale);
        $title = str_replace(':count', (string) $count, $title);

        $html = '<section class="gp-comments" id="gp-comments-'.e($id).'"><h2 class="gp-comments__title">'.e($title).'</h2>';
        if ($count) {
            $html .= '<ol class="gp-comments__list">';
            foreach ($comments as $c) {
                $html .= '<li class="gp-comments__item" id="commentaire-'.$c->id.'">'
                    .'<span class="gp-comments__avatar" aria-hidden="true">'.e(PostAuthorWidget::initials($c->name)).'</span>'
                    .'<div class="gp-comments__body"><p class="gp-comments__meta"><strong>'.e($c->name).'</strong> '
                    .'<time datetime="'.$c->created_at->toIso8601String().'">'.e($c->created_at->locale($locale)->translatedFormat('j F Y')).'</time></p>'
                    .'<div class="gp-comments__text">'.nl2br(e($c->body), false).'</div></div></li>';
            }
            $html .= '</ol>';
        } else {
            $html .= '<p class="gp-comments__empty">'.e(__('Soyez le premier à réagir.', [], $locale)).'</p>';
        }

        if (! ($s['show_form'] ?? true)) {
            return $html.'</section>';
        }
        if ((int) session('gp_comment_sent') === $post->id) {
            return $html.'<p class="gp-form__success" role="status">'.e(__('Merci ! Votre commentaire sera publié après relecture.', [], $locale)).'</p></section>';
        }

        $errors = session('errors')?->getBag('gp_comment');
        $field = function (string $name, string $label, string $type, string $autocomplete, ?string $hint = null) use ($errors, $id) {
            $error = $errors?->first($name);
            $fid = 'gp-'.$id.'-'.$name;
            $described = trim(($hint ? $fid.'-hint ' : '').($error ? $fid.'-err' : ''));
            $attrs = ' id="'.$fid.'" name="'.$name.'" required autocomplete="'.$autocomplete.'"'.($error ? ' aria-invalid="true"' : '').($described ? ' aria-describedby="'.$described.'"' : '');
            $value = e((string) old($name, ''));
            $input = $type === 'textarea' ? "<textarea{$attrs} rows=\"5\" maxlength=\"3000\">{$value}</textarea>" : "<input type=\"{$type}\"{$attrs} value=\"{$value}\" maxlength=\"190\">";

            return '<p class="gp-form__field"><label for="'.$fid.'">'.e($label).' <span aria-hidden="true">*</span></label>'.$input
                .($hint ? '<span class="gp-form__hint" id="'.$fid.'-hint">'.e($hint).'</span>' : '')
                .($error ? '<span class="gp-form__error" id="'.$fid.'-err">'.e($error).'</span>' : '').'</p>';
        };

        return $html.'<form class="gp-form gp-comments__form" method="post" action="'.e(route('comments.store')).'" novalidate>'
            .'<h3 class="gp-comments__form-title">'.e(__('Laisser un commentaire', [], $locale)).'</h3>'
            .'<input type="hidden" name="_token" value="'.e(csrf_token()).'">'
            .'<input type="hidden" name="post" value="'.$post->id.'"><input type="hidden" name="widget" value="'.e($id).'">'
            .'<input type="hidden" name="_ts" value="'.e(Crypt::encryptString((string) time())).'">'
            .'<p class="gp-form__hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></p>'
            .'<div class="gp-form__row">'.$field('name', __('Nom', [], $locale), 'text', 'name')
            .$field('email', __('E-mail', [], $locale), 'email', 'email', __('Jamais publiée.', [], $locale)).'</div>'
            .$field('body', __('Commentaire', [], $locale), 'textarea', 'off')
            .'<button type="submit" class="gp-btn gp-btn-md">'.e(trim((string) ($s['button_text'] ?? '')) ?: __('Publier le commentaire', [], $locale)).'</button></form></section>';
    }
}
