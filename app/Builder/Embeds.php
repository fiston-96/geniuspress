<?php

namespace App\Builder;

/**
 * Intégrations autorisées (widget « embed ») : l'adresse collée par l'utilisateur est reconnue
 * puis réécrite en adresse d'intégration officielle du service. Aucune autre adresse n'est
 * affichée dans un cadre : pas de code HTML libre, pas de site arbitraire.
 * Miroir exact de resources/js/builder/embeds.js.
 */
class Embeds
{
    /** Services reconnus, dans l'ordre affiché aux utilisateurs. */
    public const PROVIDERS = [
        'Google Agenda', 'Google Forms', 'Google Docs, Sheets, Slides', 'Google Drive', 'Calameo', 'Canva',
        'Spotify', 'SoundCloud', 'Mixcloud', 'TikTok', 'Instagram', 'Facebook', 'Dailymotion', 'Typeform', 'PDF',
    ];

    /**
     * @return array{provider: string, src: string, height: int, ratio: ?string, max: ?int}|null
     *   height : hauteur conseillée (px), ratio : proportions fixes (« 16:9 »), max : largeur maximale (px)
     */
    public static function resolve(?string $url): ?array
    {
        $url = trim((string) $url);
        if ($url === '' || strlen($url) > 2000) {
            return null;
        }
        $make = fn (string $provider, string $src, int $height, ?string $ratio = null, ?int $max = null) => compact('provider', 'src', 'height', 'ratio', 'max');

        if (preg_match('#^https://calendar\.google\.com/calendar/(?:u/\d+/)?embed\?[^\s"<>]+$#', $url)) {
            return $make('google-calendar', $url, 600);
        }
        if (preg_match('#^https://docs\.google\.com/forms/d/e/([A-Za-z0-9_-]+)/#', $url, $m)) {
            return $make('google-forms', 'https://docs.google.com/forms/d/e/'.$m[1].'/viewform?embedded=true', 900);
        }
        if (preg_match('#^https://docs\.google\.com/(document|spreadsheets|presentation)/d/(e/)?([A-Za-z0-9_-]+)#', $url, $m)) {
            $base = 'https://docs.google.com/'.$m[1].'/d/'.$m[2].$m[3];
            if ($m[2] === '') {
                return $make('google-docs', $base.'/preview', $m[1] === 'presentation' ? 480 : 800, $m[1] === 'presentation' ? '16:9' : null);
            }

            return match ($m[1]) {
                'document' => $make('google-docs', $base.'/pub?embedded=true', 800),
                'spreadsheets' => $make('google-docs', $base.'/pubhtml?widget=true&headers=false', 600),
                default => $make('google-docs', $base.'/embed?start=false&loop=false', 480, '16:9'),
            };
        }
        if (preg_match('#^https://drive\.google\.com/file/d/([A-Za-z0-9_-]+)#', $url, $m)) {
            return $make('google-drive', 'https://drive.google.com/file/d/'.$m[1].'/preview', 640);
        }
        if (preg_match('#^https://(?:www\.|[a-z]{2}\.)?calameo\.com/(?:read|books)/([A-Za-z0-9]+)#', $url, $m)) {
            return $make('calameo', 'https://v.calameo.com/?bkcode='.$m[1].'&mode=viewer', 600);
        }
        if (preg_match('#^https://(?:www\.)?canva\.com/design/([A-Za-z0-9_-]+)/([A-Za-z0-9_-]+)/view#', $url, $m)) {
            return $make('canva', 'https://www.canva.com/design/'.$m[1].'/'.$m[2].'/view?embed', 480, '16:9');
        }
        if (preg_match('#^https://open\.spotify\.com/(?:intl-[a-z-]+/)?(track|album|playlist|episode|show|artist)/([A-Za-z0-9]+)#', $url, $m)) {
            return $make('spotify', 'https://open.spotify.com/embed/'.$m[1].'/'.$m[2], in_array($m[1], ['track', 'episode'], true) ? 152 : 352);
        }
        if (preg_match('#^https://(?:www\.|m\.)?soundcloud\.com/([A-Za-z0-9_-]+(?:/[A-Za-z0-9_-]+){0,2})/?(?:\?.*)?$#', $url, $m)) {
            $sets = str_contains($m[1], '/sets/');

            return $make('soundcloud', 'https://w.soundcloud.com/player/?url='.rawurlencode('https://soundcloud.com/'.$m[1]).'&visual=false&show_comments=false', $sets ? 450 : 166);
        }
        if (preg_match('#^https://(?:www\.)?mixcloud\.com/([A-Za-z0-9_-]+/[A-Za-z0-9_-]+)/?#', $url, $m)) {
            return $make('mixcloud', 'https://player-widget.mixcloud.com/widget/iframe/?hide_cover=1&feed='.rawurlencode('/'.$m[1].'/'), 120);
        }
        if (preg_match('#^https://(?:www\.)?tiktok\.com/@[A-Za-z0-9._-]+/video/(\d{5,25})#', $url, $m)) {
            return $make('tiktok', 'https://www.tiktok.com/embed/v2/'.$m[1], 740, null, 340);
        }
        if (preg_match('#^https://(?:www\.)?instagram\.com/(p|reel|tv)/([A-Za-z0-9_-]+)#', $url, $m)) {
            return $make('instagram', 'https://www.instagram.com/'.$m[1].'/'.$m[2].'/embed', 720, null, 540);
        }
        if (preg_match('#^https://(?:www\.|m\.|web\.)?facebook\.com/[^\s"<>]+$#', $url)) {
            $href = rawurlencode(preg_replace('#^https://(?:m\.|web\.)?facebook\.com/#', 'https://www.facebook.com/', $url));
            if (preg_match('#/videos/|/watch|/reel/#', $url)) {
                return $make('facebook', 'https://www.facebook.com/plugins/video.php?href='.$href.'&show_text=false', 400, '16:9');
            }
            if (preg_match('#/posts/|/permalink|/photo|story_fbid=#', $url)) {
                return $make('facebook', 'https://www.facebook.com/plugins/post.php?href='.$href.'&show_text=true', 620, null, 500);
            }

            return $make('facebook', 'https://www.facebook.com/plugins/page.php?href='.$href.'&tabs=timeline&width=500&height=620', 620, null, 500);
        }
        if (preg_match('#^https://(?:www\.)?(?:dailymotion\.com/video|dai\.ly)/([A-Za-z0-9]+)#', $url, $m)) {
            return $make('dailymotion', 'https://www.dailymotion.com/embed/video/'.$m[1], 400, '16:9');
        }
        if (preg_match('#^https://[A-Za-z0-9-]+\.typeform\.com/to/([A-Za-z0-9]+)#', $url, $m)) {
            return $make('typeform', 'https://form.typeform.com/to/'.$m[1], 600);
        }
        // Document PDF : un fichier de la médiathèque (/storage/…) ou une adresse https qui finit par .pdf.
        if (preg_match('~^(?:https?://[^\s"<>?#]+|/storage/[A-Za-z0-9/._-]+)\.pdf(?:[?#][^\s"<>]*)?$~i', $url)) {
            return $make('pdf', $url, 800);
        }

        return null;
    }
}
