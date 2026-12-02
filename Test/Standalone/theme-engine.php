<?php

declare(strict_types=1);

use Del001\AdminUiColorSwap\Test\Fixture\ThemeEngineCases;

$root = dirname(__DIR__, 2);
require $root . '/Model/Color.php';
foreach (['Catalog', 'Resolver', 'CssVariables', 'Stylesheet'] as $class) {
    require $root . '/Model/Theme/' . $class . '.php';
}
require $root . '/Test/Fixture/ThemeEngineCases.php';

$assertions = 0;
$failed = 0;
$cases = ThemeEngineCases::cases();
foreach ($cases as $name => $case) {
    try {
        $case(static function ($expected, $actual) use (&$assertions): void {
            ++$assertions;
            if ($expected !== $actual) {
                throw new RuntimeException('Expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
            }
        });
        echo 'PASS: ', $name, PHP_EOL;
    } catch (Throwable $e) {
        ++$failed;
        fwrite(STDERR, 'FAIL: ' . $name . ': ' . $e->getMessage() . PHP_EOL);
    }
}
printf("%d/%d cases passed; %d assertions\n", count($cases) - $failed, count($cases), $assertions);
exit($failed === 0 ? 0 : 1);
