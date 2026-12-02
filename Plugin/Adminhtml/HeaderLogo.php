<?php

declare(strict_types=1);

namespace Del001\AdminUiColorSwap\Plugin\Adminhtml;

use Del001\AdminUiColorSwap\Helper\Data;
use Del001\AdminUiColorSwap\Model\Logo;
use Del001\AdminUiColorSwap\Model\Theme\Catalog;
use Magento\Backend\Block\Page\Header;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Escaper;
use Magento\Framework\Filesystem;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;

class HeaderLogo
{
    private ScopeConfigInterface $config;
    private Filesystem $filesystem;
    private StoreManagerInterface $stores;
    private Escaper $escaper;

    public function __construct(
        ScopeConfigInterface $config,
        Filesystem $filesystem,
        StoreManagerInterface $stores,
        Escaper $escaper
    ) {
        $this->config = $config;
        $this->filesystem = $filesystem;
        $this->stores = $stores;
        $this->escaper = $escaper;
    }

    public function afterGetViewFileUrl(Header $subject, string $url, string $fileId): string
    {
        if ($subject->getNameInLayout() !== 'logo' || $subject->getShowPart() !== 'logo') {
            return $url;
        }

        $logoAsset = $subject->hasLogoImageSrc() ? $subject->getLogoImageSrc() : 'images/magento-logo.svg';
        if ($fileId !== $logoAsset) {
            return $url;
        }

        $login = (bool) $subject->getData('del001_login_logo');
        $path = $login ? Data::XML_PATH_LOGIN_LOGO : Data::XML_PATH_ADMIN_LOGO;
        $filename = $this->config->getValue($path);

        if (Logo::isFilename($filename)) {
            $mediaPath = Logo::DIRECTORY . '/' . $filename;
            if ($this->filesystem->getDirectoryRead(DirectoryList::MEDIA)->isFile($mediaPath)) {
                $baseUrl = $this->stores->getStore(Store::DEFAULT_STORE_ID)->getBaseUrl(UrlInterface::URL_TYPE_MEDIA);
                return $this->escaper->escapeUrl($baseUrl . $mediaPath);
            }
        }

        $asset = Logo::defaultAsset($this->config->getValue(Catalog::PRESET_PATH), $login);
        // This fixed module asset differs from the native logo file ID, so the plugin's guard
        // exits on the nested call. Magento handles static signing and the admin area URL.
        return $asset !== null ? $subject->getViewFileUrl($asset) : $url;
    }
}
