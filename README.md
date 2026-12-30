# Admin UI Color Swap

[![Buy me a coffee](https://img.shields.io/badge/Buy_me_a_coffee-FFDD00?style=flat&logo=buymeacoffee&logoColor=black)](https://www.buymeacoffee.com/del001)

Magento 2 administration theme manager with a unified palette engine, independent sign-in branding, and contextual previews of unsaved configuration.

## Features

- Light and dark theme families, accent palettes and individual color overrides for the Magento administration interface.
- Native Extended (Red, Green, Blue and Orange): native Magento surfaces with environment-specific navigation and primary action colors.
- Theme Studio with live and full-screen previews, searchable settings, undo/redo and portable JSON import/export.
- Independent administration and sign-in branding, including custom logos, configurable sidebar logo dimensions and sign-in title alignment.
- Themed navigation, forms, grids, dialogs and sales components, with a native Magento mode and a Classic settings fallback.
- Personal themes: each authorized administrator can choose a palette, or follow the general theme.
- Native Magento configuration saving and preservation of existing V1 settings during upgrade.

## Compatibility

Version 3.0.0 is a release candidate, **not yet published**. It was installed with Composer and tested on the five combinations below in production mode, with admin 2FA, URL secret keys and an enforced CSP. The depth varies by version: see the [qualification report](docs/qualification.md). The maintainer's release decision is still pending. The table below gives the 2.0.1 results.

Version 2.0.2 adds the Native Extended environment-accent family and fixes administration multiselect selection styling. The supported Magento/PHP combinations and package requirements are unchanged. The native qualification results below are from 2.0.1; they are not a new full matrix run for 2.0.2.

Version 2.0.1 has passed native qualification on the following Magento Open Source and PHP combinations. Magento 2.4.5 remains on the 1.x series (use 1.0.8).

| Magento Open Source | PHP series tested | Native qualification (2.0.1) |
| --- | --- | --- |
| 2.4.6 | 8.1 | Pass (11/11 recipes) |
| 2.4.6 | 8.2 | Pass (11/11 recipes) |
| 2.4.7 | 8.3 | Pass (11/11 recipes) |
| 2.4.8 | 8.4 | Pass (11/11 recipes) |
| 2.4.9 | 8.5 | Pass (11/11 recipes) |

The frozen 2.0.1 functional candidate passed 55 native recipe executions across the five profiles. The maintainer also completed visual acceptance on Magento 2.4.9, including the corrected administration components and configurable sidebar logo dimensions.

See [detailed qualification results](docs/qualification.md) for the 2.0.1 evidence and the historical 2.0.0 runtime, authenticated browser, PHPUnit, migration, rollback, security and package-installation results. Native qualification is distinct from Composer distribution qualification; the matrix above does not claim fresh stable-package installation tests for the final 2.0.1 candidate. PHP 8.1 uses a separately resolved compatible Magento dependency set; not every existing Magento 2.4.6 lock is compatible with PHP 8.1.

The restricted-role matrix was reviewed in code and with isolated tests rather than exhaustively tested with real restricted accounts. The combined stable packages from Packagist are a separate distribution check. The labs used disabled admin 2FA and historical dependencies; keep production authentication enabled and dependencies patched. Follow Adobe's [system requirements](https://experienceleague.adobe.com/en/docs/commerce-operations/installation-guide/system-requirements) for your exact Magento release and patch level. The matrix lists tested combinations, not every Magento patch or third-party extension combination.

## Installation and upgrade

To install or upgrade to the stable 2.0.2 release, once available in your configured Composer repositories, run from the Magento root:

```sh
composer require del001/admin-ui-color-swap:^2.0.2
bin/magento module:enable Del001_Core Del001_AdminUiColorSwap
bin/magento setup:upgrade
bin/magento cache:clean config
```

Without the last command, an upgrade from 1.x can show the default palette instead of your colors until the configuration cache is cleaned. Your saved colors are not lost.

Back up your Magento installation before upgrading and follow your normal deployment process. In production, compile DI and deploy static content for the admin locales in use, then clean the relevant caches. For example:

```sh
bin/magento setup:di:compile
bin/magento setup:static-content:deploy --area adminhtml en_US
bin/magento cache:clean
```

Version 2.x requires the independent [Del001 Core](https://github.com/nmarcy-del/m2-modules-core) package (`del001/magento2-core:^1.0`). Composer resolves and installs Core automatically when a compatible version is available in the configured repositories; no separate `composer require` is needed. The enable command above enables both modules in dependency order. GD and Fileinfo must be enabled in PHP. For development candidates, use explicitly configured local path or pinned VCS repositories rather than relaxing production stability constraints. For Magento 2.4.5, stay on Color Swap 1.0.8 (`composer require del001/admin-ui-color-swap:1.0.8`). For local development, both `Del001_Core` and `Del001_AdminUiColorSwap` can also be placed in their respective `app/code/Del001` directories. Do not keep both an `app/code` copy and a Composer-installed copy: Magento must register the module only once. When migrating an existing manual installation, back up and remove its `app/code` copy before installing through Composer.

### Downgrade and removal

Back up the database first. Version 3.0.0 stores personal choices in `admin_user.del001_theme_preset`.

| Action, followed by `setup:upgrade` | Personal choices | General theme configuration |
| --- | --- | --- |
| Return to 2.0.2 code | Kept in the unused column, active again when 3.x returns | Kept |
| `module:disable Del001_AdminUiColorSwap` | **Deleted with the column**, not restored when re-enabled | Kept |

The permission rows of `Del001_AdminUiColorSwap::personal_theme` remain in `authorization_rule` in both cases and have no effect without 3.x.

## Configuration

In **Theme Studio → Palettes → Light themes → Native Extended**, select Red, Green, Blue or Orange. Only the sidebar, active navigation, flyout menu and primary buttons inherit accent colors; forms, grids, dialogs, other surfaces, login colors and native logos retain Magento defaults unless explicitly overridden. Use **Navigation** and **Controls** for custom colors. Existing explicit overrides are preserved when switching palettes; clear the overrides you no longer want to use (or use **Clear all color overrides** to start from the preset). Native Magento and existing full palettes remain separate choices.

Open **Del001 > Theme Studio**, or go to **Stores > Configuration > Del001 > AdminTheme**, at the default configuration scope. Admin theme settings are global, not per website or store view.

### Personal themes

Administrators with the **Del001 menu > Personal theme** permission can choose a palette for their own account in **Del001 > My Theme**. "Follow the general theme" is the default. A personal palette ignores the general color overrides; the sign-in page and logos remain common to everyone. If the same account is signed in elsewhere, those sessions pick up the change at their next sign-in.

### Theme Studio (React)

The native configuration form remains the only persistence mechanism. Theme Studio is the primary interface, mounted inline inside the module's native configuration page with an isolated Shadow DOM. It presents palette families and accent galleries, searchable settings by category, independent logo controls, a persistent live sample, full preview and contrast warnings. The native form is concealed only after React renders successfully. **Classic settings** reveals it without losing unsaved changes; **Return to Theme Studio** switches back. Loading or rendering failures leave classic settings available. Append `?del001_classic=1` (or `&del001_classic=1` if a query string exists) to the section URL to bypass the inline editor entirely.

Save configuration uses Magento's own Save Config button and reveals the native form before validation/submission. All server-side validation, ACL, form key and multipart upload processing remain native. No new write endpoint is introduced. Undo/redo (last 50 actions) and JSON import/export cover the palette, color overrides, sign-in title and alignment, and admin logo dimensions. Logo files stay outside the portable draft. Portable JSON version 3 includes admin logo dimensions. Versions 1 and 2 preserve the current dimensions, and version 1 preserves the current alignment. Import requires a complete versioned portable draft with known tokens and valid values; read-only values cannot be overwritten. JSON is local only and never saved automatically. Native colors and live Magento components are not certified by the sample contrast checker.

### Theme palette (2.0.0)

Choose Light themes or Dark themes, a theme family, then an accent. Ten additional families include Moonlight, Moonlight II, Amethyst, Forest Night, Obsidian, Atom Light, Nord Snow, Porcelain, Sandstone and Mint (three accents each). Core Dark also offers red, green and blue. Every individual color can override the selected palette. Enter a hexadecimal color such as `#fff` or `#ffffff`; clear a field to inherit its palette or Magento default. Switching palettes does not erase overrides.

Run the standard `bin/magento setup:upgrade` when installing or upgrading. Introduced in 2.0.0, a one-time data patch selects `Existing configuration` (`legacy`) for historical installations without an explicit V2 choice, including V1 installations which never saved their default settings. A genuinely fresh installation uses the XML default `green` (and centered sign-in title). Existing default-scope V2 presets, including Native, Legacy and deployed/locked values, are left intact; already-configured pre-release V2 installations with other V2 fields but no explicit preset also keep their implicit Green base. The patch adds at most one default-scope config entry, never deletes or rewrites historical settings, and never changes media or authentication. Saved V1 settings (custom takes priority over preset) are resolved through the unified engine until an explicit V2 theme is selected. Legacy is not a selectable family in the Studio. The historical configuration paths and defaults remain available for migration; the old theme stylesheets and configuration groups are removed. Explicitly selecting another palette stops reading the old flags and colors. Blank login colors inherit the selected explicit V2 palette, not individual admin overrides. Native, Native Extended and unmigrated V1 configurations leave sign-in colors native by default. To return to native styling, select Native Magento and clear explicit overrides, titles and logos.

### Administration and sign-in

Configure page and surface backgrounds, navigation, buttons and forms, grids (including alternate, hovered and selected rows), and dialogs. Sign-in has its own background, panel, text, inputs, buttons, links, title and logo. Sign-in branding applies to native sign-in layout screens; the title is specific to the sign-in form. Third-party admin themes may require integration.

In **Classic settings**, hover or focus **Preview** in each group, click to pin, or press Escape to close. The sign-in preview also provides an inert full-screen sample without logging out. Samples reflect unsaved values but do not reproduce every Magento component or use live customer data.

Logos accept PNG or JPEG up to 4 MiB and 2048 × 2048 pixels. In **Theme Studio → Branding → Admin logo**, set the maximum width (1–88 px) and height (1–41 px) for the sidebar logo. Both default to 32 px. Bundled and uploaded admin logos retain their aspect ratio. Native Magento logo sizing and the centered 240 × 120 px sign-in area are independent. Generated filenames are stored under `pub/media/del001/admin_branding`. Use **Delete Image** to restore the relevant fallback: bundled Del001 branding for a full V2 palette, or native Magento logos for Native, Native Extended and legacy configurations. Independent explicit branding remains possible in Native mode. New uploads are decoded and re-encoded with GD; original metadata and trailing bytes are stripped. JPEG recompression and metadata removal can affect appearance. The hosting stack must allow the required upload and multipart request sizes. Review media URL availability, image-serving configuration and CSP when using a separate media origin. Removing a configuration reference does not automatically delete the stored file. Local PNG/JPEG previews use bounded data URLs (no blob images). If the effective CSP blocks data images or the browser cannot decode the preview, the native image is shown and the original file remains subject to server validation on save. Do not weaken CSP for previews.

For restricted administrator roles, grant **Stores > Settings > Configuration > Admin Theme** and the separate **Del001 menu** permission to show the shared menu. The existing configuration ACL is unchanged; the menu permission alone never grants access to the settings. On upgrade, replace grants to the old ACL resource (`Del001_Configuration::ui_theme`) with the new resource (`Del001_AdminUiColorSwap::ui_theme`). Review role permissions after upgrading.

The module does not require native two-factor authentication to be disabled. Keep the authentication settings appropriate for your installation. Page Builder content stages and canvases are excluded from admin styling; this module is not a storefront theme.

## Technical documentation and tests

- [Architecture, rendering and theme engine](docs/theme-engine.md)
- [Compatibility, migration and qualification evidence](docs/qualification.md)
- [Release history](CHANGELOG.md)

From the module directory, with a Magento installation and its Composer development dependencies available:

```sh
MAGENTO_ROOT=/path/to/magento /path/to/magento/vendor/bin/phpunit -c phpunit.xml.dist --do-not-cache-result
```

Run the standalone engine and JavaScript regression tests:

```sh
php Test/Standalone/theme-engine.php
php Test/Standalone/legacy-migration.php
php Test/Standalone/preview-config.php
php Test/Standalone/branding-defaults.php
php Test/Standalone/logo-upload-security.php
php Test/Standalone/studio-menu.php
php Test/Standalone/admin-component-coverage.php
php Test/Standalone/translations.php
node --test Test/Js/*.test.cjs
node --experimental-strip-types --test Test/Js/studio-draft.test.mjs
```

The optional browser fixture uses Python Playwright and Chromium:

```sh
python3 Test/Browser/preview-fixture.py
TEST_STUDIO=1 TEST_INLINE_STUDIO=1 python3 Test/Browser/preview-fixture.py
TEST_INLINE_FAILURE=1 python3 Test/Browser/preview-fixture.py
TEST_STUDIO=1 TEST_INLINE_TIMEOUT=1 python3 Test/Browser/preview-fixture.py
python3 Test/Browser/admin-style-fixture.py
python3 Test/Browser/admin-component-coverage.py
```

These fixtures test synthetic markup and do not certify real Magento rendering. Use the [qualification report](docs/qualification.md) for recorded test results and the [theme engine contract](docs/theme-engine.md) for implementation details. For future changes, review palette inheritance, V1 migration, branding, native save, classic fallback, ACL, CSP, minified assets and actual Magento component states.

### Building Theme Studio (contributors only)

The built AMD asset `view/adminhtml/web/js/studio.js` ships with the module. No Node.js runtime or frontend build is required on the Magento server. When changing the Studio source, rebuild using the committed lockfile:

```sh
(cd theme-studio && npm ci && npm run build)
```

Retain the updated built bundle and lockfile in the package. Re-run the JavaScript and browser fixtures for changed frontend code.

## Looking ahead — Version 3.0

Version 3.0 could evolve Theme Studio into a more complete Magento administration theme manager. Potential improvements include:

- Saved theme profiles with creation, duplication and switching.
- Per-administrator color overrides (personal palettes are already available).
- More granular component customization.
- Administration menu and icon customization.
- Typography, spacing and compact layouts.
- Automatic light and dark mode switching.
- Enhanced accessibility controls.
- A library of community-created themes.

These ideas are exploratory and subject to change. Feedback, suggestions and contributions are welcome!

## Support

If this project saves you time, you can support its development with a coffee. Thank you!

[![Buy me a coffee](https://img.shields.io/badge/Buy_me_a_coffee-FFDD00?style=flat&logo=buymeacoffee&logoColor=black)](https://www.buymeacoffee.com/del001)

## License

[GNU General Public License v3.0 only (GPL-3.0-only)](LICENSE).

See [CHANGELOG.md](CHANGELOG.md) for release notes.
