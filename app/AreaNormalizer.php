<?php

namespace App;

use Illuminate\Support\Str;

class AreaNormalizer
{
    public static function normalize(?string $area): ?string
    {
        if ($area === null) {
            return null;
        }

        $normalized = Str::of($area)->trim()->squish()->lower()->toString();

        return $normalized === '' ? null : $normalized;
    }
}
