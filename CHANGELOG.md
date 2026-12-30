# Changelog

## [3.0.0] - Unreleased

### Added

- Personal themes: under **Del001 > My Theme**, each administrator can pick one of the existing palettes or follow the general theme (default). A personal palette replaces the general palette and its color overrides for that account only; sign-in page and logos stay global.
- New ACL resource **Del001 menu > Personal theme** (`Del001_AdminUiColorSwap::personal_theme`). Full-access roles have it; grant it to restricted roles as needed. Without it, the general theme applies. Each `setup:upgrade` stores an explicit refusal for roles without full access that have no decision yet: they could otherwise inherit access from the Del001 menu. Explicit decisions are never changed.
- Theme Studio reminds administrators using a personal theme that they are editing the general one.
- French translation of the module, including Theme Studio. Common labels already provided by Magento (Save, Cancel, Dashboard…) follow the installed language pack. Magento translations are global: nine short labels shared with it (such as Default, Preview, Left or Blue) also appear in French on a few native screens when no language pack translates them. Other languages can be added with a translation file for the same phrases.

### Changed

- `setup:upgrade` adds a nullable `del001_theme_preset` column to `admin_user`. New dependency on `magento/module-user`. Existing configuration, accounts and permissions are not modified.
- Disabling the module and then running `setup:upgrade` removes that column and every personal choice. See **Downgrade and removal** in the README.

### Fixed

- Theme Studio intermittently failing to start until the page was reloaded. The bundled Braintree script `PayPal_Braintree::js/system.js`, added to every configuration section, uses Prototype without waiting for it; when it ran first, RequireJS stopped and no component of the page started. It is now left out of the Theme Studio section, where it has no use. Other configuration sections are unchanged.
- Theme Studio also no longer gives up on a slow first load (static files not generated yet, cold caches). After 12 seconds the Classic form is revealed as before, but a Studio that finishes loading later now takes over, unless the form is already in use (pointer, keyboard, any field edit, or focus still inside it); "Return to Theme Studio" is offered in that case. Genuine loading failures still keep Classic settings.
- Unreadable or faint text with dark palettes, present since 2.x: notification messages and dates, date picker, selected or hovered category, grid **Columns** panel header, "permission needed" page title, grid row and inline actions, links in dialogs, Advanced Reporting button, and calendar and dialog close icons. They now use the palette colors. Links and link-style buttons inside message banners, whose background stays light, keep their native color, including in dialogs and on the sign-in page. Native Magento is unchanged; so is Native Extended without color overrides.

## [2.0.2]

### Added

- Native Extended theme family with Red, Green, Blue and Orange environment accents. Color the sidebar, active navigation, flyout and primary buttons while retaining native Magento defaults for the rest of the interface and sign-in. Independent color and branding overrides remain available.

### Fixed

- Restore visible selected options in native Magento administration multiselects, including after focus is lost. Selected options reuse the existing grid selection background and text colors; unselected options retain the input colors. Native styling remains unchanged without theme overrides.
- Add regression coverage for live selection changes, disabled multiselects, single selects, custom colors and Page Builder isolation.

## [2.0.1]

### Added

- Theme Studio Branding can limit the sidebar logo to a width of 1–88 px and a height of 1–41 px. Both default to 32 px.
- The live preview, undo/redo and portable theme JSON include these limits.

### Fixed

Admin components left with native light colours under dark palettes (selectors added to the existing tokens, no new setting):

- UI-01 Customer View: white panel, alternate rows, section titles and billing address.
- UI-02 Tertiary page actions (Back, Delete...) and disabled secondary buttons.
- UI-03 / UI-06 Field prefixes and suffixes (currency, weight), including the old-style addons.
- UI-04 Store Scope help icon and split button toggles.
- UI-05 Product title of the sticky header.
- UI-07 Category selector: tags, toggle box and arrow, New Category button.
- UI-08 Sticky grid header: toolbar and filter strip.
- UI-09 / UI-11 Invoice and shipment views: section titles, information tables and alternate rows.
- UI-10 Invoice totals: subtotal, shipping and Grand Total.
- UI-12 Shipping and Tracking table: background, headings, data and delete icon.
- UI-13 Dynamic rows tables (e.g. Responsive Items): background, add and delete actions.
- UI-14 Rule conditions builder: background, texts and operators.
- UI-15 Active item of widget-based side navigation (e.g. Integration Info).
- UI-16 Legends of old-style forms (e.g. the General panel of integrations).
- Page action buttons drawn as "quaternary" by Magento (`action- scalable`, e.g. Login as Customer, Reset Password, Create Order): text colour.
- Resource trees of integrations and user roles: label, node texts, hover and selection; jsTree icons inverted on dark surfaces only.
- Resource labels and nodes keep the content color even when Magento renders them as links inside the page content.
- Sticky grid side caps.
- The existing account and pagination dropdown arrows retain the palette's secondary button color.
- Icon buttons of legacy grids (e.g. Edit and Remove of the integrations grid).
- First column of primary tables (shipment, invoice, order items) no longer flush left on themed rows.
- Padding of the order, invoice and shipment section cards, Customer View and old-form fieldsets now that they are themed surfaces.

Regression checks include `php Test/Standalone/admin-component-coverage.php` and
`python3 Test/Browser/admin-component-coverage.py`.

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
