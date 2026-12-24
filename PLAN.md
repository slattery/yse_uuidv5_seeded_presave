# PLAN: Drupal 11 / PHP 8.4 upgrade for `yse_uuidv5_seeded_presave`

> Generated 2026-12-24 from the scans in the workspace's `INPROGRESS/scans/yse_uuidv5_seeded_presave/` (phpstan level 2 + deprecations, phpcs Drupal/DrupalPractice/PHPCompatibility, rector dry-run, PHP 8.4 lint, Composer resolution and a Kernel install/uninstall smoke test on Drupal 11.5.1; 10.6.24 results are kept for reference only). **Target: Drupal `^11.5` only, released as `v3.0.0`.** This file is a plan only. No code was changed. Overall programme: `INPROGRESS/D11 UPGRADE TRACKER.md`.

## 1. Summary

- **What it does:** Assign UUIDv5 to nodes using a field for seed value, with plugin-based extraction and admin UI.
- **Size:** ~1033 lines of PHP (excluding tests) → **M**
- **Risk:** Medium
- **Execution wave:** Wave 4 (large / sensitive)

## 2. Current state

| Item | Value |
|---|---|
| `core_version_requirement` | `^10 || ^11` |
| info.yml `version:` | `(none)` (becomes `v3.0.0`) |
| Latest git tag | `v0.8` |
| composer.json `require` | `{"php": ">=8.3", "symfony/uid": "^6.0"}` |
| info.yml dependencies | (none) |
| Composer resolve on D11.5 | resolves |
| Composer resolve on D10.6 (reference only) | resolves |
| Install smoke `yse_uuidv5_seeded_presave` D11.5 / D10.6 (reference) | **pass** / pass |
| Uncommitted in working tree | none (ignoring `.DS_Store`) |

## 3. Target

- `core_version_requirement: ^11.5`
- PHP 8.3 and 8.4: no deprecations under `php -l` / PHPCompatibility `testVersion 8.3-`
- phpstan level 2 with deprecation rules: **0 errors** (other than justified ignores)
- phpcs `Drupal,DrupalPractice`: **0 errors**; remaining warnings listed and justified
- info.yml `version: v3.0.0`; released as tag `v3.0.0`
- Installs and uninstalls cleanly on D11.5; existing tests pass
- Drupal 10 is **out of scope**: no `DeprecationHelper` BC wrappers; call the D11 APIs directly
- Hooks may stay procedural; converting to `#[Hook]` classes is optional and not required for 3.0.0

## 4. Blockers

- None found. All dependencies resolve on D11.5, and the module installs on it.

## 5. Required changes

### 5.1 `info.yml` and `composer.json`

- [ ] `core_version_requirement: ^11.5`
- [ ] `version: v3.0.0` (set by hand; replaces the tagbump step)
- [ ] composer.json `require`: `"drupal/core": "^11.5"`; `"symfony/uid": "^6.4 || ^7"  (currently `^6.0`: resolves to 6.4.48 alongside Symfony 7.4 on D11, which works but pins a mixed major)`; `"php": ">=8.3"`

### 5.2 Deprecations (Drupal core / contrib)

phpstan reports:

```
src/Plugin/UUIDSeed/UUIDSeedManager.php:34:Plugin manager Drupal\yse_uuidv5_seeded_presave\Plugin\UUIDSeed\UUIDSeedManager passes Drupal\yse_uuidv5_seeded_presave\Annotation\UUIDSeed as the plugin definition attribute name to DefaultPluginManager::__construct(), but it is not an attribute class implementing Drupal\Component\Plugin\Attribute\AttributeInterface. Not supporting attribute discovery is
```

### 5.3 PHP 8.4

No PHP 8.4 deprecations found by `php -l` (8.4.29), phpstan or PHPCompatibility.

### 5.4 Repo-specific fixes (manual)

- [ ] Plugin manager `UUIDSeedManager` passes an **annotation** class to `DefaultPluginManager` (src/Plugin/UUIDSeed/UUIDSeedManager.php:34). Annotation-only discovery is deprecated in drupal:11.2.0, removed 12.0. Add a PHP attribute class `Drupal\yse_uuidv5_seeded_presave\Attribute\UUIDSeed`, convert the plugins to the attribute, and pass the attribute class to the parent constructor (keep the annotation class as the fallback argument only if third-party plugins may still use it).
- [ ] phpstan `EntityInterface::get()/hasField()/set()` (DefaultSeed.php:76-80, TypedIdentifierSeed.php:170-179, .module:358): type as `FieldableEntityInterface`.
- [ ] `FormInterface::getEntity()` (.module:48,193,230): `@var EntityFormInterface`.
- [ ] phpcs: 56 errors, 74 warnings (mostly docs line length, operator spacing).

