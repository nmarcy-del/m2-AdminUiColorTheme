<?php

declare(strict_types=1);

namespace Del001\AdminUiColorSwap\Model\Theme;

use Del001\AdminUiColorSwap\Model\Color;

/** Only known token names and validated hex colors are permitted in CSS. */
final class CssVariables
{
    public static function admin(array $tokens): string
    {
        return self::serialize($tokens, Catalog::ADMIN);
    }

    public static function login(array $tokens): string
    {
        return self::serialize($tokens, Catalog::LOGIN);
    }

    private static function serialize(array $tokens, array $catalog): string
    {
        $css = '';
        foreach ($catalog as $name => $path) {
            $color = Color::normalize($tokens[$name] ?? null);
            if ($color !== '') {
                $css .= '--del001-' . $name . ':' . $color . ';';
            }
        }
        return $css;
    }
}
