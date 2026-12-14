<?php

namespace Del001\AdminUiColorSwap\Test\Unit\Model;

use Del001\AdminUiColorSwap\Model\Logo;
use Del001\AdminUiColorSwap\Model\Theme\Catalog;
use PHPUnit\Framework\TestCase;

class LogoTest extends TestCase
{
    public function testBundledLogosAreFixedAssetsForExplicitPalettesOnly(): void
    {
        foreach (Catalog::PRESETS as $preset) {
            self::assertSame(in_array($preset, ['native', ...Catalog::NATIVE_EXTENDED_PRESETS], true) ? null : Logo::DEFAULT_ADMIN, Logo::defaultAsset($preset, false));
            self::assertSame(in_array($preset, ['native', ...Catalog::NATIVE_EXTENDED_PRESETS], true) ? null : Logo::DEFAULT_LOGIN, Logo::defaultAsset($preset, true));
        }
        foreach ([null, '', 'legacy', 'invalid', '../logo.png', []] as $preset) {
            self::assertNull(Logo::defaultAsset($preset, false));
            self::assertNull(Logo::defaultAsset($preset, true));
        }
        $root = dirname(__DIR__, 3);
        foreach (['admin-logo.png', 'login-logo.png'] as $filename) {
            $path = $root . '/view/adminhtml/web/images/default/' . $filename;
            self::assertSame('png', Logo::detectExtension($path));
            self::assertLessThanOrEqual(Logo::MAX_SIZE * 1024, filesize($path));
        }
    }

    public function testOnlyGeneratedLogoFilenamesAreAccepted(): void
    {
        $name = 'logo-' . str_repeat('a', 32);

        self::assertTrue(Logo::isFilename($name . '.png'));
        self::assertTrue(Logo::isFilename($name . '_1.jpg'));
        self::assertFalse(Logo::isFilename($name . '.svg'));
        self::assertFalse(Logo::isFilename('../' . $name . '.png'));
        self::assertFalse(Logo::isFilename(['filename' => $name . '.png']));
    }

    public function testDetectsRasterContentIndependentlyOfTheOriginalFilename(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'del001-logo-');

        try {
            file_put_contents($path, base64_decode(
                'iVBORw0KGgoAAAANSUhEUgAAAAMAAAACCAIAAAASFvFNAAAACXBIWXMAAA7EAAAOxAGVKw4bAAAAFUlEQVQImWM0dgllYGBgYGBgYoABAA5yANArZPphAAAAAElFTkSuQmCC'
            ));
            self::assertSame('png', Logo::detectExtension($path));

            file_put_contents($path, '<svg xmlns="http://www.w3.org/2000/svg"></svg>');
            self::assertNull(Logo::detectExtension($path));
        } finally {
            unlink($path);
        }
    }
}
