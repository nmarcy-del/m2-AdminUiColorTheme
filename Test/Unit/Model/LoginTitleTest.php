<?php

declare(strict_types=1);

namespace Del001\AdminUiColorSwap\Test\Unit\Model;

use Del001\AdminUiColorSwap\Model\LoginTitle;
use PHPUnit\Framework\TestCase;

class LoginTitleTest extends TestCase
{
    public function testAlignmentAcceptsOnlyKnownValues(): void
    {
        foreach (['left', 'center', 'right'] as $value) {
            self::assertSame($value, LoginTitle::alignment($value));
        }
        foreach (['', null, [], 'justify', 'left!important', 'center;display:none'] as $value) {
            self::assertSame('', LoginTitle::alignment($value));
        }
    }

    public function testAcceptsPlainTextAndLimitsLength(): void
    {
        self::assertSame('Espace équipe', LoginTitle::normalize('  Espace équipe  '));
        self::assertSame(str_repeat('é', 120), LoginTitle::normalize(str_repeat('é', 120)));
        self::assertSame('', LoginTitle::normalize(str_repeat('é', 121)));
        self::assertSame('', LoginTitle::normalize("First\nSecond"));
        self::assertSame('', LoginTitle::normalize(['title']));
        self::assertSame('', LoginTitle::normalize(null));
        self::assertSame('', LoginTitle::normalize('  '));
        // HTML is treated as plain text by the template and textContent assignment.
        self::assertSame('<b>Title</b>', LoginTitle::normalize('<b>Title</b>'));
    }
}
