# Admin UI Color Swap 2.0.0 — qualification report

This report consolidates the L08 security review, L09 migration, L10 compatibility, L11 rollback and the subsequent Codex Dev native/browser pilot, completed through 2026-12-01. It records the accepted release scope rather than a new test plan.

## Qualified source

- Color Swap functional candidate Git tree: `d4b6054d632244ce42fff74b0280db23d19b21f5`.
- Del001 Core functional candidate Git tree: `4a89a26e1129ce1cfdf804e35be3467b02d74d40`.
- Built Theme Studio AMD asset SHA-256: `848cea9805c278298c8bd866a45db38588a586c16881bf6af4065f6d04928d23`.

The final compatibility pilot used the frozen module sources. Earlier migration and rollback evidence on Magento 2.4.6 / PHP 8.2 predates the final frontend-only Prototype.js compatibility correction; subsequent package, frontend and native checks covered the final candidate. Release documentation and sponsorship changes do not modify these executable sources or package requirements. Historical private logs and test accounts are not distributed.

## Compatibility matrix

| Magento Open Source | PHP | PHPUnit in L10 | Native runtime | Authenticated browser recipe | Module installation scope |
| --- | --- | --- | --- | --- | --- | --- |
| 2.4.6 | 8.1.34 | Not established for full suite | Pass | Pass | app/code |
| 2.4.6 | 8.2.35 | 9.6.39: 18 tests, 5,682 assertions | Pass | Pass | Local Composer path packages |
| 2.4.7 | 8.3.36 | 9.6.39: 18 tests, 5,682 assertions | Pass | Pass | Local Composer path packages |
| 2.4.8 | 8.4.27 | 10.5.67: 18 tests, 5,682 assertions | Pass | Pass | Local Composer path packages |
| 2.4.9 | 8.5.12 | 12.5.45: 18 tests, 5,682 assertions | Pass | Pass | Local Composer path packages |

All recorded L10 PHPUnit runs above passed. Counts describe the suite on each profile, not additional independent tests summed across versions. The 2.4.6 / PHP 8.2 result combines L10 tests before the final frontend delta and subsequent checks of that delta. The PHP 8.1 standalone checks passed, and a separate compatible Magento 2.4.6 Composer baseline was prepared without ignoring PHP constraints. The real PHP 8.1 pilot then passed with both Del001 modules registered via app/code; no full PHPUnit result or Composer installation of Color as a package on PHP 8.1 is claimed here. Core alone was also installed through GitHub VCS on PHP 8.1 and 8.5 during L12; this does not establish combined stable-package installation from Packagist.

Magento 2.4.5 remains supported by Color Swap 1.x, not V2. The matrix lists tested combinations, not all Magento patch versions or all combinations of PHP, database, search and third-party extensions.

## Automated and native checks

Recorded L10 checks include:

- PHP/PHTML lint, platform requirements and module discovery.
- Theme engine: 15 tests, 5,424 assertions; 53 internal palette choices (including Native and legacy), preview consistency and branding checks (124 checks).
- Migration: 31 isolated cases; menu visibility and selection: 13 isolated Core checks and 10 isolated Color checks.
- Logo validation: 27 GD-based checks, including raster validation/re-encoding; these are not all real HTTP uploads.
- PHPUnit as listed in the matrix, JS/TS regression tests and synthetic Chromium fixtures for the engine, preview, Studio, component styling and Prototype.js compatibility.
- Real Magento setup/upgrade, DI compilation, static content deployment, database status, OpenSearch readiness and HTTP asset checks in isolated labs. Package inventories and source/bundle integrity were checked; unrelated package versions were preserved during the targeted module installation runs.

The fixtures exercise controlled markup or test doubles. They complement, but do not replace, native Magento and browser recipes. The 5,424 engine assertions and other isolated checks are not added to the PHPUnit assertion count as unique assertions.

## Authenticated browser qualification

The final Codex Dev pilot ran native checks and reported successful authenticated Chromium recipes for all five profiles. It checked the native admin login, Core menu and Theme Studio, configuration save/reload, independent branding and restoration of test configuration/media. Detailed reports were reviewed from the lab runs; raw private traces are not included. Manual UI acceptance on 2.4.7–2.4.9 was reported by the maintainer, while manual coverage on 2.4.6 / PHP 8.2 was partial and supplemented by the later automated recipe.

On both 2.4.6 profiles, the reports record two sequential authenticated browser passes, Native/Green selection, Classic/Studio switching, literal title, PNG/JPEG save and reset, restoration of the original test settings and post-upgrade login. Versioned static assets were checked with HTTP status, MIME type and file hashes. PHP 8.1 used an independent dependency set and preserved the original baseline; it is a native compatibility result, not just a declared PHP constraint.

The pilot included a second authenticated smoke check after upgrade on 2.4.6 (both PHP versions), 2.4.7 and 2.4.8. On 2.4.9 the authenticated recipe preceded upgrade and the post-upgrade smoke was native/HTTP rather than a second authenticated browser run. Browser observations were under the lab's CSP configuration (report-only); they do not establish exhaustive enforced-CSP or third-party theme compatibility.

## Installation, upgrade and rollback

- L09 preserves historical V1 configurations through the idempotent `PreserveLegacyTheme` patch. Fresh installations use Green and centered title alignment; explicit V2 and deployed values are retained.
- On Magento 2.4.6 / PHP 8.2, migration scenarios and backup-based rollback were exercised in isolated databases, including Core alone and combined installation. The final frontend-only delta was subsequently qualified without unnecessarily repeating the database scenarios.
- Magento 2.4.7 and 2.4.8 exercised historical preset migration and a second upgrade for idempotence. Magento 2.4.9 exercised preservation of existing V2 configuration and media with a second upgrade.
- The later native pilot exercised clean installation, configuration restoration and an upgrade cycle on all five profiles. This is distinct from a historical V1 migration on every profile.

Back up the database, media, code and Composer state before upgrading. Restore from a consistent pre-upgrade backup for rollback. Do not remove Core while an enabled extension depends on it.

## Security and integration scope

The security review was accepted on code review and targeted tests. Menu/ACL behavior was reviewed with 23 isolated checks across Core and Color; real restricted-role HTTP permutations were not exhaustively executed. CSRF and frontend isolation were reviewed against Magento's native configuration route and form handling. Real positive PNG/JPEG uploads were exercised during browser qualification, and GD-based tests cover additional invalid inputs. The module uses native authorization and persistence and does not relax CSP; custom media origins and policies still need deployment-specific checks.

The isolated environments disabled native admin two-factor authentication for automation. That is not a requirement of this module. Historical dependencies include known advisories and abandoned packages; the PHP 8.1 baseline in particular was accepted for isolated testing only. The results do not certify the security of a production Magento installation, an exhaustive restricted-role or multi-consumer matrix, every extension combination, or stable-tag distribution. Use maintained and patched dependencies and keep the authentication protections required by your installation.

For maintenance, see the [technical contract](theme-engine.md) and test commands in the [README](../README.md). The release scope described here is based on existing evidence; a future code change should be qualified against the relevant affected behavior.
