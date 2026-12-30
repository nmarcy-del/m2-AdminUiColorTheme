# V2 theme engine — technical contract

## Current architecture (2.0.0)

The V2 module is a Magento-native administration extension, not a replacement admin application or a storefront theme. The sections below retain the development history where useful; this overview describes the final integration. See [qualification results](qualification.md) for tested behavior and evidence boundaries.

| Component | Responsibility |
| --- | --- |
| `composer.json`, `etc/module.xml` | Require `del001/magento2-core:^1.0`, Magento framework/backend/config/store/media-storage, PHP 8.1–8.5, GD and Fileinfo; load after Core and required Magento modules. |
| `Model/Theme/Catalog.php` | Fixed token paths, palettes, family and accent metadata. |
| `Model/Theme/Resolver.php` | Resolve default-scope settings, explicit V2 palettes, individual overrides and historical V1 configuration. |
| `Model/Theme/CssVariables.php`, `Stylesheet.php` | Generate scoped CSS from validated values and fixed selectors/properties. |
| `Block/Adminhtml/Branding.php`, `Preview.php`, `Model/Theme/PreviewConfig.php` | Expose resolved admin/sign-in branding and preview configuration to the existing layouts and native form. |
| `Model/Config/Backend/`, `Model/Logo.php`, `Model/LoginTitle.php` | Validate submitted settings and resolve independent branding; use native Magento configuration and media handling. |
| `theme-studio/src/studio.tsx`, `draft.ts`, `view/adminhtml/web/js/` | Inline React/TypeScript editor, portable drafts, native AMD integration, Classic fallback and local preview behavior. |
| `Plugin/Adminhtml/HeaderLogo.php`, `StudioMenu.php` | Resolve the header logo and select the native Theme Studio menu entry without replacing Magento's controller or permissions. |
| `Setup/Patch/Data/PreserveLegacyTheme.php` | Preserve V1 behavior on upgrade while retaining Green as the fresh-install default. |

### Configuration and rendering flow

1. Magento reads default-scope configuration. `Catalog` defines the accepted paths and palette values; `Resolver` chooses an explicit palette or the legacy fallback and overlays validated individual colors.
2. `CssVariables` and `Stylesheet` generate the authenticated admin and sign-in rules. Native mode without explicit overrides leaves native styling intact. Page Builder content stages and canvases are excluded.
3. Magento layout blocks and plugins render independent titles, logos and the resolved theme. Core owns the shared menu and tab; Color owns its child and its existing configuration ACL.
4. Theme Studio mounts inside the existing configuration section, using a Shadow DOM and bundled AMD asset. Changes remain local until the administrator saves via the native form. Classic settings, native validation and multipart upload remain available. No additional persistence endpoint, authentication mechanism or external runtime service is introduced.
5. After a successful Magento save, the resolved settings are used on the next render. Preview contrast checks concern illustrative samples, not every real Magento component.

### Distribution and development

The compiled `view/adminhtml/web/js/studio.js` and `theme-studio/package-lock.json` are shipped. Build from the module root with `(cd theme-studio && npm ci && npm run build)` when changing Studio source; no Node runtime is required for installation. Keep the generated AMD bundle aligned with its sources. Test the PHP engine, JS/TS drafts and browser fixtures as described in the [README](../README.md).

The normal Magento installation and upgrade process enables Core before/with Color and applies the data patch through `setup:upgrade`. Since 3.0.0, Color adds one nullable column, `admin_user.del001_theme_preset`, and one POST endpoint, `del001_theme/personal/save`, which writes only the signed-in user's allowlisted palette. At each `setup:upgrade`, `Setup/RecurringData.php` adds a refusal row for every role that has rules but neither full access nor a rule for the new permission; it never changes an existing rule. It is recurring because Magento rewrites a role's rows when it is saved: a role saved while the module is disabled or downgraded loses its rule, and a data patch would not run again. A role inserted directly in the database after the upgrade stays uncovered until the next one. Use a pre-upgrade backup to roll back; do not indiscriminately delete historical configuration or media. The separate Core menu permission is for discoverability, not a substitute for Color's native section ACL.

