<?php

namespace App\Libraries;

/** Presentation aliases only; never apply to routes or stored rule identities. */
class DisplayTerms
{
    public static function label(string $value): string
    {
        return preg_replace('/\bmalnutrisi\b/i', 'Disease-Related Malnutrition', $value);
    }
}
