<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMXPath;

/**
 * Nettoie une image SVG envoyée (médiathèque, import d'un site). Un SVG ouvert directement dans le
 * navigateur est une page : il peut exécuter du JavaScript avec les cookies du site. Plutôt que de
 * chercher des mots interdits (contournables par des entités, des retours à la ligne, <foreignObject>…),
 * le fichier est relu comme du XML et réécrit avec une liste d'éléments et d'attributs permis.
 *
 * Refusé (null) : XML illisible, DOCTYPE ou entités (bombe XML, lecture de fichiers), racine autre que <svg>.
 */
final class SvgSanitizer
{
    /** Éléments graphiques permis (les autres sont retirés avec leur contenu). */
    private const ELEMENTS = [
        'svg', 'g', 'defs', 'symbol', 'use', 'title', 'desc', 'metadata', 'switch',
        'path', 'rect', 'circle', 'ellipse', 'line', 'polyline', 'polygon',
        'text', 'tspan', 'textpath',
        'lineargradient', 'radialgradient', 'stop', 'pattern', 'clippath', 'mask', 'marker', 'image',
        'filter', 'feblend', 'fecolormatrix', 'fecomponenttransfer', 'fecomposite', 'feconvolvematrix',
        'fediffuselighting', 'fedisplacementmap', 'fedistantlight', 'fedropshadow', 'feflood', 'fefunca',
        'fefuncb', 'fefuncg', 'fefuncr', 'fegaussianblur', 'feimage', 'femerge', 'femergenode',
        'femorphology', 'feoffset', 'fepointlight', 'fespecularlighting', 'fespotlight', 'fetile', 'feturbulence',
        'style',
    ];

    /** Images intégrées permises dans href : seulement des images matricielles encodées. */
    private const DATA_IMAGE = '#^data:image/(png|jpe?g|gif|webp);base64,[a-z0-9+/=\s]+$#i';

    public static function clean(string $svg): ?string
    {
        if ($svg === '' || preg_match('/<!DOCTYPE|<!ENTITY/i', $svg)) {
            return null;
        }
        $dom = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        // LIBXML_NONET : aucun accès réseau ; sans LIBXML_NOENT : les entités ne sont jamais développées.
        $ok = $dom->loadXML($svg, LIBXML_NONET | LIBXML_COMPACT);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $root = $dom->documentElement;
        if (! $ok || ! $root || strtolower($root->localName) !== 'svg') {
            return null;
        }

        // Instructions de traitement (xml-stylesheet…) : retirées.
        foreach (iterator_to_array((new DOMXPath($dom))->query('//processing-instruction()')) as $node) {
            $node->parentNode?->removeChild($node);
        }
        self::cleanElement($root);

        return $dom->saveXML($root);
    }

    private static function cleanElement(DOMElement $element): void
    {
        foreach (iterator_to_array($element->childNodes) as $child) {
            if ($child instanceof DOMElement) {
                if (! in_array(strtolower($child->localName), self::ELEMENTS, true)) {
                    $element->removeChild($child);

                    continue;
                }
                self::cleanElement($child);
            }
        }
        // Feuille de style : pas d'import ni d'adresse externe, pas d'ancienne syntaxe exécutable.
        if (strtolower($element->localName) === 'style' && preg_match('/@import|expression\s*\(|javascript:|url\s*\(\s*[\'"]?\s*(?!#)/i', $element->textContent)) {
            $element->parentNode?->removeChild($element);

            return;
        }

        foreach (iterator_to_array($element->attributes) as $attribute) {
            $name = strtolower($attribute->localName);
            $value = preg_replace('/[\x00-\x20]+/', '', html_entity_decode($attribute->value, ENT_QUOTES | ENT_HTML5));
            $remove = str_starts_with($name, 'on')
                // Liens : seulement vers un élément du même fichier, ou une image encodée.
                || (in_array($name, ['href', 'src'], true) && ! str_starts_with($value, '#') && ! preg_match(self::DATA_IMAGE, $attribute->value))
                || preg_match('/javascript:|vbscript:|data:(?!image\/(png|jpe?g|gif|webp))/i', $value)
                || ($name === 'style' && preg_match('/expression\(|url\((?!#|[\'"]#)|@import/i', $value));
            if ($remove) {
                $element->removeAttributeNode($attribute);
            }
        }
    }
}
