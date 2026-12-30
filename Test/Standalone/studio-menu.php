<?php

declare(strict_types=1);

// Isolated test doubles for the native controller, result and authorization.
namespace Magento\Framework {
    interface AuthorizationInterface { public function isAllowed($resource); }
}
namespace Magento\Backend\Block {
    class Menu {
        public ?string $active = null;
        public function setActive($id) { $this->active = $id; return $this; }
    }
}
namespace Magento\Backend\Model\View\Result {
    class Page {
        public function __construct(public ?\Magento\Backend\Block\Menu $menu) {}
        public array $removed = [];
        public function getLayout() { return $this; }
        public function getConfig() { return $this; }
        public function getAssetCollection() { return $this; }
        public function remove($asset) { $this->removed[] = $asset; }
        public function getBlock($name) { return $name === 'menu' ? $this->menu : null; }
    }
}
namespace Magento\Config\Controller\Adminhtml\System\Config {
    class Edit {
        public function __construct(private array $params) {}
        public function getRequest() { return $this; }
        public function getParam($name) { return $this->params[$name] ?? null; }
    }
}
namespace {
    use Del001\AdminUiColorSwap\Plugin\Adminhtml\StudioMenu;
    use Magento\Backend\Block\Menu;
    use Magento\Backend\Model\View\Result\Page;
    use Magento\Config\Controller\Adminhtml\System\Config\Edit;
    use Magento\Framework\AuthorizationInterface;

    require dirname(__DIR__, 2) . '/Plugin/Adminhtml/StudioMenu.php';
    $cases = [
        ['Studio', ['section'=>'ui_theme'], true, true, true, true],
        ['Classic Studio', ['section'=>'ui_theme','del001_classic'=>'1'], true, true, true, true],
        ['General', ['section'=>'general'], true, true, true, false],
        ['No section', [], true, true, true, false],
        ['Website', ['section'=>'ui_theme','website'=>'base'], true, true, true, false],
        ['Store', ['section'=>'ui_theme','store'=>'default'], true, true, true, false],
        ['Parent denied', ['section'=>'ui_theme'], false, true, true, false],
        ['Child denied', ['section'=>'ui_theme'], true, false, true, false],
        ['Redirect', ['section'=>'ui_theme'], true, true, false, false],
    ];
    foreach ($cases as [$label,$params,$core,$studio,$page,$active]) {
        $auth = new class($core, $studio) implements AuthorizationInterface {
            public function __construct(private bool $core, private bool $studio) {}
            public function isAllowed($resource) {
                return match ($resource) {
                    'Del001_Core::del001' => $this->core,
                    'Del001_AdminUiColorSwap::ui_theme' => $this->studio,
                    default => false,
                };
            }
        };
        $menu = new Menu();
        $result = $page ? new Page($menu) : new \stdClass();
        $plugin = new StudioMenu($auth);
        if ($plugin->afterExecute(new Edit($params), $result) !== $result
            || $menu->active !== ($active ? 'Del001_AdminUiColorSwap::studio' : null)) {
            throw new RuntimeException('FAIL: ' . $label);
        }
        $removed = $page && ($params['section'] ?? '') === 'ui_theme' ? ['PayPal_Braintree::js/system.js'] : [];
        if ($page && $result->removed !== $removed) {
            throw new RuntimeException('FAIL: conflicting script, ' . $label);
        }
        echo 'PASS: ', $label, "\n";
    }
    $result = new Page(null);
    if ($plugin->afterExecute(new Edit(['section'=>'ui_theme']), $result) !== $result) {
        throw new RuntimeException('FAIL: absent menu block');
    }
    echo "PASS: absent menu block\nPASS: 10 isolated active-menu cases\n";
}
