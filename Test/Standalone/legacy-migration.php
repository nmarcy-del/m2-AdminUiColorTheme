<?php

declare(strict_types=1);

// Isolated adapter doubles. This tests patch decisions and write boundaries,
// not Magento's installer, PDO/MySQL, deployment files or patch history.
namespace Magento\Framework\App\Config {
    interface ScopeConfigInterface { public const SCOPE_TYPE_DEFAULT = 'default'; }
}
namespace Magento\Framework\Setup {
    interface ModuleDataSetupInterface { public function getConnection(); public function getTable($name); }
}
namespace Magento\Framework\Setup\Patch {
    interface DataPatchInterface { public function apply(); public static function getDependencies(); public function getAliases(); }
}
namespace Magento\Config\Model\Config\Reader\Source\Deployed {
    class SettingChecker {
        public function __construct(private array $values) {}
        public function isReadOnly($path, $scope, $scopeCode = null) {
            if ($scope !== 'default' || $scopeCode !== null) { throw new \RuntimeException('Wrong deployed scope'); }
            return isset($this->values[$path]);
        }
    }
}
namespace {
    use Del001\AdminUiColorSwap\Model\Theme\Catalog;
    use Del001\AdminUiColorSwap\Model\Theme\Resolver;
    use Del001\AdminUiColorSwap\Model\Theme\PreviewConfig;
    use Del001\AdminUiColorSwap\Setup\Patch\Data\PreserveLegacyTheme;
    use Magento\Config\Model\Config\Reader\Source\Deployed\SettingChecker;
    use Magento\Framework\Setup\ModuleDataSetupInterface;

