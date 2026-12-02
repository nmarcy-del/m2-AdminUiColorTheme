<?php

declare(strict_types=1);

namespace Del001\AdminUiColorSwap\Model\Config\Backend;

use Del001\AdminUiColorSwap\Model\LoginTitle;
use Magento\Framework\App\Config\Value;
use Magento\Framework\Exception\LocalizedException;

class TitleAlignment extends Value
{
    public function beforeSave()
    {
        $value = $this->getValue();
        if ($value !== '' && LoginTitle::alignment($value) === '') {
            throw new LocalizedException(__('Select a valid sign-in title alignment.'));
        }
        return parent::beforeSave();
    }
}
