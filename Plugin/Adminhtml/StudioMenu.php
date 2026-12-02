<?php

declare(strict_types=1);

namespace Del001\AdminUiColorSwap\Plugin\Adminhtml;

use Magento\Backend\Block\Menu;
use Magento\Backend\Model\View\Result\Page;
use Magento\Config\Controller\Adminhtml\System\Config\Edit;
use Magento\Framework\AuthorizationInterface;

/** Select the Del001 child in the native menu without changing the controller or its response. */
class StudioMenu
{
    public function __construct(private AuthorizationInterface $authorization) {}

    public function afterExecute(Edit $subject, mixed $result): mixed
    {
        if (!$result instanceof Page || $subject->getRequest()->getParam('section') !== 'ui_theme'
            || $subject->getRequest()->getParam('website') || $subject->getRequest()->getParam('store')
            || !$this->authorization->isAllowed('Del001_Core::del001')
            || !$this->authorization->isAllowed('Del001_AdminUiColorSwap::ui_theme')) {
            return $result;
        }
        $menu = $result->getLayout()->getBlock('menu');
        if ($menu instanceof Menu) {
            // The native controller has already set the title/breadcrumbs. Only change the menu state.
            $menu->setActive('Del001_AdminUiColorSwap::studio');
        }
        return $result;
    }
}
