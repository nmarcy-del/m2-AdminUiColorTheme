<?php

namespace Del001\AdminUiColorSwap\Test\Unit\Block\Adminhtml;

use Del001\AdminUiColorSwap\Block\Adminhtml\Branding;
use Del001\AdminUiColorSwap\Helper\Data;
use Del001\AdminUiColorSwap\Model\AdminLogoSize;
use Del001\AdminUiColorSwap\Model\PersonalTheme;
use Magento\Framework\App\Config\ScopeConfigInterface;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionProperty;

class BrandingTest extends TestCase
{
    public function testLoginBrandingWorksWithBothThemeModesDisabled(): void
    {
        $block = $this->branding([
            Data::XML_PATH_LOGIN_BACKGROUND => '#123',
            Data::XML_PATH_LOGIN_TEXT => '#abcdef',
            Data::XML_PATH_LOGIN_ACCENT => 'invalid',
            Data::XML_PATH_LOGIN_TITLE => '  Espace équipe  ',
            Data::XML_PATH_ADMIN_BACKGROUND => '#777',
        ]);
        $block->setData('del001_is_login_layout', true);
        $block->setData('del001_show_login_title', true);

        self::assertSame('Espace équipe', $block->getLoginTitle());
        self::assertStringContainsString('--del001-login-background:#123;', $block->getBrandingStyles());
        self::assertStringContainsString('--del001-login-text:#abcdef;', $block->getBrandingStyles());
        self::assertStringNotContainsString('invalid', $block->getBrandingStyles());
        self::assertStringNotContainsString('#777', $block->getBrandingStyles());
    }

    public function testAdminBackgroundDoesNotIncludeLoginSettings(): void
    {
        $block = $this->branding([
            Data::XML_PATH_ADMIN_BACKGROUND => '#444',
            Data::XML_PATH_LOGIN_TITLE => 'Login',
            Data::XML_PATH_LOGIN_BACKGROUND => '#f00',
        ]);

        self::assertSame('', $block->getLoginTitle());
        self::assertStringContainsString('--del001-page-background:#444;', $block->getBrandingStyles());
        self::assertStringContainsString('.page-footer', $block->getBrandingStyles());
        self::assertStringNotContainsString('#f00', $block->getBrandingStyles());
    }

    public function testEmptyConfigurationDoesNotApplyBranding(): void
    {
        $block = $this->branding([]);
        $block->setData('del001_is_login_layout', true);
        $block->setData('del001_show_login_title', true);

        self::assertSame('', $block->getLoginTitle());
        self::assertSame('', $block->getBrandingStyles());
    }

    public function testUnifiedPresetAndOverridesUseSameRenderer(): void
    {
        $block = $this->branding([
            'ui_theme/theme/preset' => 'dark',
            'ui_theme/grids/header_background' => '#abc',
            'ui_theme/custom_theme/use_custom_theme' => '1',
            'ui_theme/custom_theme/main_color' => '#f00',
        ]);
        $css = $block->getBrandingStyles();
        self::assertStringContainsString('--del001-grid-header-background:#abc;', $css);
        self::assertStringContainsString('--del001-page-background:#151922;', $css);
        self::assertStringNotContainsString('#f00', $css);
        $block->setData('del001_is_login_layout', true);
        self::assertStringContainsString('--del001-login-background:#151922;', $block->getBrandingStyles());
    }

    public function testLoginTitleAlignmentIsScopedAndAllowlisted(): void
    {
        foreach (['left', 'center', 'right', 'center;display:none'] as $alignment) {
            $block = $this->branding(['ui_theme/login_branding/title_alignment' => $alignment]);
            self::assertSame('', $block->getBrandingStyles());
            $block->setData('del001_is_login_layout', true);
            if ($alignment === 'center;display:none') {
                self::assertSame('', $block->getBrandingStyles());
            } else {
                self::assertStringContainsString('text-align:' . $alignment . '!important', $block->getBrandingStyles());
            }
        }
    }

