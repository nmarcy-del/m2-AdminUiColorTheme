<?php

declare(strict_types=1);

namespace Del001\AdminUiColorSwap\Plugin\Adminhtml;

use Magento\Backend\Block\Menu;
use Magento\Backend\Model\View\Result\Page;
use Magento\Config\Controller\Adminhtml\System\Config\Edit;
use Magento\Framework\AuthorizationInterface;

/** Prepare the native configuration page for the Studio section. */
class StudioMenu
{
    public function __construct(private AuthorizationInterface $authorization) {}

    public function afterExecute(Edit $subject, mixed $result): mixed
    {
        if (!$result instanceof Page || $subject->getRequest()->getParam('section') !== 'ui_theme') {
            return $result;
        }
        $layout = $result->getLayout();
        // Braintree adds this to every configuration section. It uses Prototype's Array.each without
        // requiring Prototype: when it wins the race, RequireJS aborts and no page component starts.
        $result->getConfig()->getAssetCollection()->remove('PayPal_Braintree::js/system.js');
        if ($subject->getRequest()->getParam('website') || $subject->getRequest()->getParam('store')
            || !$this->authorization->isAllowed('Del001_Core::del001')
            || !$this->authorization->isAllowed('Del001_AdminUiColorSwap::ui_theme')) {
            return $result;
        }
        $menu = $layout->getBlock('menu');
        if ($menu instanceof Menu) {
            // The native controller has already set the title/breadcrumbs. Only change the menu state.
            $menu->setActive('Del001_AdminUiColorSwap::studio');
        }
        return $result;
    }
}
