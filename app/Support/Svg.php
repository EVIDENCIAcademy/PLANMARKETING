<?php

namespace App\Support;

/** Contrôle d'un logo SVG : refuse tout contenu actif (scripts, gestionnaires d'événements, liens externes). */
class Svg
{
    public static function nettoyer(string $svg): ?string
    {
        if (preg_match('/<script|<foreignObject|<iframe|<embed|<object|\bon[a-z]+\s*=|javascript:|<!ENTITY|xlink:href\s*=\s*["\']\s*(?!#|data:image\/(png|jpe?g);)|\bhref\s*=\s*["\']\s*(?!#|data:image\/(png|jpe?g);)|@import|url\(\s*["\']?\s*(?!#)/i', $svg)) {
            return null;
        }
        return $svg;
    }
}
