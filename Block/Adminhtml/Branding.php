<?php

declare(strict_types=1);

namespace Del001\AdminUiColorSwap\Block\Adminhtml;

use Del001\AdminUiColorSwap\Helper\Data;
use Del001\AdminUiColorSwap\Model\AdminLogoSize;
use Del001\AdminUiColorSwap\Model\LoginTitle;
use Del001\AdminUiColorSwap\Model\PersonalTheme;
use Del001\AdminUiColorSwap\Model\Theme\Catalog;
use Del001\AdminUiColorSwap\Model\Theme\Resolver;
use Del001\AdminUiColorSwap\Model\Theme\Stylesheet;
use Magento\Framework\View\Element\Template;

class Branding extends Template
{
    public function __construct(Template\Context $context, private PersonalTheme $personalTheme, array $data = [])
    {
        parent::__construct($context, $data);
    }

    public function getLoginTitle(): string
    {
        if (!$this->getData('del001_show_login_title')) {
            return '';
        }

        return LoginTitle::normalize($this->_scopeConfig->getValue(Data::XML_PATH_LOGIN_TITLE));
    }

    private function resolveTheme(): array
    {
        $personal = $this->personalTheme->get();
        if ($personal !== null) {
            // General color overrides belong to the general palette, not to this one.
            return (new Resolver())->resolve([Catalog::PRESET_PATH => $personal]);
        }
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

    public function getAdminLogoStyles(): string
    {
        if ($this->getData('del001_is_login_layout')) {
            return '';
        }

        $size = [];
        foreach (AdminLogoSize::LIMITS as $axis => $limit) {
            $size[$axis] = AdminLogoSize::validate($this->_scopeConfig->getValue($limit['path']), $limit['max'])
                ?? AdminLogoSize::DEFAULT_SIZE;
        }

        return 'body:not(.page-layout-admin-login) .menu-wrapper .logo .logo-img:is('
            . '[src*="/del001/admin_branding/logo-"],[src*="/Del001_AdminUiColorSwap/images/default/admin-logo.png"])'
            . '{width:auto!important;height:auto!important;object-fit:contain;vertical-align:top;'
            . 'max-width:min(100%,' . $size['width'] . 'px);max-height:min(100%,' . $size['height'] . 'px);}';
    }
}
