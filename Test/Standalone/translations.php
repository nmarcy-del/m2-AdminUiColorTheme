<?php

declare(strict_types=1);

// Keeps i18n/fr_FR.csv complete and the phrases translated through variables visible to Magento.
$root = dirname(__DIR__, 2);
// Left to the Magento language pack: translations are global, so the module's would show on native screens too.
$core = ['Are you sure you want to continue?', 'Bestsellers', 'Cancel', 'Catalog', 'Close', 'Confirm', 'Customer',
    'Dashboard', 'Enabled', 'Filters', 'Forgot your password?', 'Invoices', 'Most Viewed Products', 'New Customers',
    'Normal', 'Orders', 'Password', 'Revenue', 'Sales', 'Save', 'Search by keyword', 'Selected', 'Shipments', 'Sign in', 'State',
    'Status', 'Stores', 'System', 'Total', 'Username'];
$find = static function (string $pattern, string ...$files) use ($root): array {
    $found = [];
    foreach ($files as $file) {
        preg_match_all($pattern, (string) file_get_contents($root . '/' . $file), $match);
        $found = array_merge($found, $match[1]);
    }
    return array_unique($found);
};
$errors = [];
$french = [];
$csv = fopen($root . '/i18n/fr_FR.csv', 'r');
while (($row = fgetcsv($csv, 0, ',', '"', '"')) !== false) {
    if (count($row) !== 2 || $row[1] === '' || isset($french[$row[0]])) {
        $errors[] = 'Invalid or duplicate row: ' . $row[0];
        continue;
    }
    $french[$row[0]] = $row[1];
    preg_match_all('/%\d/', $row[0], $from);
    preg_match_all('/%\d/', $row[1], $to);
    if ($from !== $to) {
        $errors[] = 'Placeholders differ: ' . $row[0];
    }
}
$php = [];
foreach (['Block', 'Controller', 'Model', 'view/adminhtml/templates'] as $directory) {
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/' . $directory)) as $file) {
        if ($file->isFile()) {
            $php[] = substr($file->getPathname(), strlen($root) + 1);
        }
    }
}
$scripts = 'view/adminhtml/web/js/';
$declared = $find("/\\\$t\\('([^']+)'\\)/", $scripts . 'translations.js', $scripts . 'preview.js', $scripts . 'color-picker.js');
$phrases = array_merge(
    $declared,
    $find("/__\\(\\s*'([^']+)'/", ...$php),
    $find('/<(?:label|comment)>([^<]+)</', 'etc/adminhtml/system.xml'),
    $find('/title="([^"]+)"/', 'etc/acl.xml', 'etc/adminhtml/menu.xml')
);
foreach (array_diff($phrases, $core, array_keys($french)) as $phrase) {
    $errors[] = 'Missing in fr_FR.csv: ' . $phrase;
}
// Every literal given to t() in Theme Studio, including both sides of a ternary.
$calls = $find('/\bt\(((?:[^()\']|\'[^\']*\')*)\)/', 'theme-studio/src/studio.tsx');
preg_match_all("/(?<![=!]==)'([^']{2,})'/", implode("\n", $calls), $studio);
foreach (array_diff($studio[1], $declared) as $phrase) {
    $errors[] = 'Not declared in translations.js: ' . $phrase;
}
if (!$french || count($studio[1]) < 60 || $errors) {
    fwrite(STDERR, implode("\n", $errors ?: ['Phrase discovery failed']) . "\n");
    exit(1);
}
echo 'PASS: ' . count($french) . ' French phrases, ' . count($studio[1]) . " Studio calls\n";
