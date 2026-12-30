<?php

declare(strict_types=1);

namespace Del001\AdminUiColorSwap\Block\Adminhtml;

use Del001\AdminUiColorSwap\Model\PersonalTheme as Model;
use Del001\AdminUiColorSwap\Model\Theme\Catalog;
use Magento\Backend\Block\Template;

class PersonalTheme extends Template
{
    public function __construct(Template\Context $context, private Model $personalTheme, array $data = [])
    {
        parent::__construct($context, $data);
    }

    public function getCurrent(): string
    {
        return $this->personalTheme->get() ?? '';
    }

    /** @return array<string, array<string, array<string, string>>> mode => family => preset => accent */
    public function getPalettes(): array
    {
        $palettes = [];
        foreach (Catalog::presetGroups() as $preset => $group) {
            $palettes[$group['mode']][$group['family']][$preset] = $group['accent'];
        }
        return $palettes;
    }

    /** @return string[] sidebar, primary button, page and panel colors; Magento's own where the palette has none */
    public function getSwatch(string $preset): array
    {
        $native = ['menu-background' => '#373330', 'button-background' => '#eb5202',
            'page-background' => '#ffffff', 'surface-background' => '#f8f8f8'];
        return array_values(array_replace($native, array_intersect_key(Catalog::palette($preset), $native)));
    }
}
