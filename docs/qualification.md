# Admin UI Color Swap - qualification report

## Version 3.0.0 - final qualification

Run on 2026-12-30 by the development agent on disposable, fresh Magento Open Source installations. The maintainer then completed user acceptance, and the final code review of `baf18a7` was favorable with no blocking finding.

| Magento Open Source | PHP | Composer: new, from 1.0.8, from 2.0.2 | PHPUnit | DI, static content (en_US, fr_FR), production mode | Browser acceptance |
| --- | --- | --- | --- | --- | --- |
| 2.4.6 | 8.1.34 | Pass | 26 tests, 5,921 assertions | Pass | Smoke |
| 2.4.6 | 8.2.35 | Pass | 26 tests, 5,921 assertions | Pass | Reduced |
| 2.4.7 | 8.3.36 | Pass | 26 tests, 5,921 assertions | Pass | Reduced |
| 2.4.8 | 8.4.27 | Pass | 26 tests, 5,921 assertions | Pass | Full |
| 2.4.9 | 8.5.12 | Pass | 26 tests, 5,921 assertions | Pass | Full |

- **Protections:** Google 2FA, URL secret keys and an enforced admin CSP, with no added source, were active during the browser scenarios.
- **Composer:** the module was required at commit `142e40f` from its Git repository, with full dependency resolution; Magento packages came from the public Mage-OS mirror. Each `setup:upgrade` ran twice and the second run changed nothing. V1 colors, V2 overrides and the sign-in title were kept, and third-party packages were unchanged. The stable package from Packagist was not part of these runs.
- **Later change:** the dark-palette readability fix (`Model/Theme/Stylesheet.php`) came after the Composer runs. It was copied into all five installations, where PHPUnit and the dark-palette scans were run again.
- **Final differential check (`8c2b70d`):** the message-link fixes and the French translation, added after these runs, were replayed on disposable copies of Magento 2.4.6 (PHP 8.1 and 8.2), 2.4.7 (PHP 8.3) and 2.4.9 (PHP 8.5): PHPUnit, standalone tests, DI compilation, en_US and fr_FR static content in production mode. The generated French JavaScript dictionary holds all 104 expected Studio phrases; the English one is empty and no English phrase changes. With the Dark palette, links and link-style buttons in messages measured 3.04:1 (red banner) to 4.07:1 (yellow banner), at rest and hovered, in a page, a real Magento dialog and the sign-in page; the test messages were inserted by script. PHP 8.1 had no browser run. The full matrix was not replayed.
- **Translation overlap:** nine short labels (Appearance, Blue, Center, Dark, Default, Left, Light, Preview, Right) also exist in native Magento screens, with the same meaning. Without a French language pack they appear in French there; an installed pack takes precedence, checked with a test pack on the three versions.
- **Browser:** Chromium, driven by scripts on the real administration. Full acceptance covers Theme Studio (start, late start, failure, palettes, history, search, JSON, save, Classic round trip), personal themes with several accounts, four permission profiles with direct routes, branding, and fourteen native screens plus open menus, panels, dialogs and date picker with light, dark, Native and Native Extended palettes at 1280, 1440 and 1920 px. No visible text attributable to the module remained below a 3:1 contrast on these screens; this is not a WCAG certification.
- **Reduced and smoke levels:** reduced covers sign-in, Theme Studio start and save, personal themes, branding and the fourteen screens with the Dark palette. Smoke covers sign-in, Theme Studio start, opening My Theme and the same fourteen screens.
- **Constraints:** the declared range accepts every published 2.4.6, 2.4.7, 2.4.8 and 2.4.9 release and excludes 2.4.5 and earlier. Only the five combinations above were run.
- **Known limits:** the module is translated into French only; labels it shares with Magento need the matching Magento language pack. A custom sign-in title replaces the native one shortly after the page appears. After a permission is removed, Magento's cached menu can still show **My Theme** until the cache is refreshed; opening it is refused.
- **Not covered:** other Magento patch levels, third-party admin themes and extensions, browsers other than Chromium.

