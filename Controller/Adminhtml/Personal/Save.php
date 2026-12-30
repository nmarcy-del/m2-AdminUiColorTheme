<?php

declare(strict_types=1);

namespace Del001\AdminUiColorSwap\Controller\Adminhtml\Personal;

use Del001\AdminUiColorSwap\Model\PersonalTheme;
use Magento\Backend\App\Action;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Exception\LocalizedException;

class Save extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = PersonalTheme::ACL_RESOURCE;

    public function __construct(Action\Context $context, private PersonalTheme $personalTheme)
    {
        parent::__construct($context);
    }

    public function execute()
    {
        $preset = $this->getRequest()->getPost('preset');
        try {
            if (!is_string($preset)) {
                throw new LocalizedException(__('Select a valid theme palette.'));
            }
            $this->personalTheme->save($preset === '' ? null : $preset);
            $this->messageManager->addSuccessMessage(__('Your theme has been saved.'));
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        }
        return $this->resultRedirectFactory->create()->setPath('*/*/');
    }
}