    public function testAdminLogoStylesUseIndependentValidatedCaps(): void
    {
        $width = 'ui_theme/admin_branding/logo_max_width';
        $height = 'ui_theme/admin_branding/logo_max_height';
        $default = $this->branding([]);
        self::assertStringContainsString(
            'max-width:min(100%,32px);max-height:min(100%,32px)',
            $default->getAdminLogoStyles()
        );

        $custom = $this->branding([$width => '88', $height => '1']);
        self::assertStringContainsString(
            'max-width:min(100%,88px);max-height:min(100%,1px)',
            $custom->getAdminLogoStyles()
        );
        $custom->setData('del001_is_login_layout', true);
        self::assertSame('', $custom->getAdminLogoStyles());

        $invalid = $this->branding([$width => '88.0', $height => '42']);
        self::assertSame($default->getAdminLogoStyles(), $invalid->getAdminLogoStyles());
        $mixed = $this->branding([$width => '10px', $height => '41']);
        self::assertStringContainsString(
            'max-width:min(100%,32px);max-height:min(100%,41px)',
            $mixed->getAdminLogoStyles()
        );
    }

    public function testAdminLogoDimensionsRejectNonCanonicalAndOutOfRangeValues(): void
    {
        foreach ([null, [], true, 32.0, '32.0', '', '032', ' 32', "32\n", '3e1', '0', '89'] as $value) {
            self::assertNull(AdminLogoSize::validate($value, 88));
        }
        self::assertSame(1, AdminLogoSize::validate('1', 88));
        self::assertSame(88, AdminLogoSize::validate('88', 88));
        self::assertSame(41, AdminLogoSize::validate(41, 41));
        self::assertNull(AdminLogoSize::validate('42', 41));
    }

    public function testFooterCreditRequiresAnEffectiveThemeInBothLayouts(): void
    {
        $cases = [
            [['ui_theme/theme/preset' => 'green'], true],
            [['ui_theme/theme/preset' => 'dark'], true],
            [['ui_theme/theme/preset' => 'native', Data::XML_PATH_ADMIN_BACKGROUND => '#123'], false],
            [['ui_theme/theme/preset' => 'native', 'ui_theme/custom_theme/use_custom_theme' => '1'], false],
            [['ui_theme/theme/preset' => 'invalid'], false],
            [['ui_theme/custom_theme/use_custom_theme' => '1'], true],
            [['ui_theme/preset_theme/use_preset_theme' => '1', 'ui_theme/preset_theme/theme_selection' => 'blue'], true],
            [['ui_theme/preset_theme/use_preset_theme' => '1', 'ui_theme/preset_theme/theme_selection' => 'unknown'], false],
            [[], false],
        ];
        foreach ($cases as [$values, $expected]) {
            $block = $this->branding($values);
            self::assertSame($expected, $block->hasActiveTheme());
            $block->setData('del001_is_login_layout', true);
            self::assertSame($expected, $block->hasActiveTheme());
        }
    }

    public function testPersonalPaletteReplacesTheGeneralThemeAndItsOverrides(): void
    {
        $general = ['ui_theme/theme/preset' => 'light', 'ui_theme/grids/header_background' => '#abc'];
        $css = $this->branding($general, 'dark')->getBrandingStyles();
        self::assertStringContainsString('--del001-page-background:#151922;', $css);
        self::assertStringNotContainsString('#abc', $css);
        self::assertSame('', $this->branding($general, 'native')->getBrandingStyles());
    }

    private function branding(array $values, ?string $personal = null): Branding
    {
        $config = $this->createStub(ScopeConfigInterface::class);
        $config->method('getValue')->willReturnCallback(static fn ($path) => $values[$path] ?? null);
        $block = (new ReflectionClass(Branding::class))->newInstanceWithoutConstructor();
        $property = new ReflectionProperty(Branding::class, '_scopeConfig');
        $property->setValue($block, $config);
        $personalTheme = $this->createStub(PersonalTheme::class);
        $personalTheme->method('get')->willReturn($personal);
        (new ReflectionProperty(Branding::class, 'personalTheme'))->setValue($block, $personalTheme);

        return $block;
    }
}