### Earlier pre-review checks

These ran on copies of the four labs, with 2.0.2 and 3.0.0 copied into place, admin 2FA and URL secret keys disabled.

| Magento Open Source | PHP | 2.0.2 to 3.0.0 upgrade, run twice | PHPUnit | DI and static content | Authenticated browser scenario |
| --- | --- | --- | --- | --- | --- |
| 2.4.6 | 8.2.35 | Pass | 26 tests, 5,921 assertions | Pass | 25/25 |
| 2.4.7 | 8.3.36 | Pass | 26 tests, 5,921 assertions | Pass | 25/25 |
| 2.4.8 | 8.4.27 | Pass | 26 tests, 5,921 assertions | Pass | 25/25 |
| 2.4.9 | 8.5.12 | Pass | 26 tests, 5,921 assertions | Pass | 25/25 |

- **Real Magento:** the upgrade kept configuration, accounts and existing permission rows identical; the second run changed nothing. The browser scenario used two full-access and two restricted accounts: general theme by default, isolation between accounts, forged user identifiers, invalid palettes, missing or wrong form key, GET on the save route, sign-out and sign-in, return to the general theme, menu and server-side ACL, and six consecutive Theme Studio starts. Removing the permission and editing the account through the native user form were checked separately on each version.
- **Roles, real Magento, each version:** eleven roles were checked through real sign-ins (page, save request and stored result): full access, every resource ticked one by one, Del001 menu only, no menu, existing explicit refusal, existing explicit grant, allow-only rows inserted by a script, role created, granted then revoked in the role editor after the upgrade, role saved while the module was disabled, and an unrelated role saved in between. The first 3.0.0 candidate failed two of them: allow-only roles on all versions, and roles saved while the module was disabled on 2.4.6 and 2.4.7. All pass since the refusal became a recurring setup step.
- **Late Studio start, real Magento, each version:** with the Studio bundle held back past the 12-second limit, the Studio replaces an untouched form only; pointer, keyboard, `input`, `change` and focus each keep the form, values are preserved, and Return to Theme Studio works.
- **Removal, real Magento, each version:** return to 2.0.2 keeps personal choices; disabling then `setup:upgrade` deletes them, and re-enabling does not restore them. General configuration is kept in both cases.
- **Simulated:** the browser fixtures under `Test/Browser` (11 scenarios, all passing) use synthetic markup, not Magento.

## Version 2.0.1 - final native qualification

The final 2.0.1 candidate was qualified and visually accepted on 2026-12-11. It includes corrections to administration component styling and configurable maximum width and height for the sidebar logo.

### Qualified candidate

- Native qualification run: `f78aa3513cb3`.
- Qualified functional delivery commit: `79ac7f0763d7565d55583817b113725500877d19`.
- SHA-256 of the approved 96-file candidate archive, before the documentation-only follow-up: `bc160de7b37bfe4cf2422061069fff80e59e25ac4dda7b7cc14c2154420105c0`.
- Git review: `7b733f0a6513`; the workshop verified that the reviewed Git tree matched the approved archive.

### Native compatibility matrix

| Magento Open Source | PHP series | Declared native recipes |
| --- | --- | --- |
| 2.4.6 | 8.1 | 11/11 Pass |
| 2.4.6 | 8.2 | 11/11 Pass |
| 2.4.7 | 8.3 | 11/11 Pass |
| 2.4.8 | 8.4 | 11/11 Pass |
| 2.4.9 | 8.5 | 11/11 Pass |

The workshop reported PASS on all five profiles (55 recipe executions in total, not 55 distinct test cases). The maintainer completed manual visual acceptance on Magento 2.4.9, including the corrected administration components and the new sidebar logo dimension controls. See [CHANGELOG.md](../CHANGELOG.md) for the functional changes.

