<?php

declare(strict_types=1);

namespace Del001\AdminUiColorSwap\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

class TitleAlignment implements OptionSourceInterface
{
    public function toOptionArray(): array
    {
        return [
            ['value' => '', 'label' => __('Native (left)')],
            ['value' => 'left', 'label' => __('Left')],
            ['value' => 'center', 'label' => __('Center')],
            ['value' => 'right', 'label' => __('Right')],
        ];
    }
}
