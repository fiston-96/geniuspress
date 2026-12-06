<?php

namespace App\Templates;

use RuntimeException;

/**
 * En-tête et pied de page de la bibliothèque de thème (ThemeLibrary) installés avec un modèle
 * de site, adaptés à son pack : les listes de liens prennent les pages du modèle (menu et liens
 * du pied de page), la présentation reprend son texte de pied de page, les boutons son appel à
 * l'action, et la barre d'annonce son message. Aucun lien ne mène à une page absente du modèle.
 *
 * Dans catalog.php : dernier argument de $tpl, ['header-social', 'footer-giant'].
 */
final class ThemeParts
{
    /**
     * @param  array{header?: string, footer?: string}  $parts  identifiants de la bibliothèque
     * @param  array  $navigation  navigation du pack dans cette langue (adresses sans préfixe de langue)
     * @param  string  $prefix  préfixe des adresses de la langue (« /en »), pour les liens écrits dans un texte
     * @return list<array{name: string, type: string, content: array}>
     */
    public static function layouts(array $parts, string $lang, array $navigation, Theme $theme, string $prefix = ''): array
    {
        $layouts = [];
        foreach (['header', 'footer'] as $type) {
            if (empty($parts[$type])) {
                continue;
            }
            $item = $parts[$type] === 'header-burger' ? self::burger($lang) : ThemeLibrary::find($parts[$type], $lang);
            if (! $item || $item['type'] !== $type) {
                throw new RuntimeException("Modèle de thème introuvable ({$type}) : {$parts[$type]}");
            }
            $layouts[] = ['name' => $item['name'], 'type' => $type, 'content' => ['version' => 2, 'elements' => self::adapt($item['content']['elements'], $type, $navigation, $theme, $prefix)]];
        }

        return $layouts;
    }

    /**
     * En-tête « menu plein écran » propre aux modèles créatifs : logo à gauche, bouton « Menu » à
     * droite qui ouvre un grand panneau latéral (widget offcanvas) avec les pages en gros caractères.
     */
    private static function burger(string $lang): array
    {
        $p = new ThemeLibrary\Parts($lang);
        Kit::reset('tbrg');

        return ['name' => $lang === 'fr' ? 'En-tête avec menu plein écran' : 'Header with full-screen menu', 'type' => 'header', 'content' => ['elements' => [
            $p->bar([$p->row([
                $p->logo(),
                Kit::w('offcanvas', [
                    'label' => 'Menu', 'side' => 'right', 'width' => 640, 'show_languages' => true, 'show_cta' => true, 'align' => 'right',
                    'color' => 'global:texte', 'panel_bg' => 'global:secondary', 'link_color' => '#ffffff', 'link_color_hover' => 'global:accent', 'font_size' => 40,
                ]),
            ])], ['background_color' => '#ffffff', 'padding' => $p->pad(20), 'padding_mobile' => ['t' => 12, 'b' => 12]]),
        ]]];
    }

    private static function adapt(array $elements, string $type, array $navigation, Theme $theme, string $prefix): array
    {
        $menu = array_map(fn ($l) => ['label' => $l['label'], 'url' => $l['url']], $navigation['menu'] ?? []);
        $links = array_map(fn ($l) => ['label' => $l['label'], 'url' => $l['url']], $navigation['footer_links'] ?? $navigation['menu'] ?? []);
        $cta = [$navigation['cta_label'] ?? null, $navigation['cta_url'] ?? '/contact'];
        $lists = 0;

        $walk = function (array $nodes) use (&$walk, &$lists, $type, $menu, $links, $cta, $navigation, $theme, $prefix): array {
            foreach ($nodes as &$node) {
                $s = &$node['settings'];
                switch ($node['type']) {
                    case 'container':
                        $node['children'] = $walk($node['children'] ?? []);
                        break;
                    case 'links':
                        $legal = in_array('/mentions-legales', array_column($s['items'] ?? [], 'url'), true);
                        // Première liste : les pages du menu ; les suivantes et la ligne « mentions légales » : les liens du pied de page.
                        $s['items'] = $legal ? array_slice($links, -2) : ($lists++ === 0 ? $menu : $links);
                        break;
                    case 'text':
                        $html = (string) ($s['html'] ?? '');
                        if (str_contains($html, '{{site.tagline}}') && ! empty($navigation['footer_text'])) {
                            $s['html'] = '<p>'.e($navigation['footer_text']).'</p>';
                        } elseif (str_contains($html, 'href="/blog"')) {
                            // Barre d'annonce : message du pack, sinon son appel à l'action.
                            [$strong, $text, $label, $url] = ($navigation['announcement'] ?? []) + [null, null, $cta[0], $cta[1]];
                            $s['html'] = '<p>'.($strong ? '<strong>'.e($strong).'</strong> — ' : '').e((string) $text)
                                .' <a href="'.e($url === '/' ? ($prefix ?: '/') : $prefix.$url).'">'.e((string) $label).' →</a></p>';
                        }
                        break;
                    case 'nav-menu':
                        // Le bouton du menu garde un texte blanc : sur l'accent (couleur claire des modèles), il serait illisible.
                        if (($s['cta_color'] ?? null) === 'global:accent') {
                            $s['cta_color'] = 'global:primary';
                        }
                        break;
                    case 'button':
                        // Boutons de l'en-tête : l'appel à l'action du modèle ; du pied : « Nous contacter » reste, le reste suit l'appel.
                        if ($cta[0] && ($type === 'header' || ($s['url'] ?? '') !== '/contact') && str_starts_with((string) ($s['url'] ?? ''), '/')) {
                            $s['text'] = $cta[0];
                            $s['url'] = $cta[1];
                        }
                        $s['border_radius'] = $theme->buttonRadius();
                        break;
                }
                unset($s);
            }
            unset($node);

            return $nodes;
        };

        return $walk($elements);
    }
}
