<?php

declare(strict_types=1);

namespace Del001\AdminUiColorSwap\Model;

class AdminLogoSize
{
    public const DEFAULT_SIZE = 32;

    // Magento's 8.8rem menu rail and 4.1rem image slot at its 10px root font size.
    public const LIMITS = [
        'width' => ['path' => 'ui_theme/admin_branding/logo_max_width', 'max' => 88],
        'height' => ['path' => 'ui_theme/admin_branding/logo_max_height', 'max' => 41],
    ];

    public static function validate(mixed $value, int $max): ?int
    {
        if (is_string($value) && preg_match('/\A[1-9][0-9]?\z/', $value) === 1) {
            $value = (int) $value;
        }
        return is_int($value) && $value >= 1 && $value <= $max ? $value : null;
    }
}