### 5.5 Other phpstan findings

Total **16** at level 2: 1 deprecation, 0 PHP 8.4, 0 unknown class/function or wrong arg count, 10 type-narrowing (undefined method/property on an interface, possibly undefined variable), 5 DI style (`\Drupal` in classes, `new static`), 0 other.

- [ ] Fix type-narrowing findings with `instanceof` guards or `@var` tags; don't widen signatures.
- [ ] DI-style findings (`\Drupal` calls in classes, `new static()`): inject services where cheap, otherwise accept and list in `phpstan.neon` ignoreErrors with a reason.

### 5.6 Coding standards (phpcs)

**56 errors, 74 warnings**; phpcbf can fix **58** automatically. Top sniffs:

| Count | Sniff |
|---:|---|
| 58 | `Drupal.Files.TxtFileLineLength.TooLong` |
| 10 | `Squiz.WhiteSpace.OperatorSpacing.NoSpaceBefore` |
| 10 | `Squiz.WhiteSpace.OperatorSpacing.NoSpaceAfter` |
| 9 | `Squiz.Strings.ConcatenationSpacing.PaddingFound` |
| 5 | `Drupal.Files.LineLength.TooLong` |
| 4 | `SlevomatCodingStandard.Namespaces.UnusedUses.UnusedUse` |
| 4 | `DrupalPractice.Objects.GlobalFunction.GlobalFunction` |
| 4 | `Drupal.ControlStructures.ControlSignature.NewlineAfterCloseBrace` |
| 4 | `Drupal.Classes.FullyQualifiedNamespace.UseStatementMissing` |
| 3 | `Drupal.Formatting.SpaceUnaryOperator.IncDecLeft` |

- [ ] Run `phpcbf` first, then fix the rest by hand.
- [ ] `Drupal.InfoFiles.AutoAddedKeys.Version` (if reported) is an **accepted exception**: the `version:` key is kept on purpose (`v3.0.0` now; `tagbump.sh` uses it for later patch releases).
- [ ] `Drupal.Files.TxtFileLineLength` hits in `.md` files are low priority; wrap README/docs at 80 chars when convenient.

### 5.7 Rector (dry run)

Would change **1** file(s): `yse_uuidv5_seeded_presave.module:9`.
Rules applied: name imports only (no deprecation rules).

- [ ] Apply with the shared config (D11.5 minimum, 11.1–11.4 breaking sets on, BC wrappers off), then review every hunk.

## 6. Verification

Run from the harness root (`~/d11-harness`); the shared configs live in the workspace's `INPROGRESS/qa/`.

```bash
/workspace/INPROGRESS/qa/scan.sh yse_uuidv5_seeded_presave     # re-runs lint, phpstan, phpcs, rector into INPROGRESS/scans/yse_uuidv5_seeded_presave/
/opt/qa/stan/vendor/bin/phpstan analyse -c /workspace/INPROGRESS/qa/phpstan.neon --autoload-file vendor/autoload.php web/modules/custom/yse_uuidv5_seeded_presave
/opt/qa/coder/vendor/bin/phpcs --standard=/workspace/INPROGRESS/qa/phpcs.xml /workspace/yse_uuidv5_seeded_presave
SMOKE_MODULES=yse_uuidv5_seeded_presave vendor/bin/phpunit -c phpunit.xml web/modules/smoke_harness/tests
```

- [ ] phpstan: 0 errors; phpcs: 0 errors; `php -l` clean on 8.4
- [ ] Composer resolves `slattery/yse_uuidv5_seeded_presave:dev-d11` in the D11 harness
- [ ] Smoke install/uninstall passes on D11.5
- [ ] Manual check: Save a node of a configured bundle and confirm its UUID is the expected v5 value for the seed; re-save leaves it unchanged.

Harness caveat: the container's SQLite is 3.40.1, below D11's 3.45 minimum, so the D11 harness has a **harness-only** patch to `SQLITE_MINIMUM_VERSION`. Do the final manual check on a real D11 site (MySQL/MariaDB).

## 7. Release

1. Do the code changes above on this `d11` branch (this PLAN.md is its first commit), including `version: v3.0.0` in info.yml.
2. From the host: `git push -u origin d11`, open a PR against `main`, review, and merge.
3. **Do not run `tagbump.sh` for this release** (it only bumps the patch number). Tag by hand on `main` after the merge: `git tag -a v3.0.0 -m "version v3.0.0: Drupal ^11.5" && git push origin v3.0.0`.
4. `tagbump.sh` resumes for later fixes (`v3.0.0` → `v3.0.1`, …). Sites still on Drupal 10 must stay on the v0.8 line.