### Scope and limitations

These results refer to the exact frozen functional candidate identified above. They do not establish a new Composer distribution qualification for the final archive, exhaustive restricted-role coverage, or compatibility with every Magento patch level or extension combination. The previous 2.0.0 results below are retained as historical evidence and are not presented as newly executed 2.0.1 checks. The existing security, authentication, dependency and deployment caveats continue to apply. Private test logs, fixtures and credentials are not included in the distribution.

Documentation-only changes following the qualified delivery do not change its executable sources. The archive checksum above identifies the approved pre-documentation candidate, not any archive regenerated after this documentation update.

## Historical qualification - version 2.0.0

This report consolidates the L08 security review, L09 migration, L10 compatibility, L11 rollback and the subsequent Codex Dev native/browser pilot, completed through 2026-12-01. It records the accepted release scope rather than a new test plan.

### Qualified source

- Color Swap functional candidate Git tree: `d4b6054d632244ce42fff74b0280db23d19b21f5`.
- Del001 Core functional candidate Git tree: `4a89a26e1129ce1cfdf804e35be3467b02d74d40`.
- Built Theme Studio AMD asset SHA-256: `848cea9805c278298c8bd866a45db38588a586c16881bf6af4065f6d04928d23`.

The final compatibility pilot used the frozen module sources. Earlier migration and rollback evidence on Magento 2.4.6 / PHP 8.2 predates the final frontend-only Prototype.js compatibility correction; subsequent package, frontend and native checks covered the final candidate. Release documentation and sponsorship changes do not modify these executable sources or package requirements. Historical private logs and test accounts are not distributed.

### Compatibility matrix

| Magento Open Source | PHP | PHPUnit in L10 | Native runtime | Authenticated browser recipe | Module installation scope |
| --- | --- | --- | --- | --- | --- | --- |
| 2.4.6 | 8.1.34 | Not established for full suite | Pass | Pass | app/code |
| 2.4.6 | 8.2.35 | 9.6.39: 18 tests, 5,682 assertions | Pass | Pass | Local Composer path packages |
| 2.4.7 | 8.3.36 | 9.6.39: 18 tests, 5,682 assertions | Pass | Pass | Local Composer path packages |
| 2.4.8 | 8.4.27 | 10.5.67: 18 tests, 5,682 assertions | Pass | Pass | Local Composer path packages |
| 2.4.9 | 8.5.12 | 12.5.45: 18 tests, 5,682 assertions | Pass | Pass | Local Composer path packages |

All recorded L10 PHPUnit runs above passed. Counts describe the suite on each profile, not additional independent tests summed across versions. The 2.4.6 / PHP 8.2 result combines L10 tests before the final frontend delta and subsequent checks of that delta. The PHP 8.1 standalone checks passed, and a separate compatible Magento 2.4.6 Composer baseline was prepared without ignoring PHP constraints. The real PHP 8.1 pilot then passed with both Del001 modules registered via app/code; no full PHPUnit result or Composer installation of Color as a package on PHP 8.1 is claimed here. Core alone was also installed through GitHub VCS on PHP 8.1 and 8.5 during L12; this does not establish combined stable-package installation from Packagist.

Magento 2.4.5 remains supported by Color Swap 1.x, not V2. The matrix lists tested combinations, not all Magento patch versions or all combinations of PHP, database, search and third-party extensions.

### Automated and native checks

Recorded L10 checks include:

- PHP/PHTML lint, platform requirements and module discovery.
- Theme engine: 15 tests, 5,424 assertions; 53 internal palette choices (including Native and legacy), preview consistency and branding checks (124 checks).
- Migration: 31 isolated cases; menu visibility and selection: 13 isolated Core checks and 10 isolated Color checks.
- Logo validation: 27 GD-based checks, including raster validation/re-encoding; these are not all real HTTP uploads.
- PHPUnit as listed in the matrix, JS/TS regression tests and synthetic Chromium fixtures for the engine, preview, Studio, component styling and Prototype.js compatibility.
- Real Magento setup/upgrade, DI compilation, static content deployment, database status, OpenSearch readiness and HTTP asset checks in isolated labs. Package inventories and source/bundle integrity were checked; unrelated package versions were preserved during the targeted module installation runs.