## Engine contract and implementation notes

The final V2 engine uses the Branding block and unified configuration. The obsolete theme block, template, preset source and per-preset CSS assets have been removed; historical configuration data and defaults remain intact.

- `Catalog` owns the fixed token names, global configuration paths and palette data. `native` has no overrides; explicit V2 palettes define every admin and sign-in color. The four historical color palettes preserve V1 roles only when resolved through the legacy configuration.
- `Resolver` takes a flat snapshot keyed by full config paths. Use only default scope when wiring the Magento adapter. Empty/invalid individual colors inherit the selected palette or leave native CSS intact. Explicit valid V2 presets ignore old V1 theme flags and color paths. Absent/empty/`legacy` preset falls back to V1 custom precedence, then known enabled preset, then native. Legacy custom colors fan out into equivalent V2 roles and use historical CSS defaults if absent or invalid. Legacy DB values remain intact. An invalid explicit preset selects native (not an arbitrary asset). Existing `admin_branding/background` remains an explicit override, even when switching presets; clear it to inherit a new palette.
- Login override paths are independent: blank values inherit the chosen explicit V2 palette, never individual admin overrides or V1 colors. Native, Native Extended and unmigrated legacy settings keep native sign-in color fallback behavior. Titles/logos remain handled by validated V2 components.
- Native Extended is a partial explicit palette family with stable `native-extended-red`, `native-extended-green`, `native-extended-blue` and `native-extended-orange` IDs. It reuses the shared environment navigation colors and supplies only the four menu roles and three primary button roles. Other admin tokens and all login tokens are unset by default. Independent persisted overrides still apply; no settings are cleared.
- `CssVariables` and `Stylesheet` emit only validated hex values and fixed rule/property names. Omitted tokens emit no declarations. One rule catalog covers every palette. Login and authenticated admin scopes are separate. The previews use the same token catalogue and resolver-provided palette bases, with separate illustrative mockup selectors in preview.css.
- The shared CSS rule catalog has been exercised in the isolated qualification described in the README; the results do not establish exhaustive component coverage. The color picker wrapper is marked `del001-color-picker` and its text inputs are excluded from generic input color rules; review native selectors, state specificity, CSS loading order, and CSP. Preserve all V1 button selectors/behavior that remain relevant. Do not claim complete dark theme coverage or visual compatibility based on pure PHP tests.

Run dependency-free checks:

```sh
php Test/Standalone/theme-engine.php
```

The same checks are callable by the Magento PHPUnit suite through `Test/Unit/Model/Theme/ThemeEngineTest.php`. The engine itself does not write configuration or modify authentication; native persistence and the migration patch are described below.

## Context previews (L04)

On the default-scope AdminTheme configuration section, authorized users get eight contextual Preview buttons. Hover or focus opens a sample; click pins it, click again or Escape closes it. Sign-in has an inert full-screen dialog. The renderer reads current form values, including unsaved picker changes. The PHP resolver supplies the legacy and preset bases; the JS resolver validates hex values and merges current overrides. Each of the 47 tokens has a CSS consumer in the sample stylesheet. Native defaults in the samples are illustrative. Mockups do not reproduce all Magento markup or selector specificity and do not load any real grid records or authentication forms.

Samples are isolated in a Shadow DOM with a same-origin static stylesheet. The preview block is limited to ui_theme/default scope and the existing ACL; no new endpoint, upload, config write or authentication operation is introduced. Saved logo URLs use validated generated filenames and media existence checks. Local PNG/JPEG previews use bounded FileReader data URLs with raster signature and decoded dimension checks. Each selected file has independent cancellable preview state; stale completions are ignored. Invalid selections fall back to the native logo; unavailable previews (read/decode errors, policy restrictions or timeout) also fall back without preventing native server validation. The original multipart file is unchanged. No blob image permission or CSP relaxation is needed; custom policies that disallow data images may still prevent a preview. The preview is not a substitute for backend validation.

