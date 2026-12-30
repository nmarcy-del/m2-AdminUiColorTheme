<?php

declare(strict_types=1);

namespace Del001\AdminUiColorSwap\Block\Adminhtml;

use Del001\AdminUiColorSwap\Helper\Data;
use Del001\AdminUiColorSwap\Model\AdminLogoSize;
use Del001\AdminUiColorSwap\Model\LoginTitle;
use Del001\AdminUiColorSwap\Model\Logo;
use Del001\AdminUiColorSwap\Model\PersonalTheme;
use Del001\AdminUiColorSwap\Model\Theme\Catalog;
use Del001\AdminUiColorSwap\Model\Theme\PreviewConfig;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\Filesystem;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Template;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;

class Preview extends Template
{
    public function __construct(
        Template\Context $context,
        private AuthorizationInterface $authorization,
        private Filesystem $filesystem,
        private StoreManagerInterface $stores,
        private PersonalTheme $personalTheme,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    public function canRender(): bool
    {
        $request = $this->getRequest();
        return $request->getParam('section') === 'ui_theme'
            && !$request->getParam('website') && !$request->getParam('store')
            && $this->authorization->isAllowed('Del001_AdminUiColorSwap::ui_theme');
    }

    public function isInlineStudio(): bool
    {
        return $this->canRender() && $this->getRequest()->getParam('del001_classic', '') !== '1';
    }

    public function hasPersonalTheme(): bool
    {
        return $this->personalTheme->get() !== null;
    }

    public function getPreviewConfig(): array
    {
        $config = [];
        foreach (Catalog::configurationPaths() as $path) {
            $config[$path] = $this->_scopeConfig->getValue($path);
        }
        $native = $this->getViewFileUrl('images/magento-logo.svg');
        $nativeAdmin = $this->getViewFileUrl('images/magento-icon.svg');
        return PreviewConfig::build($config) + [
            'inlineStudio' => $this->isInlineStudio(),
            'stylesheet' => $this->getViewFileUrl('Del001_AdminUiColorSwap::css/preview.css'),
            'nativeLogo' => $native,
            'nativeAdminLogo' => $nativeAdmin,
            'defaultAdminLogo' => $this->getViewFileUrl(Logo::DEFAULT_ADMIN),
            'defaultLoginLogo' => $this->getViewFileUrl(Logo::DEFAULT_LOGIN),
            'adminLogo' => $this->logoUrl(Data::XML_PATH_ADMIN_LOGO, $nativeAdmin),
            'loginLogo' => $this->logoUrl(Data::XML_PATH_LOGIN_LOGO, $native),
            'adminLogoLimits' => AdminLogoSize::LIMITS,
            'adminLogoDefaultSize' => AdminLogoSize::DEFAULT_SIZE,
            'title' => LoginTitle::normalize($this->_scopeConfig->getValue(Data::XML_PATH_LOGIN_TITLE)),
            'titleAlignment' => LoginTitle::alignment($this->_scopeConfig->getValue(LoginTitle::ALIGNMENT_PATH)),
            'maxBytes' => Logo::MAX_SIZE * 1024,
            'maxDimension' => Logo::MAX_DIMENSION,
        ];
    }

    private function logoUrl(string $path, string $fallback): string
    {
        $filename = $this->_scopeConfig->getValue($path);
        if (!Logo::isFilename($filename)) {
            return $fallback;
        }
        $mediaPath = Logo::DIRECTORY . '/' . $filename;
        if (!$this->filesystem->getDirectoryRead(DirectoryList::MEDIA)->isFile($mediaPath)) {
            return $fallback;
        }
        return $this->stores->getStore(Store::DEFAULT_STORE_ID)->getBaseUrl(UrlInterface::URL_TYPE_MEDIA) . $mediaPath;
    }
}
