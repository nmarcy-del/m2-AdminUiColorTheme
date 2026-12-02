<?php

declare(strict_types=1);

namespace Del001\AdminUiColorSwap\Model\Config\Backend;

use Del001\AdminUiColorSwap\Model\LoginTitle as Title;
use Magento\Framework\App\Config\Value;
use Magento\Framework\Exception\LocalizedException;

class LoginTitle extends Value
{
    public function beforeSave()
    {
        $value = $this->getValue();
        $title = Title::normalize($value);

        if ($title === '' && $value !== null && (!is_string($value) || trim($value) !== '')) {
            throw new LocalizedException(__('Enter a single-line sign-in title of at most 120 characters.'));
        }

        $this->setValue($title);

        return parent::beforeSave();
    }
}