The fixtures exercise controlled markup or test doubles. They complement, but do not replace, native Magento and browser recipes. The 5,424 engine assertions and other isolated checks are not added to the PHPUnit assertion count as unique assertions.

### Authenticated browser qualification

The final Codex Dev pilot ran native checks and reported successful authenticated Chromium recipes for all five profiles. It checked the native admin login, Core menu and Theme Studio, configuration save/reload, independent branding and restoration of test configuration/media. Detailed reports were reviewed from the lab runs; raw private traces are not included. Manual UI acceptance on 2.4.7–2.4.9 was reported by the maintainer, while manual coverage on 2.4.6 / PHP 8.2 was partial and supplemented by the later automated recipe.

On both 2.4.6 profiles, the reports record two sequential authenticated browser passes, Native/Green selection, Classic/Studio switching, literal title, PNG/JPEG save and reset, restoration of the original test settings and post-upgrade login. Versioned static assets were checked with HTTP status, MIME type and file hashes. PHP 8.1 used an independent dependency set and preserved the original baseline; it is a native compatibility result, not just a declared PHP constraint.

The pilot included a second authenticated smoke check after upgrade on 2.4.6 (both PHP versions), 2.4.7 and 2.4.8. On 2.4.9 the authenticated recipe preceded upgrade and the post-upgrade smoke was native/HTTP rather than a second authenticated browser run. Browser observations were under the lab's CSP configuration (report-only); they do not establish exhaustive enforced-CSP or third-party theme compatibility.

### Installation, upgrade and rollback

- L09 preserves historical V1 configurations through the idempotent `PreserveLegacyTheme` patch. Fresh installations use Green and centered title alignment; explicit V2 and deployed values are retained.
- On Magento 2.4.6 / PHP 8.2, migration scenarios and backup-based rollback were exercised in isolated databases, including Core alone and combined installation. The final frontend-only delta was subsequently qualified without unnecessarily repeating the database scenarios.
- Magento 2.4.7 and 2.4.8 exercised historical preset migration and a second upgrade for idempotence. Magento 2.4.9 exercised preservation of existing V2 configuration and media with a second upgrade.
- The later native pilot exercised clean installation, configuration restoration and an upgrade cycle on all five profiles. This is distinct from a historical V1 migration on every profile.

Back up the database, media, code and Composer state before upgrading. Restore from a consistent pre-upgrade backup for rollback. Do not remove Core while an enabled extension depends on it.

### Security and integration scope

The security review was accepted on code review and targeted tests. Menu/ACL behavior was reviewed with 23 isolated checks across Core and Color; real restricted-role HTTP permutations were not exhaustively executed. CSRF and frontend isolation were reviewed against Magento's native configuration route and form handling. Real positive PNG/JPEG uploads were exercised during browser qualification, and GD-based tests cover additional invalid inputs. The module uses native authorization and persistence and does not relax CSP; custom media origins and policies still need deployment-specific checks.

The isolated environments disabled native admin two-factor authentication for automation. That is not a requirement of this module. Historical dependencies include known advisories and abandoned packages; the PHP 8.1 baseline in particular was accepted for isolated testing only. The results do not certify the security of a production Magento installation, an exhaustive restricted-role or multi-consumer matrix, every extension combination, or stable-tag distribution. Use maintained and patched dependencies and keep the authentication protections required by your installation.

For maintenance, see the [technical contract](theme-engine.md) and test commands in the [README](../README.md). The release scope described here is based on existing evidence; a future code change should be qualified against the relevant affected behavior.
