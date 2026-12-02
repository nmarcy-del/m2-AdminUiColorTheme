<?php

declare(strict_types=1);

namespace Del001\AdminUiColorSwap\Block\Adminhtml;

use Del001\AdminUiColorSwap\Helper\Data;
use Del001\AdminUiColorSwap\Model\LoginTitle;
use Del001\AdminUiColorSwap\Model\Theme\Catalog;
use Del001\AdminUiColorSwap\Model\Theme\Resolver;
use Del001\AdminUiColorSwap\Model\Theme\Stylesheet;
use Magento\Framework\View\Element\Template;

class Branding extends Template
{
    public function getLoginTitle(): string
    {
        if (!$this->getData('del001_show_login_title')) {
            return '';
        }

        return LoginTitle::normalize($this->_scopeConfig->getValue(Data::XML_PATH_LOGIN_TITLE));
    }

    private function resolveTheme(): array
    {
        $config = [];
        foreach (Catalog::configurationPaths() as $path) {
            $config[$path] = $this->_scopeConfig->getValue($path);
        }
        return (new Resolver())->resolve($config);
    }

    public function hasActiveTheme(): bool
    {
        $resolved = $this->resolveTheme();
        return $resolved['source'] === 'legacy_custom' || $resolved['preset'] !== 'native';
    }

    public function getBrandingStyles(): string
    {
        $resolved = $this->resolveTheme();

        if (!$this->getData('del001_is_login_layout')) {
            return Stylesheet::admin($resolved['admin']);
        }
        $styles = Stylesheet::login($resolved['login']);
        $alignment = LoginTitle::alignment($this->_scopeConfig->getValue(LoginTitle::ALIGNMENT_PATH));
        if ($alignment !== '') {
            $styles .= "\n" . 'body.page-layout-admin-login #login-form .admin__legend,'
                . 'body.page-layout-admin-login #login-form .admin__legend span,'
                . 'body.page-layout-admin-login .del001-login-title{text-align:' . $alignment . '!important;}';
        }
        return $styles;
    }
}