```sh
php Test/Standalone/preview-config.php
node --test Test/Js/*.test.cjs
# Optional smoke test on a development machine with Python Playwright and Chromium:
python3 Test/Browser/preview-fixture.py
```

The browser fixture serves only synthetic fields on loopback and uses a minimal event/AMD adapter, not Magento's real RequireJS or jQuery. For changes to the preview, check actual Magento pages, including CSP, keyboard, color picker events, header placement, file selection and minified assets.

The existing V1 groups are hidden by removal from system.xml, not deleted from the database. The original background and logo paths stay intact. The custom or bundled admin logo defaults to 32 × 32 px. Theme Studio Branding accepts integer maxima of 1–88 px for width and 1–41 px for height. Magento’s native admin icon uses the menu’s 35 × 41 px slot styling. The separate sign-in branding uses its centered 240 × 120 px area. The configuration currently has two General appearance groups to preserve storage paths; they remain separate in L05 to avoid changing storage paths or preview bindings.

## Configuration UX (L05)

The AdminTheme section has a dedicated static navigation icon, scoped to this section rather than the shared Del001 tab. Group guidance explains unsaved previews and independent sign-in branding. Preview triggers have a visible keyboard focus indicator. The eight group IDs and existing color paths remain unchanged; seven optional color paths were added during UI polish.

## UI polish and React Studio

Atom Dark (red, green, blue, purple, orange), Nord (red, green, blue, yellow, frost), and Carbon (red, green, blue) add thirteen complete admin palettes. The palette role pairs tested in PHP reach 4.5:1; this does not certify arbitrary overrides or Magento UI. At that stage login settings remained independent; see Studio refinement below for current inheritance behavior. The new muted, heading, alternate-surface, link-hover, active-menu-text and login footer/link-hover tokens keep the previous paths intact. The first React integration was a lazy-loaded full-screen Studio. The final release uses the inline Studio described above; Classic popovers and full login preview remain available and share CSS and the PHP-provided palette contract. The Vite AMD output is local, not CDN-hosted, and built outside Magento. No new controller or persistence endpoint.


## Studio refinement

Explicit V2 palettes now provide complete admin and login bases; blank login fields inherit the palette roles, not the admin's individual overrides. The Native choice and unmigrated legacy configuration still leave unspecified colors native. Classic V1 flag resolution is preserved. Core explicit color choices use complete accessible light bases. The 10 added families provide 30 additional variants, plus two new Core Dark accents, organized by mode, family and accent using PHP catalogue metadata. Preview roots explicitly reset missing custom properties to `initial` so the saved theme cannot leak into an unsaved sample. Title alignment is a separate allowlisted config value (`left`, `center`, `right` or empty native default); it applies to the actual sign-in title, previews, history and portable JSON v2. Older JSON v1 remains importable.

