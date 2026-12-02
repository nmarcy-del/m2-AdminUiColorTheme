# Changelog

## [2.0.0]

### Added

- Unified theme engine with native styling, light and dark palette families and multiple accents, plus a compatibility resolver for saved V1 settings.
- Inline React/TypeScript Theme Studio with palette galleries, searchable settings, live and full previews, contrast warnings, undo/redo and portable JSON import/export.
- Shared Del001 Core menu and configuration tab (`del001/magento2-core:^1.0`); retain independent configuration ACL and native Magento save.
- Classic settings fallback and explicit Classic mode for the native configuration form.
- Expanded administration component coverage, including grids, dialogs, dashboard widgets and Page Builder chrome while excluding content stages and canvases.
- Individual admin and independent sign-in color controls, covering navigation, surfaces, forms, grids and dialogs.
- Independent sign-in title and alignment, admin and sign-in logos with display size caps and bundled branding fallbacks for explicit V2 palettes.
- Contextual previews of unsaved settings, including an inert full-screen sign-in preview.
- Configuration navigation icon and updated field guidance.
- Retire the previous theme renderer and per-preset CSS files; preserve historical configuration data.
- Validated PNG/JPEG uploads with generated filenames, raster decoding and re-encoding to remove original metadata and trailing bytes, a 4 MiB input and output limit and a 2048 × 2048 dimension limit.
- Unit and standalone tests for branding, title, logo security, menu and migration contracts; JavaScript and synthetic browser regression fixtures.

### Fixed

- Keep Theme Studio palette families and Unicode title validation working when Magento Prototype.js overrides native `Array.from`, without changing global JavaScript functions.
- Preserve V1 theme selection and defaults during standard Magento upgrades with an idempotent data patch; keep fresh installs Green and never overwrite existing V2 choices.
- Use bounded PNG/JPEG data URLs for local logo previews without widening Magento CSP; distinguish unavailable previews from known invalid selections.

### Compatibility

- Retain version 1.0.8 fixes, existing configuration paths and GPL-3.0-only Composer metadata.
- Require Del001 Core 1.x, Magento MediaStorage, GD and Fileinfo.
- Isolated native runtime qualification passed on Magento 2.4.6 / PHP 8.1 and 8.2, 2.4.7 / PHP 8.3, 2.4.8 / PHP 8.4, and 2.4.9 / PHP 8.5. Authenticated browser recipes also passed on all five profiles. The L10 PHPUnit suite recorded 18 tests and 5,682 assertions per PHP 8.2–8.5 profile; PHP 8.1 was qualified natively via app/code. See [qualification details](docs/qualification.md) for package, migration and security scope.
- Magento 2.4.5 remains on the 1.x series.

### Upgrade notes

Use `composer require del001/admin-ui-color-swap:^2.0` once the stable packages are available. Core is resolved automatically; enable both modules and follow the standard Magento upgrade/deployment process in the README. Back up the database and media before upgrading. Existing V1 configuration is preserved by the migration; fresh installations default to Green. Review the separate Del001 menu permission for restricted roles.

## [1.0.8] - 2026-11-24

### Fixed

- Restore color picker initialization and color previews when
  enabling custom themes without reloading the configuration page.
- Prevent color picker interactions with disabled or read-only fields.
- Preserve the security and compatibility improvements of version 1.0.7.

## [1.0.7] - 2026-11-24

Maintenance and compatibility release. Existing V1 features are retained; V2 features are not included.

### Security and configuration

- Validate custom hexadecimal colors on save and before rendering CSS variables; empty fields use stylesheet defaults.
- Restrict preset stylesheet selection to the four known presets.
- Replace inline color-picker JavaScript with a Magento `data-mage-init` component.
- Render custom CSS through Magento's secure renderer rather than injecting configuration values into JavaScript.
- Define a dedicated ACL resource for admin theme configuration and restrict configuration to the global scope. Restricted administrator roles may require their grants to be updated.

### Stability and compatibility

- Resolve stylesheets through Magento's static asset URL mechanism instead of probing CSS and minified CSS with JavaScript HEAD requests.
- Preserve custom-theme precedence over presets and avoid overriding Magento page layouts.
- Correct module dependency sequencing and declare required Magento packages in Composer.
- Qualify Magento Open Source 2.4.5 to 2.4.9 with PHP 8.1 to 8.5 on the tested combinations.
- Align Composer license metadata with GPL-3.0-only and use Git tags for package versions.
- Update unit tests and their bootstrap; eight tests and 16 assertions passed on each of the five tested Magento/PHP environments.

### Upgrade notes

Use `composer require del001/admin-ui-color-swap:1.0.7` and follow the deployment instructions in the README. Review the new ACL resource and avoid duplicate manual and Composer installations.
