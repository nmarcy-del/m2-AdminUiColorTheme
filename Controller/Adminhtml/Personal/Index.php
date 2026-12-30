<?php

declare(strict_types=1);

namespace Del001\AdminUiColorSwap\Controller\Adminhtml\Personal;

use Del001\AdminUiColorSwap\Model\PersonalTheme;
use Magento\Backend\App\Action;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultFactory;

class Index extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = PersonalTheme::ACL_RESOURCE;

    public function execute()
    {
        $page = $this->resultFactory->create(ResultFactory::TYPE_PAGE);
        $page->setActiveMenu('Del001_AdminUiColorSwap::personal_theme');
        $page->getConfig()->getTitle()->prepend(__('My Theme'));
        return $page;
    }
}
