<?php

declare(strict_types=1);

namespace Del001\AdminUiColorSwap\Model\Config\Backend;

use Del001\AdminUiColorSwap\Model\AdminLogoSize as Size;
use Magento\Framework\App\Config\Value;
use Magento\Framework\Exception\LocalizedException;

class AdminLogoSize extends Value
{
    public function beforeSave()
    {
        foreach (Size::LIMITS as $limit) {
            if ($this->getPath() === $limit['path'] && Size::validate($this->getValue(), $limit['max']) !== null) {
                return parent::beforeSave();
            }
        }

        throw new LocalizedException(__('Enter a whole number within the allowed range for the admin logo.'));
    }
}
