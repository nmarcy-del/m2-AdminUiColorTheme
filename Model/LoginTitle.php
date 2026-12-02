<?php

declare(strict_types=1);

namespace Del001\AdminUiColorSwap\Model;

final class LoginTitle
{
    public const ALIGNMENT_PATH = 'ui_theme/login_branding/title_alignment';
    public const ALIGNMENTS = ['left', 'center', 'right'];

    public static function alignment($value): string
    {
        return is_string($value) && in_array($value, self::ALIGNMENTS, true) ? $value : '';
    }

    public static function normalize($value): string
    {
        if (!is_string($value)) {
            return '';
        }

        $value = trim($value);

        return preg_match('/\A[^\p{Cc}]{1,120}\z/u', $value) ? $value : '';
    }
}
