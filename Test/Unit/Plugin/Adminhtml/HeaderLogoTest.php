<?php

namespace Del001\AdminUiColorSwap\Test\Unit\Plugin\Adminhtml;

use Del001\AdminUiColorSwap\Helper\Data;
use Del001\AdminUiColorSwap\Model\Logo;
use Del001\AdminUiColorSwap\Model\Theme\Catalog;
use Del001\AdminUiColorSwap\Plugin\Adminhtml\HeaderLogo;
use Magento\Backend\Block\Page\Header;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Escaper;
use Magento\Framework\Filesystem;
use Magento\Framework\Filesystem\Directory\ReadInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

class HeaderLogoTest extends TestCase
{
    public function testBundledDefaultsAreScopedAndNativeChoiceRemainsNative(): void
    {
        $preset = 'green';
        $config = $this->createStub(ScopeConfigInterface::class);
        $config->method('getValue')->willReturnCallback(static function ($path) use (&$preset) {
            return $path === Catalog::PRESET_PATH ? $preset : null;
        });
        $plugin = new HeaderLogo(
            $config,
            $this->createStub(Filesystem::class),
            $this->createStub(StoreManagerInterface::class),
            $this->createStub(Escaper::class)
        );
        $header = $this->getMockBuilder(Header::class)->disableOriginalConstructor()
            ->onlyMethods(['getViewFileUrl'])->getMock();
        $header->expects($this->exactly(2))->method('getViewFileUrl')->willReturnCallback(static fn ($asset) => 'static/' . $asset);
        $header->setNameInLayout('logo');
        $header->setData('show_part', 'logo');
        $native = 'static/images/magento-logo.svg';
        $path = 'images/magento-logo.svg';
        self::assertSame('static/' . Logo::DEFAULT_ADMIN, $plugin->afterGetViewFileUrl($header, $native, $path));
        $header->setData('del001_login_logo', true);
        self::assertSame('static/' . Logo::DEFAULT_LOGIN, $plugin->afterGetViewFileUrl($header, $native, $path));
        self::assertSame('other', $plugin->afterGetViewFileUrl($header, 'other', Logo::DEFAULT_LOGIN));
        foreach (['native', 'legacy', 'invalid'] as $preset) {
            self::assertSame($native, $plugin->afterGetViewFileUrl($header, $native, $path));
        }
    }

    public function testChoosesLogoForTheLayoutAndFallsBackWhenMissing(): void
    {
        $admin = 'logo-' . str_repeat('a', 32) . '.png';
        $login = 'logo-' . str_repeat('b', 32) . '.jpg';
        $native = 'https://admin.example/static/images/magento-logo.svg';
        $path = 'images/magento-logo.svg';

        $config = $this->createStub(ScopeConfigInterface::class);
        $config->method('getValue')->willReturnMap([
            [Data::XML_PATH_ADMIN_LOGO, ScopeConfigInterface::SCOPE_TYPE_DEFAULT, null, $admin],
            [Data::XML_PATH_LOGIN_LOGO, ScopeConfigInterface::SCOPE_TYPE_DEFAULT, null, $login],
        ]);
        $directory = $this->createStub(ReadInterface::class);
        $directory->method('isFile')->willReturnCallback(
            static fn (string $filename): bool => $filename === Logo::DIRECTORY . '/' . $admin
                || $filename === Logo::DIRECTORY . '/' . $login
        );
        $filesystem = $this->createStub(Filesystem::class);
        $filesystem->method('getDirectoryRead')->willReturn($directory);
        $stores = $this->createStub(StoreManagerInterface::class);
        $store = $this->createStub(Store::class);
        $store->method('getBaseUrl')->willReturn('https://admin.example/media/');
        $stores->method('getStore')->willReturn($store);
        $escaper = $this->createStub(Escaper::class);
        $escaper->method('escapeUrl')->willReturnArgument(0);
        $plugin = new HeaderLogo($config, $filesystem, $stores, $escaper);
        $header = (new ReflectionClass(Header::class))->newInstanceWithoutConstructor();
        $header->setNameInLayout('logo');
        $header->setData('show_part', 'logo');

        self::assertSame('https://admin.example/media/' . Logo::DIRECTORY . '/' . $admin,
            $plugin->afterGetViewFileUrl($header, $native, $path));

        $header->setData('del001_login_logo', true);
        self::assertSame('https://admin.example/media/' . Logo::DIRECTORY . '/' . $login,
            $plugin->afterGetViewFileUrl($header, $native, $path));
        self::assertSame($native, $plugin->afterGetViewFileUrl($header, $native, 'images/unrelated.svg'));

        $missing = $this->createStub(ReadInterface::class);
        $missing->method('isFile')->willReturn(false);
        $missingFilesystem = $this->createStub(Filesystem::class);
        $missingFilesystem->method('getDirectoryRead')->willReturn($missing);
        $plugin = new HeaderLogo($config, $missingFilesystem, $stores, $escaper);
        self::assertSame($native, $plugin->afterGetViewFileUrl($header, $native, $path));
    }
}
