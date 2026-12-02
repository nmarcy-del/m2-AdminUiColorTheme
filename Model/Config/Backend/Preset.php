<?php

declare(strict_types=1);

namespace Del001\AdminUiColorSwap\Model\Config\Backend;

use Del001\AdminUiColorSwap\Model\Theme\Catalog;
use Magento\Framework\App\Config\Value;
use Magento\Framework\Exception\LocalizedException;

class Preset extends Value
{
    public function beforeSave()
    {
        $value = $this->getValue();
        if (!is_string($value) || !in_array($value, array_merge([Catalog::LEGACY], Catalog::PRESETS), true)) {
            throw new LocalizedException(__('Select a valid theme palette.'));
        }
        return parent::beforeSave();
    }
}