Palette inspiration: [Moonlight palette](https://github.com/Moonlight-theme/Moonlight/wiki/Color-palette) and [Moonlight VS Code](https://github.com/atomiks/moonlight-vscode-theme). These are adapted Magento palettes, not official ports or imported theme files.

## Environment navigation and Magento component coverage

The persisted V2 palette IDs remain unchanged. Explicit presets use two navigation shades
per environment accent, shared across light and dark families, with white text and icons.
Menu overrides are still independent; blank values inherit the selected preset. Legacy
resolution keeps its historic values. Native Magento with no overrides emits no CSS.
The rest of the palette continues to control surfaces, links, buttons and sign-in independently.
Dashboard metrics use content text; active tab indicators and focus retain the accent.
The stylesheet maps the existing tokens to dashboard widgets, legacy and UI-component grid
controls, form headings, category trees, dropdowns and date pickers. Semantic status
colors are not globally reset. Select elements use native arrow rendering when input
background is configured. The real admin and sign-in previews remain separately scoped.

`Test/Browser/admin-style-fixture.py` checks computed styles on synthetic Magento-shaped
markup, including conflicting native colors, and does not require an HTTP server. Run
with local PHP or set `STYLE_FIXTURE` to the JSON emitted by
`php Test/Standalone/admin-style-fixture.php`. It does not replace the real Magento
visual and accessibility matrix, including extensions and actual component states.

### UI coverage hardening

The dashboard uses `dashboard-item-content` / `empty-text` and
`admin__table-primary`, while the modern grid's pagination uses a custom
`selectmenu` (not a native select). Search buttons are siblings of the search
input. Theme these structures and the mass-action dropdown, tertiary page
actions and their icons using existing neutral role pairs.

Page Builder chrome outside the canvas is handled separately: header/template
buttons and panel. All admin component selectors, including Page Builder-specific
rules, exclude `.pagebuilder-stage`, `.pagebuilder-canvas` and their descendants
using a zero-specificity `:where()` guard. The outer stage/canvas boundary
receives a non-important, zero-specificity native admin text-color fallback for
inherited text, not a new canvas background; explicit native or authored colors
remain authoritative. Floating content-type options, toolbars, HTML-code
placeholders, viewport icons and the sandboxed iframe retain native styling.
This is not a storefront theme or a replacement for testing the actual installed
Page Builder version.

`Test/Browser/admin-style-fixture.py` covers the additional upstream-shaped
markup, pseudo-elements, native reset, login isolation and representative
storefront content preservation. It is a synthetic cascade regression test,
not an authenticated Magento browser test.

### Actual admin DOM follow-up

Magento 2.4.9 lab markup shows a `search-global-label` pseudo-icon, `selectmenu`
controls outside the assumed grid header, row `action-menu` links,
`additional-cache-management` controls and `tr.data-grid-filters[data-role="filter-form"]`
with `td` cells. These structures have explicit existing-token mappings; the
storefront-stage exclusion and native/legacy behavior are preserved. The browser
fixture includes sanitized versions of these fragments, without admin action URLs,
and checks calculated colors, menu hover and native reset. This is a structural
regression test, not a live Magento cascade inspection.

### Layout polish and native Page Builder canvas

The grid toolbar's structural rows (including the negative-margin `row-gutter`)
and action wrapper are transparent when the grid filter surface is themed. The
header uses the page surface; actual filter controls retain their role colors.
Native grid columns, widths, sticky positioning and gutters are unchanged.
The selectmenu toggle's painted pseudo-element uses the secondary button
background and no native gradient. Dashboard cards and totals use 12px/16px
inner spacing when a surface color is configured; titles and empty states use
smaller spacing. Nested empty states do not receive a second horizontal padding.
The native theme without overrides emits no layout rules.

The browser fixture tests padding, transparent gutter rows, toggle pseudo-element
and unchanged native canvas properties (both stage-nested and standalone canvas
markup). No real Magento layout or browser compatibility claims are implied.

### Installation and bundled branding defaults

Fresh installs use the existing `green` preset ID (Core Light / Green) and `center` sign-in title alignment through `etc/config.xml`. Explicit persisted V2 presets and title alignment still override these defaults. Empty alignment explicitly requests Magento's native left alignment. No title text is injected by default.

The supplied Del001 icon is converted from ICO to a 128 px PNG with alpha; the supplied light Del001 wordmark PNG is included unchanged. Both assets ship in the module under `view/adminhtml/web/images/default/`. The uploaded and validated media logo for each context wins independently. With no usable uploaded logo, explicit V2 palettes use their corresponding bundled asset; Native Magento, Native Extended and legacy keep the native logo. Resetting an uploaded logo restores the relevant fallback, including unsaved palette changes in the preview. Native Magento does not erase explicitly configured independent branding.

Upgrade note (L09 supersedes the earlier manual migration): standard `setup:upgrade` applies `Setup/Patch/Data/PreserveLegacyTheme` once via Magento's patch history. Remove the legacy `setup_version` attribute from the module declaration so Magento does not assign a fresh legacy registry version before executing the patch. Existing `setup_module` registrations from V1 and explicit legacy settings (including deployed/locked configuration) are historical evidence. The patch examines only default scope, never reads merged XML defaults as evidence, and inserts `ui_theme/theme/preset=legacy` only when historical evidence is present and there is no explicit V2 preset or other configured V2 field. The latter rule deliberately preserves pre-release V2 implicit Green; in the ambiguous mixed case administrators can explicitly choose Legacy in Classic settings. It preserves even NULL, empty and invalid preset rows rather than guessing the intended value. Magento's deployed SettingChecker protects file/environment configuration. The database unique key protects the preset from replacement on a duplicate insert. No existing row values, legacy flags/colors, overrides, media, schema or auth settings are changed. A fresh install with no historical evidence keeps XML Green. Existing configuration is shown through the same resolver in Studio and Classic settings, retaining legacy color precedence and historical palette roles; this is not a pixel-identical recreation of V1 CSS. The patch is intentionally non-revertable: rollback uses a pre-upgrade backup or removes only a specifically verified, still-unchanged patch-created preset row, never all `ui_theme` data. The standard install/upgrade and patch history were exercised in the isolated L10 qualification; for future changes validate them on isolated real Magento instances. Do not run global setup:upgrade on a lab with unrelated pending destructive schema changes.

### Logo upload security

New custom PNG/JPEG uploads must be genuine PHP multipart uploads. The backend
checks the native Magento size limit, then independently bounds the input to
4 MiB and 2048 pixels per side before decoding with GD. Fileinfo and the raster
header must agree. The module re-encodes the decoded image in its original
format (PNG with alpha, JPEG quality 90), strips the original metadata and
trailing bytes, and rejects an output exceeding 4 MiB. Only the processed bytes
are passed to the native Magento uploader, under a generated filename.

The effective upload limit can also be constrained by the hosting stack. Allow
at least 4 MiB per file in PHP, and enough request capacity in PHP and the web
server for both logos (8 MiB plus form/multipart overhead; e.g. 16 MiB). The
module does not change host or server settings.

GD and Fileinfo are required PHP extensions. JPEG recompression and removal of
metadata (including EXIF orientation and color profiles) may affect appearance;
rotate the source image beforehand if necessary. Existing stored logos and
bundled defaults are not rewritten. An existing logo is not certified by the
new upload validation; replace it through the native form if provenance is
uncertain. Continue to serve media as non-executable files and keep the Magento
and image libraries patched. The module does not change authentication or CSP.

Run `php Test/Standalone/logo-upload-security.php` with GD and Fileinfo enabled.
A skipped/blocked decoder test is not a passing security validation. The real
Magento multipart upload, ACL and CSRF cases must also be qualified in the lab.

## Theme Studio polish (L08-UX)

The inline Studio keeps the existing React/TypeScript bundle and the native
Magento form. Its compact editor layout and responsive navigation are scoped
inside the Studio shadow root. CSS custom properties with the
`--del001-studio-` prefix are derived from the saved effective admin palette
or the newly selected preset base; pending individual overrides continue to
update the isolated samples only. Returning to the saved preset restores the
saved effective chrome. Native and partial legacy palettes have neutral
fallback roles. Text/foreground pairs are made readable in the editor without
changing the resolver, the palette catalog, or the values saved by Magento.
The font stack prefers a locally installed IBM Plex Sans and uses a system
fallback otherwise. No external font requests or font files are introduced.

The early, non-AMD boot guard is enabled only when the server renders the
inline marker (authorized default-scope Theme Studio, not Classic). The
original form is masked visually until the React mount reports readiness; the
normal display transition is 240 ms and respects reduced motion. A failed or
missing asset, a 12-second startup watchdog or unavailable JavaScript leaves
the native form usable. After a timeout, a late Studio takes over only if the
native form has not been used; otherwise it offers Return to Theme Studio.
"Used" means a pointer, key, `input` or `change` event inside the form since the
timeout, or focus still inside it when the Studio is ready. The listeners exist
only between the timeout and the first use or the end of the start. Values set
by Magento components through jQuery `trigger()` send no native event, so they
do not block the Studio; they are not lost either, because the Studio reads the
current native fields when it opens.
The branded overlay observes native `formdata` during a Studio-initiated save;
it does not submit, serialize or rewrite the form itself. Native validation
refusals show Classic settings. A 20-second save watchdog and back/forward
cache restoration release the overlay without claiming a successful write.
The Magento success/error messages remain authoritative. Verify these hooks
with real Magento, including canceled submissions, minification and CSP.

### Braintree script left out of the Studio section

`PayPal_Braintree::js/system.js`, bundled with Magento, is added by the
Braintree module to every configuration section. It calls `Array.each`, a
Prototype method, without declaring Prototype as a dependency. When it runs
before Prototype is loaded, the exception aborts RequireJS and no component of
the page starts, Theme Studio included. This is a load-order race, which is why
reloading the page often hid it.

`Plugin/Adminhtml/StudioMenu.php` removes this asset only when the section is
`ui_theme`: that section has no payment field, so the script has no use there.
The Braintree settings and all other sections keep it.

Reassess the workaround when Magento or Braintree is updated. It can go when,
on every supported version, the script is no longer added to all sections, or
it declares Prototype (`prototype`) as a dependency or stops using it. To check,
disable the removal and open the Studio repeatedly with a cold browser cache:
no `each is not a function` error may appear. If the asset is renamed, the
removal silently stops working and the same error returns.

The footer credit is rendered after the backend copyright block when a
non-Native resolved palette or an active legacy custom theme is present.
Native (including independent overrides), disabled/invalid legacy selection,
and storefront do not display the credit. The credit also appears in the
native login footer when the resolved theme is active. The native legal text
is not replaced. For future changes, check stock backend footer layout and the credit predicate
on the relevant supported Magento releases.

Additional fixture runs (requires Chromium and Python Playwright):

```sh
TEST_STUDIO=1 TEST_INLINE_STUDIO=1 python3 Test/Browser/preview-fixture.py
TEST_INLINE_FAILURE=1 python3 Test/Browser/preview-fixture.py
TEST_STUDIO=1 TEST_INLINE_TIMEOUT=1 python3 Test/Browser/preview-fixture.py
```

The fixtures are synthetic, not Magento integration or security tests. For
changes to these features, review real multipart validation, ACL, CSRF, CSP and
frontend isolation. See the [qualification report](qualification.md) for the completed qualification scope.


## Shared Del001 Core integration

The independent `del001/magento2-core:^1.0` package owns the menu parent
`Del001_Core::del001` and the `del001` configuration tab (sort order 1000).
Theme Studio is a child of that menu. A narrow after-plugin selects the child
in the native menu for authorized default-scope configuration pages; the
original result, page title and breadcrumbs are not replaced. Its route, persisted paths, controller ACL,
form key and native multipart save are unchanged. For restricted roles, the
separate Core menu permission controls discoverability only. The existing
configuration ACL stays where it was. The Studio loader is placed before
the native form in the content container, not over the viewport. The native
menu, config sidebar, page header and footer remain available. The same
conditional credit is moved into the stock login footer after copyright;
Native mode remains uncredited. The combined native runtime qualification is
recorded in the README. The ACL review and isolated tests do not establish every
restricted-role HTTP scenario; stable package distribution is a separate check.