    $root = dirname(__DIR__, 2);
    foreach (['Model/Color.php','Model/Theme/Catalog.php','Model/Theme/Resolver.php',
        'Model/Theme/PreviewConfig.php','Helper/Data.php','Model/LoginTitle.php',
        'Setup/Patch/Data/PreserveLegacyTheme.php'] as $file) {
        require $root . '/' . $file;
    }
    function check(bool $condition, string $message): void {
        if (!$condition) { throw new RuntimeException($message); }
    }
    final class Query {
        public string $table;
        public array $columns;
        public array $conditions = [];
        public function from($table, $columns): self { $this->table = $table; $this->columns = $columns; return $this; }
        public function where($condition, $value): self { $this->conditions[$condition] = $value; return $this; }
    }
    final class Connection {
        public int $writes = 0;
        public function __construct(public array $rows, private array $modules, private ?string $race = null) {}
        public function select(): Query { return new Query(); }
        public function fetchCol(Query $query): array {
            check($query->table === 'qa_core_config_data' && $query->columns === ['path'], 'Wrong config table/columns');
            check(($query->conditions['scope = ?'] ?? null) === 'default', 'Wrong config scope');
            check(($query->conditions['scope_id = ?'] ?? null) === 0, 'Wrong config scope ID');
            check(count($query->conditions) === 3 && isset($query->conditions['path IN (?)']), 'Unbounded config select');
            return array_values(array_map(fn ($r) => $r['path'], array_filter($this->rows, fn ($r) =>
                $r['scope'] === 'default' && $r['scope_id'] === 0 && in_array($r['path'], $query->conditions['path IN (?)'], true))));
        }
        public function fetchOne(Query $query) {
            check($query->table === 'qa_setup_module' && $query->columns === ['module'], 'Wrong setup table/columns');
            check($query->conditions === ['module = ?' => 'Del001_AdminUiColorSwap'], 'Wrong registry filter');
            return in_array('Del001_AdminUiColorSwap', $this->modules, true) ? 'Del001_AdminUiColorSwap' : false;
        }
        public function insertOnDuplicate($table, $data, $fields): int {
            ++$this->writes;
            check($table === 'qa_core_config_data' && $fields === ['scope_id'], 'Potential value overwrite');
            check($data === row(Catalog::PRESET_PATH, Catalog::LEGACY), 'Unexpected inserted data');
            if ($this->race !== null) {
                $this->rows[] = row(Catalog::PRESET_PATH, $this->race);
                $this->race = null;
            }
            foreach ($this->rows as $row) {
                if ($row['scope'] === 'default' && $row['scope_id'] === 0 && $row['path'] === $data['path']) {
                    return 0; // Only the identical scope ID may be assigned; value and path preserved.
                }
            }
            $this->rows[] = $data;
            return 1;
        }
    }
    final class Setup implements ModuleDataSetupInterface {
        public function __construct(private Connection $connection) {}
        public function getConnection() { return $this->connection; }
        public function getTable($name) { return 'qa_' . $name; }
    }
    function row(string $path, $value, string $scope = 'default', int $id = 0): array {
        return ['scope'=>$scope, 'scope_id'=>$id, 'path'=>$path, 'value'=>$value];
    }
    // Exact V1 XML defaults verified against tag v1.0.8; V2 keeps these defaults
    // plus green and independent sign-in alignment. Assert the defaults in the
    // actual XML separately in the integration script using an XML parser.
    $defaults = [
        Catalog::PRESET_PATH => 'green',
        Catalog::LEGACY_FLAGS[0] => '1', Catalog::LEGACY_FLAGS[1] => '0',
        'ui_theme/custom_theme/main_color' => '#064635',
        'ui_theme/custom_theme/secondary_color' => '#519258',
        'ui_theme/custom_theme/tertiary_color' => '#074a38',
        'ui_theme/custom_theme/main_font_color' => '#ffffff',
        'ui_theme/custom_theme/secondary_font_color' => '#f7f4f7',
    ];
    $registered = ['Del001_AdminUiColorSwap'];
    $otherModule = ['Magento_Config', 'Del001_Core'];
    $preset = Catalog::PRESET_PATH;
    [$custom, $usePreset, $selection] = Catalog::LEGACY_FLAGS;
    $main = 'ui_theme/custom_theme/main_color';
    $logo = 'ui_theme/admin_branding/logo';
    $cases = [
        // name, DB rows, registered modules, deployed values, add legacy?, resolved source, resolved preset, optional menu bg
        ['fresh install', [], [], [], false, 'preset', 'green'],
        ['fresh alongside Core and other modules', [], $otherModule, [], false, 'preset', 'green'],
        ['fresh ignores unrelated config', [row('general/store_information/name','QA'),row('ui_theme_extra/custom_theme/use_custom_theme','0')], $otherModule, [], false, 'preset', 'green'],
        ['V1 never saved defaults', [], $registered, [], true, 'legacy_custom', 'native', '#064635'],
        ['V1 custom values', [row($main,'#123456')], $registered, [], true, 'legacy_custom', 'native', '#123456'],
        ['V1 custom priority', [row($custom,'1'),row($usePreset,'1'),row($selection,'red')], $registered, [], true, 'legacy_custom', 'native', '#064635'],
        ['V1 preset blue', [row($custom,'0'),row($usePreset,'1'),row($selection,'blue')], $registered, [], true, 'legacy', 'blue'],
        ['V1 preset green retains historical roles', [row($custom,'0'),row($usePreset,'1'),row($selection,'green')], $registered, [], true, 'legacy', 'green'],
        ['V1 disabled', [row($custom,'0'),row($usePreset,'0')], $registered, [], true, 'legacy', 'native'],
        ['V1 invalid preset', [row($custom,'0'),row($usePreset,'1'),row($selection,'invalid')], $registered, [], true, 'legacy', 'native'],
        ['V1 invalid custom color', [row($main,'unsafe')], $registered, [], true, 'legacy_custom', 'native', '#41362f'],
        ['V1 restored DB config without registry', [row($custom,'0')], [], [], true, 'legacy', 'native'],
        ['V1 locked custom defaults without registry', [], [], [$main=>'#123456'], true, 'legacy_custom', 'native', '#123456'],
        ['V1 locked disabled overrides DB', [row($custom,'1')], $registered, [$custom=>'0',$usePreset=>'0'], true, 'legacy', 'native'],
        ['V2 explicit Native', [row($preset,'native'),row($custom,'1')], $registered, [], false, 'preset', 'native'],
        ['V2 explicit green', [row($preset,'green')], $registered, [], false, 'preset', 'green'],
        ['V2 explicit legacy', [row($preset,'legacy')], $registered, [], false, 'legacy_custom', 'native'],
        ['V2 explicit dark', [row($preset,'dark')], $registered, [], false, 'preset', 'dark'],
        ['V2 empty value preserved', [row($preset,'')], $registered, [], false, 'legacy_custom', 'native'],
        ['V2 NULL row preserved', [row($preset,null)], $registered, [], false, 'legacy_custom', 'native'],
        ['V2 invalid value preserved', [row($preset,'unknown')], $registered, [], false, 'invalid_preset', 'native'],
        ['V2 locked Native', [], $registered, [$preset=>'native'], false, 'preset', 'native'],
        ['V2 locked empty', [], $registered, [$preset=>''], false, 'legacy_custom', 'native'],
        ['V2 locked preset wins over DB', [row($preset,'green')], $registered, [$preset=>'dark'], false, 'preset', 'dark'],
        ['V2 partial configuration without preset', [row($logo,null)], $registered, [], false, 'preset', 'green'],
        ['V2 partial locked configuration', [], $registered, ['ui_theme/login_branding/title_alignment'=>'left'], false, 'preset', 'green'],
        ['V1 with nondefault V2 values', [row($preset,'dark','websites',1),row($logo,null,'stores',2)], $registered, [], true, 'legacy_custom', 'native'],
        ['fresh ignores nondefault legacy values', [row($custom,'0','websites',1)], [], [], false, 'preset', 'green'],
        ['fresh ignores wrong scope ID', [row($custom,'0','default',1)], [], [], false, 'preset', 'green'],
    ];
    foreach ($cases as $case) {
        [$name,$rows,$modules,$deployed,$insert,$source,$resolved,$menu] = array_pad($case, 8, null);
        $connection = new Connection($rows, $modules);
        $patch = new PreserveLegacyTheme(new Setup($connection), new SettingChecker($deployed));
        check($patch->apply() === $patch, $name . ': return contract');
        $expected = $rows;
        if ($insert) { $expected[] = row($preset, 'legacy'); }
        check($connection->rows === $expected && $connection->writes === (int)$insert, $name . ': config mutations');
        $patch->apply();
        check($connection->rows === $expected && $connection->writes === (int)$insert, $name . ': replay mutation');
        $effective = $defaults;
        foreach ($connection->rows as $r) {
            if ($r['scope'] === 'default' && $r['scope_id'] === 0) { $effective[$r['path']] = $r['value']; }
        }
        $effective = array_replace($effective, array_filter($deployed, fn ($v) => $v !== null));
        $result = (new Resolver())->resolve($effective);
        check($result['source'] === $source && $result['preset'] === $resolved, $name . ': effective theme');
        if ($menu !== null) { check(($result['admin']['menu-background'] ?? null) === $menu, $name . ': legacy color'); }
        $preview = PreviewConfig::build($effective);
        if (($effective[$preset] ?? null) === 'legacy') {
            check($preview['preset'] === 'legacy', $name . ': preview selection');
            check($preview['bases']['legacy'] === $result['admin'], $name . ': preview base');
        }
        if ($source === 'legacy') {
            check($result['admin'] === Catalog::palette($resolved, true) && $result['login'] === [], $name . ': historical preset');
        }
        echo 'PASS: ', $name, PHP_EOL;
    }
    // The read and insert are separate; the existing value must win on a duplicate.
    $connection = new Connection([], $registered, 'dark');
    $patch = new PreserveLegacyTheme(new Setup($connection), new SettingChecker([]));
    $patch->apply();
    $patch->apply();
    check($connection->rows === [row($preset,'dark')] && $connection->writes === 1, 'Concurrent explicit preset overwritten');
    echo "PASS: concurrent preset insert wins\n";
    check(PreserveLegacyTheme::getDependencies() === [] && $patch->getAliases() === [], 'Patch metadata');
    // Freeze migration path coverage against the existing V1/V2 configuration contract.
    $reflection = new ReflectionClass(PreserveLegacyTheme::class);
    $legacy = array_merge(Catalog::LEGACY_FLAGS, array_keys(Catalog::LEGACY_COLORS));
    $v2 = array_merge(array_values(Catalog::ADMIN), array_values(Catalog::LOGIN), [
        \Del001\AdminUiColorSwap\Helper\Data::XML_PATH_ADMIN_LOGO,
        \Del001\AdminUiColorSwap\Helper\Data::XML_PATH_LOGIN_LOGO,
        \Del001\AdminUiColorSwap\Helper\Data::XML_PATH_LOGIN_TITLE,
        \Del001\AdminUiColorSwap\Model\LoginTitle::ALIGNMENT_PATH,
    ]);
    sort($legacy); sort($v2);
    $a = $reflection->getConstant('LEGACY'); $b = $reflection->getConstant('V2');
    sort($a); sort($b);
    check($a === $legacy && $b === $v2 && $reflection->getConstant('PRESET') === Catalog::PRESET_PATH, 'Migration path coverage');
    echo "PASS: migration path contract\n";
    printf("PASS: %d isolated legacy migration cases (not Magento setup integration)\n", count($cases) + 2);
}
