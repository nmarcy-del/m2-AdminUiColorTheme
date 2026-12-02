<?php

declare(strict_types=1);

namespace Del001\AdminUiColorSwap\Test\Unit\Model\Theme;

use Del001\AdminUiColorSwap\Test\Fixture\ThemeEngineCases;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 3) . '/Fixture/ThemeEngineCases.php';

final class ThemeEngineTest extends TestCase
{
    public function testThemeEngineContracts(): void
    {
        foreach (ThemeEngineCases::cases() as $name => $case) {
            $case(static function ($expected, $actual) use ($name): void {
                self::assertSame($expected, $actual, $name);
            });
        }
    }
}
