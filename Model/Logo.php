<?php

declare(strict_types=1);

namespace Del001\AdminUiColorSwap\Model;

use Del001\AdminUiColorSwap\Model\Theme\Catalog;

final class Logo
{
    public const DIRECTORY = 'del001/admin_branding';
    public const MAX_SIZE = 4096; // KiB, including the re-encoded output.
    public const MAX_DIMENSION = 2048;
    public const DEFAULT_ADMIN = 'Del001_AdminUiColorSwap::images/default/admin-logo.png';
    public const DEFAULT_LOGIN = 'Del001_AdminUiColorSwap::images/default/login-logo.png';

    /** Default branding for full module palettes; native, Native Extended and legacy keep native logos. */
    public static function defaultAsset($preset, bool $login): ?string
    {
        if ($preset === 'native' || !is_string($preset) || !in_array($preset, Catalog::PRESETS, true)
            || in_array($preset, Catalog::NATIVE_EXTENDED_PRESETS, true)) {
            return null;
        }
        return $login ? self::DEFAULT_LOGIN : self::DEFAULT_ADMIN;
    }

    public static function isFilename($filename): bool
    {
        return is_string($filename)
            && preg_match('/\Alogo-[a-f0-9]{32}(?:_[0-9]+)?\.(?:png|jpg)\z/', $filename) === 1;
    }

    /** Decode an untrusted upload and encode only its pixels, without original metadata or trailing data.
     * @return array{extension: string, bytes: string}|null
     */
    public static function sanitizeUpload(string $filePath): ?array
    {
        if (!is_file($filePath) || !extension_loaded('gd') || !extension_loaded('fileinfo')) {
            return null;
        }
        $limit = self::MAX_SIZE * 1024;
        $bytes = @file_get_contents($filePath, false, null, 0, $limit + 1);
        if ($bytes === false || $bytes === '' || strlen($bytes) > $limit) {
            return null;
        }
        $header = @getimagesizefromstring($bytes);
        if ($header === false || min($header[0], $header[1]) < 1
            || max($header[0], $header[1]) > self::MAX_DIMENSION) {
            return null;
        }
        $extension = [IMAGETYPE_PNG => 'png', IMAGETYPE_JPEG => 'jpg'][$header[2]] ?? null;
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
        if ($extension === null || $mime !== ($extension === 'png' ? 'image/png' : 'image/jpeg')) {
            return null;
        }

        // Some decoders return a partial image after a warning. Reject those as well.
        $warning = false;
        set_error_handler(static function () use (&$warning): bool {
            $warning = true;
            return true;
        }, E_WARNING | E_NOTICE);
        try {
            $image = imagecreatefromstring($bytes);
            if ($warning || $image === false || imagesx($image) !== $header[0] || imagesy($image) !== $header[1]) {
                return null;
            }
            // Encode to a private bounded-dimension buffer; GD may close supplied stream resources.
            if (!ob_start()) {
                return null;
            }
            try {
                if ($extension === 'png') {
                    imagealphablending($image, false);
                    imagesavealpha($image, true);
                    $encoded = imagepng($image, null, 6);
                } else {
                    $encoded = imagejpeg($image, null, 90);
                }
                $clean = ob_get_contents();
            } finally {
                ob_end_clean();
            }
            if ($warning || !$encoded || $clean === false || $clean === '' || strlen($clean) > $limit) {
                return null;
            }
            return ['extension' => $extension, 'bytes' => $clean];
        } finally {
            restore_error_handler();
        }
    }

    public static function detectExtension(string $filePath): ?string
    {
        $image = @getimagesize($filePath);
        if ($image === false || min($image[0], $image[1]) < 1 || max($image[0], $image[1]) > self::MAX_DIMENSION) {
            return null;
        }

        return [IMAGETYPE_PNG => 'png', IMAGETYPE_JPEG => 'jpg'][$image[2]] ?? null;
    }
}
