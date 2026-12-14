<?php

declare(strict_types=1);

namespace Del001\AdminUiColorSwap\Model\Config\Source;

use Del001\AdminUiColorSwap\Model\Theme\Catalog;
use Magento\Framework\Data\OptionSourceInterface;

class Preset implements OptionSourceInterface
{
    public function toOptionArray(): array
    {
        $labels = [
            Catalog::LEGACY => __('Existing configuration'),
            'native' => __('Native Magento'),
            'native-extended-red' => __('Native Extended - Red'),
            'native-extended-green' => __('Native Extended - Green'),
            'native-extended-blue' => __('Native Extended - Blue'),
            'native-extended-orange' => __('Native Extended - Orange'),
            'light' => __('Light'), 'dark' => __('Dark'),
            'dark-red' => __('Dark - Red'), 'dark-green' => __('Dark - Green'),
            'red' => __('Red'), 'blue' => __('Blue'),
            'orange' => __('Orange'), 'green' => __('Green'),
            'atom-dark-red' => __('Atom Dark - Red'),
            'atom-dark-green' => __('Atom Dark - Green'),
            'atom-dark-blue' => __('Atom Dark - Blue'),
            'atom-dark-purple' => __('Atom Dark - Purple'),
            'atom-dark-orange' => __('Atom Dark - Orange'),
            'nord-red' => __('Nord - Red'),
            'nord-green' => __('Nord - Green'),
            'nord-blue' => __('Nord - Blue'),
            'nord-yellow' => __('Nord - Yellow'),
            'nord-frost' => __('Nord - Frost'),
            'carbon-red' => __('Carbon - Red'),
            'carbon-green' => __('Carbon - Green'),
            'carbon-blue' => __('Carbon - Blue'),
            'atom-light-red' => __('Atom Light - Red'),
            'atom-light-green' => __('Atom Light - Green'),
            'atom-light-blue' => __('Atom Light - Blue'),
            'nord-snow-red' => __('Nord Snow - Red'),
            'nord-snow-green' => __('Nord Snow - Green'),
            'nord-snow-blue' => __('Nord Snow - Blue'),
            'porcelain-red' => __('Porcelain - Red'),
            'porcelain-green' => __('Porcelain - Green'),
            'porcelain-blue' => __('Porcelain - Blue'),
            'sandstone-red' => __('Sandstone - Red'),
            'sandstone-green' => __('Sandstone - Green'),
            'sandstone-blue' => __('Sandstone - Blue'),
            'mint-red' => __('Mint - Red'),
            'mint-green' => __('Mint - Green'),
            'mint-blue' => __('Mint - Blue'),
            'moonlight-red' => __('Moonlight - Red'),
            'moonlight-green' => __('Moonlight - Green'),
            'moonlight-blue' => __('Moonlight - Blue'),
            'moonlight-ii-red' => __('Moonlight II - Red'),
            'moonlight-ii-green' => __('Moonlight II - Green'),
            'moonlight-ii-blue' => __('Moonlight II - Blue'),
            'amethyst-red' => __('Amethyst - Red'),
            'amethyst-green' => __('Amethyst - Green'),
            'amethyst-blue' => __('Amethyst - Blue'),
            'forest-night-red' => __('Forest Night - Red'),
            'forest-night-green' => __('Forest Night - Green'),
            'forest-night-blue' => __('Forest Night - Blue'),
            'obsidian-red' => __('Obsidian - Red'),
            'obsidian-green' => __('Obsidian - Green'),
            'obsidian-blue' => __('Obsidian - Blue'),
        ];
        $options = [];
        foreach (array_merge([Catalog::LEGACY], Catalog::PRESETS) as $preset) {
            $options[] = ['value' => $preset, 'label' => $labels[$preset]];
        }
        return $options;
    }
}
