<?php

declare(strict_types=1);

namespace Del001\AdminUiColorSwap\Test\Unit\Model\Config\Source;

use Del001\AdminUiColorSwap\Model\Config\Source\Preset;
use Del001\AdminUiColorSwap\Model\Theme\Catalog;
use PHPUnit\Framework\TestCase;

final class PresetTest extends TestCase
{
    public function testAllAndOnlyCatalogPalettesAreSelectable(): void
    {
        $options = (new Preset())->toOptionArray();
        self::assertSame(array_merge([Catalog::LEGACY], Catalog::PRESETS), array_column($options, 'value'));
        foreach ($options as $option) {
            self::assertNotSame('', (string) $option['label']);
        }
    }
}
