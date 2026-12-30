# Audit: laravel-project

Read-only check of an existing `laravel-project` repo against the canonical baseline.

## Pre-flight

Run `$REPO_INIT_HOME/checklists/preflight.md`.

Verify detection per `$REPO_INIT_HOME/references/detection-rules.md`: target has `type: project` AND `laravel/framework` in `require`.

## Opt-in confirmation

Ask the user (with auto-inferred defaults):

- **`with-health-checks`?** Default `y` if `spatie/laravel-health` is in `require`. If `y`: audit also flags `spatie/security-advisories-health-check` as MISSING when absent (see "MISSING runtime deps").
- **`test-framework`** — detect from existing deps (presence of `pestphp/pest` vs `phpunit/phpunit`). Don't push to migrate; record the current state.

## MISSING files

**Shared (Laravel installer may have written some — confirm presence regardless of source):**

- [ ] `.editorconfig`
- [ ] `.gitattributes` (with package-boost managed block — see `$REPO_INIT_HOME/references/gitattributes-managed-block.md`)
- [ ] `.gitignore`
- [ ] `.mcp.json` (`laravel/boost` writes this on install; or our stub)
- [ ] `pint.json`
- [ ] `phpstan.neon.dist` (a hand-written `phpstan.neon` counts as present)
- [ ] `phpstan.php` — only when the repo uses `sandermuller/phpstan-preset`
- [ ] `phpstan-baseline.neon`
- [ ] `rector.php`
- [ ] `phpunit.xml` (Laravel ships `phpunit.xml` historically; either is acceptable for laravel-project — flag as NON-CANONICAL only if `phpunit.xml` exists without `.dist`)
- [ ] `.github/workflows/phpstan.yml`
- [ ] `.github/workflows/pint-check.yml`
- [ ] `.github/workflows/rector-check.yml`
- [ ] `.github/workflows/cache-prune.yml`
- [ ] `.github/workflows/zizmor.yml`
- [ ] `.github/zizmor.yml` (zizmor rule config)
- [ ] `.github/workflows/update-changelog.yml`
- [ ] `.github/scripts/prepend-changelog.sh` (run by `update-changelog.yml`)
- [ ] `.github/dependabot.yml`
- [ ] `.github/workflows/run-tests.yml` — for laravel-project this may be Laravel's own `tests.yml` instead; tolerate either name, just confirm CI runs the suite.

**Category-specific (laravel-project):**

- [ ] `.config/boost.php` (or a legacy root `boost.php` — never both) — only when the app carries `sandermuller/project-boost-laravel`, which reads it. Without the wrapper, the missing wrapper dep is the finding, not this file. Canonical shape: `stubs/laravel-project/.config/boost.php`.
- [ ] `boost.json` (`laravel/boost` writes this on install; ours overlays if absent) — only WITHOUT `sandermuller/project-boost-laravel`. With the wrapper, a successful `project-boost:sync` archives it to the gitignored `.config/boost/boost.json.retired`, so a fresh checkout has neither file: absence is canonical. A committed `boost.json` next to the wrapper means the archive has not happened yet — report it (LOW) and let the next `project-boost:sync` handle it.
- [ ] `CLAUDE.md` and `AGENTS.md` (boost generated; with the wrapper, `CLAUDE.md` holds only an `@AGENTS.md` import)
- [ ] `composer.json` with `type: project`
- [ ] `config/hsts.php`
- [ ] `app/Http/Middleware/SecurityHeaders.php` (any path is fine — mijntp uses `app/Http/Middleware`, collectiq `app/Middleware`; only flag MISSING when no such class exists)
- [ ] `tests/Feature/ApplicationIntegrityTest.php` (or the Pest equivalent)
- [ ] `tests/Unit/Blade/InlinePhpDirectiveTest.php` (or the Pest equivalent) — only when `resources/views` holds a `.blade.php` file
- [ ] `.ai/rules/views.md`, listed in `.ai/rules/index.md` — same condition. The rule reaches agents only on `laravel/boost` 2.5+: older releases do not tell agents to read `.ai/rules/index.md`. When the installed `laravel/boost` is below 2.5, report that too.

## MISSING runtime deps (must be in `require`)

For laravel-project, runtime deps are the user's Laravel app deps (Filament, Horizon, Pennant, etc.). We don't enforce those — the `laravel new` baseline + the user's additions is what it is. The security canon is the one exception:

- [ ] `zae/strict-transport-security` in `require` (all three reference apps carry it). MISSING when the app has no other HSTS mechanism — check for a `Strict-Transport-Security` header set by a reverse proxy first, and report it as informational when the proxy already sets it.
- [ ] `spatie/security-advisories-health-check` in `require` — only when the app carries `spatie/laravel-health`. Also confirm `SecurityAdvisoriesCheck::new()` is registered in the health-check list; an installed-but-unregistered check is a silent no-op.
- [ ] `sandermuller/laravel-fluent-validation` in `require` — canonical floor `^1.60.0`. A locked version below 1.60.0 is HIGH: a crafted key can skip a wildcard rule such as `items.*.price` (`FLUENT1` in `$REPO_INIT_HOME/references/package-setup.md`). In `require-dev` is NON-CANONICAL: application code calls `FluentRule`, so `composer install --no-dev` must install it. MISSING (MEDIUM, DRIFT) on an app scaffolded before repo-init added it.

## MISSING dev deps (must be in `require-dev`)

**Follow `$REPO_INIT_HOME/references/shared-dev-deps.md#audit-verification-protocol-mandatory`.** Every bullet below gets an explicit PRESENT/MISSING verdict. Skimming is the failure mode.

From `$REPO_INIT_HOME/references/per-category-deps.md#laravel-project` MANDATORY:

- [ ] `larastan/larastan`, or `calebdw/phpstan-laravel` in its place. Either one is PRESENT. Both together are NON-CANONICAL (HIGH severity): PHPStan then does not start. The preset configures either one. In a hand-written config with phpstan-laravel, compare `phpstan.neon.dist` with the `laravel:` keys in `$REPO_INIT_HOME/references/phpstan-config.md` "`calebdw/phpstan-laravel` in place of larastan", not with the larastan keys.
- [ ] `laravel/boost`
- [ ] `laravel/pail`
- [ ] `laravel/tinker` (Laravel may ship this already)
- [ ] No `driftingly/rector-laravel`: Rector 2.9.5 and later bundle it and conflict with it, so absent is correct. When it is installed, flag it as NON-CANONICAL (MEDIUM severity, DRIFT): it holds Rector at 2.9.4. Fix = the move in `$REPO_INIT_HOME/references/rector-config.md` "rector-laravel: standalone or bundled". A repo that must stay on Rector 2.9.4 or older keeps it.
- [ ] `sandermuller/project-boost-laravel` — canonical floor `^1.5` (1.3.0 archives `boost.json`, 1.5.0 swaps `CLAUDE.md` for an `@AGENTS.md` import in reconcile); a constraint that can resolve lower is NON-CANONICAL. The boost-family member that delivers tag filtering and the canonical remote skills (`$REPO_INIT_HOME/references/remote-skills.md`). MISSING (MEDIUM, DRIFT) on an app scaffolded before repo-init added it. Confirm with the user before the upgrade adds it: it takes over the agent-file fan-out from `laravel/boost` and archives `boost.json`.
- [ ] `sandermuller/richter` — canonical floor `^0.92`. MISSING (MEDIUM, DRIFT) on an app scaffolded before repo-init added it. In `require` it is correct only when code in `app/` uses `SanderMuller\Richter`. Its setup is a separate section below.
- [ ] `hihaho/phpstan-rules` — canonical floor `^4.4`. MISSING (MEDIUM, DRIFT) on an app scaffolded before repo-init made it mandatory. Its configuration is a separate finding below.
- [ ] `hihaho/rector-rules` — canonical floor `^1.7.3`. MISSING (MEDIUM, DRIFT), as above. A constraint that can resolve lower is NON-CANONICAL: 1.7.2 and older use `webmozart/assert` but do not require it. HIGH severity when `composer show webmozart/assert` finds nothing, because Rector then does not start.
- [ ] `sandermuller/laravel-fluent-validation-phpstan` — canonical floor `^0.5.1`. MISSING (MEDIUM, DRIFT), as above.
- [ ] `sandermuller/laravel-fluent-validation-rector` — canonical floor `^1.21.1`. MISSING (MEDIUM, DRIFT), as above.
- [ ] `sandermuller/boost-skills` — canonical floor `^2.27.0`, the version that ships the voice guideline the always-on `voice` tag needs. A constraint that can resolve below 2.27.0 does NOT count. MISSING (MEDIUM, DRIFT) on an app scaffolded before repo-init adopted it; it only syncs through `sandermuller/project-boost-laravel`, so report the two together.

Plus shared (`$REPO_INIT_HOME/references/shared-dev-deps.md`) minus what Laravel already includes:

- [ ] `laravel/pao`
- [ ] `laravel/pint` (Laravel ships)
- [ ] `sandermuller/phpstan-preset: ^2.4.3` — the shared PHPStan config. With the preset, none of the nine packages that it brings is MISSING, and a direct entry in `require-dev` is NON-CANONICAL (LOW) unless the repo pins it narrower on purpose. Without the preset, report it as MISSING (MEDIUM, DRIFT), and also give each of the nine its own PRESENT/MISSING verdict (`tomasvotruba/type-coverage` at `^2.3`; `phpstan/phpstan` only when no other package brings it; `phpstan/phpstan-mockery` only when the repo has `mockery/mockery`). See `$REPO_INIT_HOME/references/shared-dev-deps.md` "PHPStan preset dep".
- [ ] `rector/rector`
- [ ] `sandermuller/rector-preset: ^2.9.1` — the shared Rector config. Each preset release caps `rector/rector` at its own minor, so `^` moves both together. A `~X.Y.Z` constraint is NON-CANONICAL: it holds Rector on one minor. A caret below `^2.9.1` is NON-CANONICAL too: it lets a lowest-version install pick 2.9.0, which drops the Laravel sets on Rector 2.9.5 and later. Fix = `^2.9.1`, or `^X.Y` at the installed minor when that is higher. See `$REPO_INIT_HOME/references/rector-config.md`.
- [ ] `symplify/phpstan-rules: ^14.19` — a constraint that can resolve below 14.19 does NOT count (no error formatter before 14.11; the `modern` and `collections` switches below need 14.19). The preset turns the rule sets off. In a hand-written config, `phpstan.neon.dist` sets `parameters.symplify.<set>: false` for all ten default-on sets — any missing = NON-CANONICAL (HIGH: the constraint resolves 14.19+, so a missing set runs; a block that has the 14.17 eight but lacks `modern` and `collections` is the common case). See `$REPO_INIT_HOME/references/phpstan-config.md` "Symplify rules". `symplify/phpstan-extensions` anywhere = NON-CANONICAL, it is abandoned upstream and superseded. See `$REPO_INIT_HOME/references/shared-dev-deps.md` "Symplify formatter dep".
- [ ] `nunomaduro/collision` (Laravel ships)
- [ ] `orchestra/testbench` — typically NOT in laravel-project (it's a package-dev tool). Skip flagging.

`laravel-project` carries `sandermuller/project-boost-laravel` (above) as its boost-family member, next to `laravel/boost` — NOT `sandermuller/package-boost-php`. `laravel/boost` keeps the MCP server and its bundled Laravel skills; the wrapper owns the agent-file fan-out. The `sandermuller/package-boost-*` umbrellas are for distributable packages, not apps.

Test-framework:

- For `phpunit` (default for laravel-project): `phpunit/phpunit` (Laravel ships).
- For `pest`: `pestphp/pest: ^5.0`, `pestphp/pest-plugin-arch: ^5.0`, `pestphp/pest-plugin-laravel: ^5.0`, `pestphp/pest-plugin-rector: ^5.0`, `pestphp/pest-plugin-phpstan: ^5.0`, `pestphp/pest-plugin-agent: ^5.0`.

## MISSING composer.json scripts

**Follow `$REPO_INIT_HOME/references/composer-scripts.md#audit-verification-protocol-mandatory`.** Every key below gets an explicit PRESENT / MISSING / MISMATCH verdict. Skimming is the failure mode — see the laravel-package upgrade incident (2026-05-25) where the agent shipped Windows-broken `post-install-cmd` and no `post-update-cmd` because it inferred the canonical block from training data.

Baseline minus `sync-ai` (AI sync is `php artisan project-boost:sync`, which the auto-sync hooks below run; a `sync-ai` calling the bare `vendor/bin/boost sync` bypasses the wrapper).

**Pre-step**: detect whether the scaffold carries `sandermuller/project-boost-laravel` (grep `composer.json` `require-dev`). This gates the two auto-sync rows below. Do NOT key this on `sandermuller/boost-core` — the wrapper pulls boost-core transitively, so boost-core's presence proves nothing.

Unconditional keys (8):

- [ ] `phpstan` → `vendor/bin/phpstan analyse --memory-limit=2G`
- [ ] `phpstan-simplified` → `vendor/bin/phpstan analyse --memory-limit=2G --error-format symplify`
- [ ] `phpstan-clear-cache` → `vendor/bin/phpstan clear-result-cache`
- [ ] `format` → `vendor/bin/pint`
- [ ] `rector` → `vendor/bin/rector process`
- [ ] `test` → `vendor/bin/pest` (or `vendor/bin/phpunit` if `test-framework=phpunit`, the laravel-project default)
- [ ] `test-coverage` → `vendor/bin/pest --coverage` (or `vendor/bin/phpunit --coverage-html=coverage`)
- [ ] `qa` → `["@rector", "@format", "@phpstan-simplified"]`

Scaffold-conditional keys (2) — **include in the checklist ONLY when `sandermuller/project-boost-laravel` is in `require-dev`**:

- [ ] `post-install-cmd` contains the dev-mode-guarded `@php -r` one-liner in `$REPO_INIT_HOME/references/composer-scripts.md`, `laravel-project` section
- [ ] `post-update-cmd` contains the same guarded one-liner

**Verdict on the ENTRY, not the key.** The Laravel skeleton ships its own `post-update-cmd` (`@php artisan vendor:publish --tag=laravel-assets --ansi --force`), so the key being PRESENT proves nothing — check whether the boost entry is in the array. Never report the whole key MISSING when the array exists without the boost entry, and never prescribe deleting a key that holds other handlers.

**Copy the value from that section verbatim — do not retype it.** The guard is load-bearing and its escaping is exact.

If the target does NOT carry the wrapper, skip these two rows entirely. Don't issue a MISSING verdict for them. The only exception: if either array holds a stale shell-conditional entry referencing `vendor/bin/boost sync`, flag MISMATCH (Windows-broken AND the binary won't exist) — the canonical fix is REMOVAL of that entry, not replacement, leaving the array's other handlers in place.

MISMATCH cases worth HIGH severity (wrapper in scaffold): an UNGUARDED `["@php artisan project-boost:sync"]` (see the NON-CANONICAL finding below); either script set to `["SanderMuller\\BoostCore\\Scripts\\BoostAutoSync::run"]`; POSIX-shell `post-install-cmd` (Windows-broken); `post-update-cmd` absent entirely.

## OUTDATED files (per merge mode)

Same logic as `audit-laravel-package.md` §OUTDATED — apply each file's mode from `$REPO_INIT_HOME/references/upgrade-merge-modes.md`. With laravel-project paths:

- `replace`: workflows, dependabot.yml (missing entries only), .editorconfig, boost.json (if ours). `.mcp.json` is not in this list: compare its servers only, see "richter" below.
- `managed-block`: `.gitattributes`.
- `append-only`: `.gitignore` — for laravel-project we expect the project-only extras (`/public/build`, `/public/hot`, `/public/storage`, `/storage/pail`, `_ide_helper*`). Flag MISSING-line per absent line.
- `merge-keys` (`composer.json`): walk `scripts` (including `dev`, `qa`, `setup` — laravel-project specific), `config.allow-plugins`, `config.sort-packages`. Don't flag `extra.laravel.providers` (that's a package thing, not a project thing).
- `notify-only`: `phpstan.neon.dist`, `phpstan.php`, `rector.php`, `phpstan-baseline.neon`, `pint.json`. Mention drift but don't push.

## NON-CANONICAL findings

- [ ] **GitHub Action not pinned to a full commit SHA** (HIGH severity when the repository setting requires pins, else MEDIUM, DRIFT): a `uses:` line in `.github/` names a tag or a branch. Check every workflow, the repo's own ones included, with the command in `$REPO_INIT_HOME/references/version-defaults.md` "GitHub Actions pins".
- [ ] **Dependabot setup incomplete** (DRIFT): compare `.github/dependabot.yml` and the repository settings with `$REPO_INIT_HOME/references/dependabot.md`. HIGH severity: Dependabot alerts or security updates are off or paused, its latest jobs all fail or are cancelled, or a critical or high alert with a fix is open for more than a week. MEDIUM: an ecosystem that the repo uses has no entry (`npm` included), an entry has no cooldown or one below 3 days (3 to 6 days is a choice of the repo, not a finding), a package source other than Packagist or npm has no `registries` entry, or Composer updates are grouped. Report a setting that the token cannot read as "not checked".
- [ ] **Licence is not proprietary** (MEDIUM severity): `composer.json` `license` is not `"proprietary"` (`laravel new` writes `"MIT"`), or a `LICENSE` file holds an open-source licence such as MIT. An application is proprietary. Flag NON-CANONICAL. Packages keep MIT; this finding is `laravel-project` only.
- [ ] **Pest below `^5.0`** (HIGH severity, applies only when the repo uses Pest): canonical Pest is `pestphp/pest: ^5.0` with every `pestphp/*` plugin on `^5.0`. Pest 5 requires PHP `^8.4` and PHPUnit 13, so the fix is ATOMIC — raise `require.php` to `^8.6`, raise `pestphp/*` to `^5.0`, and apply the canonical dep set in the same pass — REMOVE `rector/type-perfect`, and SET `tomasvotruba/type-coverage: ^2.3` and `symplify/phpstan-rules: ^14.19` (those two are the mandatory replacements, never dropped). Also drop every matrix cell below the repo's floor from `run-tests.yml`. See `$REPO_INIT_HOME/references/version-defaults.md` "Pest" and the matching `upgrade-<category>.md`.
- [ ] **`mrpunyapal/rector-pest` in `require-dev`** (MEDIUM severity): replaced by the first-party `pestphp/pest-plugin-rector: ^5.0`. Companion finding: `rector.php` importing `RectorPest\Set\PestSetList` or using `PestSetList::PEST_CODE_QUALITY` / `PEST_CHAIN` / `PEST_LARAVEL`. Canonical is `use Pest\Rector\Set\PestSetList;` with the single set `PestSetList::CODING_STYLE`.
- [ ] **The PHPStan config does not use `sandermuller/phpstan-preset`** (MEDIUM severity, DRIFT): `phpstan.neon.dist` holds the rules and parameters itself, instead of an include of a `phpstan.php` that returns `Preset::app()`. Flag NON-CANONICAL; fix = offer the migration in the upgrade phase. A repo on the preset skips each finding marked "hand-written config only". See `$REPO_INIT_HOME/references/phpstan-config.md` "Move to the preset".
- [ ] **`phpstan.php` on the preset is not clean** (LOW severity, DRIFT; HIGH for the first item, because PHPStan then does not read the config): a tracked `phpstan.neon` sits next to `phpstan.neon.dist`; `phpstan.php` does not end with `->build()`; it repeats a preset default; or the cache key in `phpstan.yml` does not name `phpstan.php`. Flag each one.
- [ ] **`phpstan.neon.dist` registers no Symplify rule** (MEDIUM severity, DRIFT; hand-written config only): the canonical config turns the `symplify/phpstan-rules` rule sets off (`parameters.symplify`) and registers a hand-picked list instead. Flag NON-CANONICAL when the `rules:` block is missing or short of the canonical list. Fix = add the block from `$REPO_INIT_HOME/references/phpstan-config.md` → "Symplify rules".
- [ ] **`phpstan.neon.dist` includes `vendor/hihaho/phpstan-rules/extension.neon`** (HIGH severity, DRIFT): `hihaho/phpstan-rules` ^4.0 declares the file in its `extra.phpstan.includes`, so `phpstan/extension-installer` already loads it. The explicit include loads it a second time, and PHPStan stops with "This file is included multiple times" before it analyses anything. Flag NON-CANONICAL when the repo also has `phpstan/extension-installer` and `hihaho/phpstan-rules` ^4.0; fix = delete the include line. See `$REPO_INIT_HOME/references/phpstan-config.md` → "Per-category overrides".
- [ ] **hihaho rule parameters not set** (MEDIUM severity, DRIFT; hand-written config only, and only when `hihaho/phpstan-rules` is installed): `phpstan.neon.dist` lacks `unescapedHtml.namespaces`, `swallowedException.namespaces`, `routeBindingProviders` or `routeFiles`. Without them those rules do nothing. Flag each missing key. Also flag a `routeFiles` list that leaves out a route file the app loads (compare with `ls routes/`, and with the files `bootstrap/app.php` or a route service provider registers). Canonical values: `$REPO_INIT_HOME/references/phpstan-config.md` "`hihaho/phpstan-rules`".
- [ ] **Local copy of a hihaho PHPStan extension** (LOW severity, DRIFT; only with `hihaho/phpstan-rules` 4.4 or later): a class in the app (often under `tests/PHPStan/`) that types the `str()` helper or Carbon's strict mode. The package ships both. Compare the behaviour before you flag it; fix = delete the class and its `services:` entry.
- [ ] **Named-argument manifest not wired** (MEDIUM severity, DRIFT; only when both hihaho packs are installed): any of these is missing — the `NamedArgumentFromManifestRector` rule in `rector.php`, a committed manifest file, or, in a hand-written config only, the `vendor/hihaho/phpstan-rules/named-argument-manifest.neon` include or `parameters.namedArgumentManifest`. Also flag a PHPStan `outputPath` that differs from the rector `MANIFEST` path: the rule then reads nothing. A manifest under `.cache/` is NON-CANONICAL too, because `.cache/` is gitignored and the Rector check in CI then reads nothing. See `$REPO_INIT_HOME/references/rector-config.md` "The named-argument manifest".
- [ ] **hihaho Rector rules not configured** (MEDIUM severity, DRIFT; only when `hihaho/rector-rules` is installed): `rector.php` lacks a `withConfiguredRule()` for any of `FirstPartyFlagArgumentToNamedRector`, `RemoveDefaultValuedArgumentRector`, `MiddlewareStringToClassRector`, `TestFieldStringToConstantRector`. Flag each one. Do not report the `THROTTLE_CLASS` or `INTERNAL_MIDDLEWARE` values as drift when they differ from the stub — they depend on the app. Report a mismatch with the app instead: `THROTTLE_CLASS` is `ThrottleRequests` while `bootstrap/app.php` calls `throttleWithRedis()` (HIGH), or a route guard in `routes/` that `INTERNAL_MIDDLEWARE` does not list (MEDIUM). See `$REPO_INIT_HOME/references/rector-config.md` "`hihaho/rector-rules` wiring".
- [ ] **`rector.php` binds `ManifestCacheMetaExtension`** (HIGH severity, Rector does not boot): `hihaho/rector-rules` 1.0.0 removed the class. Fix = delete the `singleton()` and `tag()` lines, or the whole separate config file that holds them.
- [ ] **Laravel Rector sets dropped** (MEDIUM severity, DRIFT; only without the standalone `driftingly/rector-laravel`, and when `rector.php` does not list the five `LaravelSetList` sets itself): the installed `rector/rector` is 2.9.4 or older, or `sandermuller/rector-preset` is 2.9.0 or older. No Laravel set runs then, and nothing reports it. Fix = "Move to the bundled copy" in `$REPO_INIT_HOME/references/rector-config.md` "rector-laravel: standalone or bundled".
- [ ] **Fluent-validation opt-in sets missing** (LOW severity, DRIFT; only when `sandermuller/laravel-fluent-validation-rector` is installed): `rector.php` does not add `FluentValidationSetList::RULE_SET`, `FluentValidationSetList::SCHEMA` or `FluentValidationSetList::VALIDATED_INPUT` through `withSets()`. Flag each one. See `$REPO_INIT_HOME/references/rector-config.md` "laravel-fluent-validation sets".
- [ ] **`type_coverage.constant` below 100** (LOW severity, DRIFT; hand-written config only): the canonical `phpstan.neon.dist` runs every `type_coverage` dial at 100, constants included. Both reference apps do too. Flag NON-CANONICAL; fix = `constant: 100`, then baseline what the repo cannot reach yet.
- [ ] **The PHPStan config sets `phpVersion`** (LOW severity, DRIFT): PHPStan 2 derives the analysed version range from `composer.json` `require.php` whenever `phpVersion` is null, so a declared value only adds a second source that can drift. Flag NON-CANONICAL; fix = delete the key and let `require.php` decide. See `$REPO_INIT_HOME/references/phpstan-config.md` → "PHP version".
- [ ] **`.cache` not excluded in the IDE project model** (LOW severity, ADVISORY, report only): PhpStorm indexes `.cache/` (the PHPStan and Rector cache) unless the module marks it excluded. repo-init NEVER writes under `.idea/` — see `$REPO_INIT_HOME/checklists/per-category-never-touch.md`. Report it and leave the fix to the user: right-click `.cache` → Mark Directory as → Excluded, which adds an `<excludeFolder>` to `.idea/<project>.iml`. Skip the check entirely when no `.idea/` directory exists.
- [ ] **`rector.php` does not use `sandermuller/rector-preset`** (MEDIUM severity, DRIFT): the config starts from `RectorConfig::configure()` instead of `Preset::app()`. The preset owns the cache, the parallel workers, the prepared sets, the shared skips, the paths, the composer-based sets and the extension sets, so the hand-written findings below can come back with each Rector release. Flag NON-CANONICAL; fix = offer the migration in the upgrade phase. A repo on the preset skips the hand-written findings below — the preset covers them; check only that it calls `withPhpSets()` and does not call `withPreparedSets()` or `withCache()` again. See `$REPO_INIT_HOME/references/rector-config.md`.
- [ ] **`rector.php` in the legacy closure format** (HIGH severity, DRIFT): a config shaped `return static function (RectorConfig $rectorConfig): void { $rectorConfig->sets([...]); }`, or one calling `$rectorConfig->rule()` / `->ruleWithConfiguration()` / `->paths()` / `->skip()` / `->parallel()`. Canonical is `Preset::app()` from `sandermuller/rector-preset`. `rector.php` is `notify-only` (see `$REPO_INIT_HOME/references/upgrade-merge-modes.md`), so nothing rewrites it automatically — flag NON-CANONICAL and port it by hand to the preset with the upgrade phase's migration step, carrying every existing `skip` entry across. See `$REPO_INIT_HOME/references/rector-config.md`.
- [ ] **`rector.php` calling `withPhp53Sets()` … `withPhp74Sets()`** (MEDIUM severity, DRIFT): Rector 2.6 marks every `withPhp5xSets()` / `withPhp7xSets()` method `@deprecated`. Each one now routes to `reportDeprecatedPhpSetsMethod()`, which only records the call name and adds NO rules — so the config keeps running and silently applies no PHP set. Flag NON-CANONICAL; fix = one `withPhpSets()` call naming the repo's `require.php` floor, for example `withPhpSets(php84: true)`.
- [ ] **`rector.php` passing `instanceOf:` / `if:` / `earlyReturn:` to `withPreparedSets()`** (MEDIUM severity, DRIFT): Rector 2.6 marks all three parameters `@deprecated` — the instanceof and early-return rules moved into `codeQuality`, and the `if` rules moved into `codeQuality` / `codingStyle` or were dropped. Flag NON-CANONICAL; fix = delete the three lines. `codeQuality: true` already covers them. See `$REPO_INIT_HOME/references/rector-config.md`.
- [ ] **`rector.php` does not skip `ExplicitNullableObjectInstanceRector`** (HIGH severity once `rector/rector` resolves 2.8+, DRIFT): the rule is in `codeQuality` from 2.8.0, and together with the `deadCode` rules it deleted code that still runs in a reference app (a nullable-enum guard became an `instanceof` check, then a method body became `return;`). Flag NON-CANONICAL; fix = add the skip and its `use` import, or migrate to the preset, which skips it. See `$REPO_INIT_HOME/references/rector-config.md` "Skips in the preset".
- [ ] **`rector.php` does not skip `TernaryToNullsafeCoalesceRector`** (MEDIUM severity, DRIFT): the `php80` set runs it, and its `$x?->prop ?? $d` output fails the canonical PHPStan config with `nullsafe.neverNull`. Flag NON-CANONICAL; fix = add the skip and its `use` import, or migrate to the preset, which skips it. See `$REPO_INIT_HOME/references/rector-config.md` "Skips in the preset".
- [ ] **`rector.php` skips a rule that no Rector 2.8 set runs** (LOW severity, DRIFT): `EncapsedStringsToSprintfRector`, `ExplicitBoolCompareRector`, `NullToStrictStringFuncCallArgRector`, or any other `@deprecated` rule. The skip does nothing, and Rector warns "This skipped rule is never registered". Flag NON-CANONICAL; fix = delete the skip and its `use` import.
- [ ] **`rector.php` sets `containerCacheDirectory` to `./.cache/rectorContainer`** (LOW severity, DRIFT): the canon shares PHPStan's `tmpDir`, because Rector writes the same reflection cache. Flag NON-CANONICAL; fix = point the `mkdir` line and `containerCacheDirectory` at `.cache/phpstan`, then delete `.cache/rectorContainer/`.
- [ ] **`rector.php` missing a `withComposerBased(...)` flag the repo qualifies for** (MEDIUM severity, DRIFT): `withComposerBased()` is the only builder path that pushes `PHPUnitSetList::COMPOSER_BASED` / `LaravelSetList::COMPOSER_BASED` into the set list, and `withSetProviders()` is `@deprecated` in favour of it. Each flag is conditional: `phpunit: true` on a PHPUnit repo ONLY (its rules rewrite `TestCase` subclasses, which a Pest suite does not have), `laravel: true` on `laravel-project` ONLY. Flag NON-CANONICAL when a flag the repo qualifies for is absent, AND when a flag it does not qualify for is present. A repo that qualifies for neither omits the call — an argument-less `withComposerBased()` registers nothing. See `$REPO_INIT_HOME/references/rector-config.md`. Flag NON-CANONICAL; fix = add `->withComposerBased(phpunit: true)`.
- [ ] **`rector.php` missing `LaravelSetList::LARAVEL_COLLECTION`** (LOW severity, DRIFT): the canonical Laravel set list has five entries. Flag NON-CANONICAL; fix = add the set after `LARAVEL_ARRAYACCESS_TO_METHOD_CALL`.
- [ ] **`tests/Pest.php` without `pest()->tia()->locally()`** (LOW severity, applies only when the repo uses Pest): the Tia engine re-runs only the tests a change touched, on developer machines only. Fix = add the call to `tests/Pest.php`. Do NOT add `--tia` to any composer script or CI step. See `$REPO_INIT_HOME/references/pest-vs-phpunit.md` "Tia engine".
- [ ] **`stolt/lean-package-validator` in `require-dev`** (MEDIUM severity, applies only when the repo carries it): the package is abandoned, and its successor is `stolt/php-lean`. Flag NON-CANONICAL. Fix = replace it with `stolt/php-lean: ^0.9.3` and set the `validate-gitattributes` script to `vendor/bin/php-lean lint`.

- [ ] **`rector/type-perfect` present alongside a `tomasvotruba/type-coverage` constraint that can resolve to >= 2.3** (HIGH severity, PHPStan does not boot): `tomasvotruba/type-coverage` 2.3.0 absorbed type-perfect and now includes `packages/type-perfect/config/extension.neon` itself. With both installed, `phpstan/extension-installer` includes that file twice and PHPStan aborts at startup on the duplicate `MethodNodeAnalyser` service. Composer resolves against the **runtime** PHP, not `require.php` — so an uncapped `^2.2` (what every repo scaffolded before this rule landed carries) was green on a PHP 8.3 CI cell and is dead on 8.4. Flag NON-CANONICAL: remove `rector/type-perfect` and move to `tomasvotruba/type-coverage: ^2.3`. A repo below the `^8.4` floor cannot take that move — both successors need PHP `^8.4` — so the floor bump is part of the same atomic pass. The fix is ATOMIC — see the matching `upgrade-<category>.md`.

- [ ] **`minimum-stability` / `prefer-stable`** (LOW severity; MEDIUM for a deployed app): canonical `composer.json` declares `"minimum-stability": "stable"` and `"prefer-stable": true` (the Laravel skeleton ships both; see `references/version-defaults.md`). Flag NON-CANONICAL if either key is absent, if `prefer-stable` is not `true`, or if `minimum-stability` is looser than `stable` (`dev` / `alpha` / `beta` / `RC`). **`stable` is the default expectation — recommend tightening to it.** A deployed application almost never has a legitimate standing reason for a looser floor; `dev` is justified only for short-lived spikes against unreleased dependencies, never as a default. Fix: add/normalise both keys; never loosen a passing `stable` baseline.
- [ ] `phpunit.xml` (without `.dist`) — Laravel ships it as `.xml` historically; some hihaho projects renamed to `.dist`. Mild NON-CANONICAL. Suggest rename only if `.dist` not already present.
- [ ] **PHPUnit cache rules** (if a `phpunit.xml` is present — Pest reuses PHPUnit's config, so these rules apply to Pest repos too; see `phpunit-config.md` Pest exception): apply `$REPO_INIT_HOME/references/phpunit-config.md` Audit-rule section — flag `.phpunit.cache/` at root, missing/wrong `cacheDirectory` attribute in `phpunit.xml`, committed `.phpunit.cache`.
- [ ] **CI path filter drift — `phpstan.yml`** (MEDIUM severity): grep `.github/workflows/phpstan.yml` `paths:` blocks under `push` and `pull_request`; both MUST include `composer.json` AND `composer.lock`. Flag NON-CANONICAL if either missing.
- [ ] **CI runs twice per pull request** (MEDIUM severity): in each `.github/workflows/*.yml` with a `pull_request` trigger, the `push` trigger MUST have a `branches:` list with only the default branch (or a `tags:` list). Without it, a push to a pull request branch starts the workflow for both events, and `concurrency` does not cancel either run because their refs differ. Flag NON-CANONICAL if missing.
- [ ] **CI costs more than it needs to** (informational, never MISSING): compare the workflows with `$REPO_INIT_HOME/references/ci-costs.md`, and name only the measures whose "For" column fits this app. Two cases are findings. MEDIUM: a push run that can skip checks, for example through a job that detects the changed files, cancels the run of an earlier push. HIGH: branch protection requires a job that is skipped when the job before it fails, because GitHub counts a skipped check as passed.
- [ ] **`.gitattributes` managed block missing `.ai/ export-ignore`** (MEDIUM severity): per `$REPO_INIT_HOME/references/gitattributes-managed-block.md`, `.ai/` is the boost SOURCE/authoring dir and MUST be in the managed block. Without it, `boost sync`-populated dev skills leak into the published Composer archive. Flag NON-CANONICAL.
- [ ] `phpstan/phpstan` in `require-dev` alongside `larastan/larastan` or `calebdw/phpstan-laravel`: §5.3 exclusivity violation. NON-CANONICAL.
- [ ] **POSIX-shell `post-install-cmd` / `post-update-cmd`** (HIGH severity): if either script's value is a shell conditional like `if [ "$COMPOSER_DEV_MODE" = "1" ]; then vendor/bin/boost sync; fi`, it is Windows-broken AND there is no `vendor/bin/boost` in a laravel-project. Canonical with `sandermuller/project-boost-laravel` present is the dev-mode-guarded `@php -r` one-liner in `$REPO_INIT_HOME/references/composer-scripts.md`, `laravel-project` section; without the wrapper, remove that entry (not the key — other handlers stay). Flag NON-CANONICAL; confirm scaffold composition with the user before patching.
- [ ] **Unguarded `@php artisan project-boost:sync` hook** (HIGH severity, breaks production deploys): `["@php artisan project-boost:sync"]` with no dev-mode guard. The wrapper is a `require-dev` package, so `composer install --no-dev` has neither the package nor the command — but the hook still fires, artisan exits 1, and Composer aborts the install (`Script @php artisan project-boost:sync handling the post-install-cmd event returned with error code 1`). The fix forks on wrapper presence, like every other row here: with `sandermuller/project-boost-laravel` in `require-dev`, replace the entry with the guarded one-liner, copied verbatim from `$REPO_INIT_HOME/references/composer-scripts.md`; without the wrapper, REMOVE the entry — the guard only skips `--no-dev`, so an unguarded-or-guarded call to a command that was never installed still fails every development install. Leave the array's other handlers untouched either way.
- [ ] **`BoostAutoSync::run` as the laravel-project auto-sync hook** (HIGH severity): `["SanderMuller\\BoostCore\\Scripts\\BoostAutoSync::run"]` in `post-install-cmd` / `post-update-cmd`. The callback autoloads — the wrapper pulls boost-core transitively — so the hook runs and reports success, but it invokes the bare `vendor/bin/boost sync`, which bypasses the wrapper's injection pipeline and syncs a smaller skill set without the `laravel/boost` bundled skills. Silent under-sync, not a crash. The fix forks on wrapper presence, the same way the two rows above do: with `sandermuller/project-boost-laravel` in `require-dev`, replace both entries with the guarded one-liner; without the wrapper, REMOVE both entries (the artisan command would not exist), leaving the arrays' other handlers in place. See `$REPO_INIT_HOME/references/composer-scripts.md`, `laravel-project` section.
- [ ] **PHP floor below the category floor in `require.php`** (`^8.4` for a package, `^8.6` for `laravel-project`): NON-CANONICAL. The bump is ATOMIC with dropping `rector/type-perfect` and `symplify/phpstan-extensions` — both successors need PHP `^8.4`. See `$REPO_INIT_HOME/references/version-defaults.md` "PHP".
- [ ] `composer.lock` NOT committed: for laravel-project the lockfile IS committed (Laravel convention — apps pin deps). If missing, suggest committing.
- [ ] Two managed blocks in `.gitattributes`.
- [ ] **`'laravel'` missing from `withTags(...)`** (MEDIUM severity, DRIFT; only with the wrapper): neither `'laravel'` nor `Tag::Laravel` is listed, so the tag filter drops the injected `laravel/boost` skills tagged `laravel` (for example `laravel-best-practices`). Fix = add it.
- [ ] **`'voice'` missing from `withTags(...)` in the boost config** (MEDIUM severity, DRIFT; only when the app carries `sandermuller/project-boost-laravel`): the tag ships `sandermuller/boost-skills`' writing-voice guideline into `AGENTS.md`. It is structural, not a knob — see `$REPO_INIT_HOME/references/placeholder-rules.md` (`__SKILL_TAGS__`). A config with NO `withTags(...)` call is the same finding. Fix = add `'voice'` to the array, ensure `sandermuller/boost-skills` is at `^2.27.0` and in `withAllowedVendors()`, then run `php artisan project-boost:sync`.
- [ ] **`sandermuller/boost-skills` installed but not in `withAllowedVendors()`** (MEDIUM severity, DRIFT): the allowlist is explicit, so none of its skills or guidelines sync. Fix = add `'sandermuller/boost-skills'` to the array.
- [ ] **Canonical remote skills** (only when the app carries `sandermuller/project-boost-laravel`): apply the "Audit findings" rows in `$REPO_INIT_HOME/references/remote-skills.md` to the boost config.
- [ ] **`php artisan boost:update` in a composer script** (MEDIUM severity, with the wrapper only): it re-seeds the guidance and skill directories the wrapper owns, so the next sync reports a takeover. Flag NON-CANONICAL; fix = remove that entry, leave the array's other handlers.
- [ ] **Inline `@php(...)` directive in Blade** (LOW severity): `grep -rnE '@php[[:blank:]]*\(' resources/views`. Canonical Blade PHP is a multi-line `@php ... @endphp` block. Pint does not format Blade, so nothing catches this except `InlinePhpDirectiveTest`. Report each hit as `file:line`. Flag NON-CANONICAL. The package setup script reports the same as `BLADE1`; report it once.

### Security canon (see `$REPO_INIT_HOME/references/laravel-security-canon.md`)

- [ ] **`config/session.php` security flag read from `env()`** (HIGH severity): `encrypt`, `secure`, `http_only`, and `partitioned` MUST each be the literal `true`. An `env()` call fails open — a missing key or an un-updated `.env` silently downgrades the app. Flag each key that is not a literal `true`, including a safe-defaulting one such as mijntp's `env('SESSION_SECURE_COOKIE', true)`.
- [ ] **`same_site => 'strict'`** (MEDIUM severity): breaks return-from-redirect login flows (OAuth, SAML, payment providers). Canonical is `'lax'`, or `'none'` for an app framed cross-origin. `'none'` additionally requires `secure => true`; flag the pair when `'none'` is set without it.
- [ ] **Session cookie name without the environment suffix** (LOW severity): environments that share a parent domain overwrite each other's session cookie. Canonical is `session_<slug>_partitioned` plus `_<env>` for every non-production environment. Do NOT push a rename on a live app unless the cookie flags change in the same pass — a rename logs every session out.
- [ ] **`SESSION_ENCRYPT` / `SESSION_SECURE_COOKIE` in `.env.example`** (LOW severity): both are real framework knobs, so a line left in `.env.example` against a config that hard-codes the value reads as a knob that still works. Only a finding once the published config hard-codes the flag. collectiq ships `SESSION_ENCRYPT=false` against a hard-coded `true`. Fix = remove the key.
- [ ] **`config/hsts.php` values** (MEDIUM severity): `max-age` 31536000, `includeSubdomains` `true`, `preload` `true`. Before recommending `preload => true` on an app that does not have it, confirm every subdomain serves HTTPS — preload-list removal takes months.
- [ ] **Security middleware registered on the `web` group only** (MEDIUM severity): `SecurityHeaders` and `StrictTransportSecurity` go in `$middleware->append([...])` (or the global `$middleware` array on the Laravel 10 `Kernel` layout), so API and webhook responses carry the headers too. Flag a `->web(append: [...])` registration.
- [ ] **`mazedlx/feature-policy` / `AddFeaturePolicyHeaders`** (LOW severity): `Feature-Policy` is the deprecated predecessor of `Permissions-Policy` and no current browser reads it. hihaho still carries it. Fix = drop the package and set `Permissions-Policy` as a header string in `SecurityHeaders`.
- [ ] **`config/cors.php` with `allowed_origins => ['*']` AND `supports_credentials => true`** (HIGH severity): a session-theft primitive, and browsers reject the combination anyway. An app that needs credentials must list its origins.
- [ ] **`ApplicationIntegrityTest` that asserts no absent header** (LOW severity): `assertHeaderMissing('Access-Control-Allow-Origin')` on a non-CORS request is what catches a wildcard CORS config. A test that only asserts present headers misses it.
- [ ] **`config/app.php` `debug`** (HIGH severity): the value must be cast to `bool` and default to `false`. Both the inline `(bool) env('APP_DEBUG', false)` shape and hihaho's assign-`false`-then-override shape are canonical. Flag a default of `true` or a missing cast.
- [ ] **`config/hashing.php` lowering the bcrypt rounds** (LOW severity): only applies when the app publishes the file. The framework default is already `env('BCRYPT_ROUNDS', 12)`, so an unpublished `config/hashing.php` is canonical and is NOT a finding. Flag only a published file that sets fewer than 12 rounds or turns `verify` off.

### richter (see `$REPO_INIT_HOME/references/laravel-richter.md`)

- [ ] **`config/richter.php` missing** (MEDIUM severity, DRIFT): richter then uses its defaults, `origin/main` included.
- [ ] **`default_base` is not the branch that pull requests target** (HIGH severity): compare it with `git symbolic-ref --short refs/remotes/origin/HEAD`, and ask when pull requests target another branch. Every report uses the wrong diff otherwise.
- [ ] **`frontend.roots` names no folder that exists**, or is empty while the app has frontend source (LOW severity).
- [ ] **A `tests.tooling_packages` entry that a test or a service provider loads** (MEDIUM severity): richter refuses an entry that it sees in code, config or tests, but it cannot see every way to load a package, for example `class_exists()` in the framework.
- [ ] **`risk_thresholds` is set** (LOW severity): richter does not read it.
- [ ] **`sandermuller/richter` not in `withAllowedVendors()`** (MEDIUM severity; only with `sandermuller/project-boost-laravel`): its skills do not sync.
- [ ] **No `richter` server in `.mcp.json`** (LOW severity).
- The CI workflow is optional. When no workflow runs `richter:detect-changes`, report it as informational, never as MISSING.

### Local Sentry receiver (see `$REPO_INIT_HOME/references/laravel-local-sentry.md`)

Only when `sentry/sentry-laravel` is in `require`. Without it, report one informational line ("no Sentry SDK; the local receiver does not apply") and skip this section. Never report the missing package as MISSING.

- [ ] **Version floors** (MEDIUM severity): the floors in the reference table "Version floors" (read the installed versions from `composer.lock`). On sentry-php 5, report the section as NEEDS-CONFIRMATION and stop: 5.0 removes `spotlight_url`.
- [ ] **`config/sentry.php` without the local receiver** (MEDIUM severity): `spotlight` must be `env('SENTRY_SPOTLIGHT', env('APP_ENV') === 'local' && ! env('SENTRY_LARAVEL_DSN', env('SENTRY_DSN'))) === true` (directly or through a variable), `spotlight_url` must read `env('SENTRY_SPOTLIGHT_URL', ...)`, and `server_name` must be `basename(base_path())` only when Spotlight is on. Flag a commented-out `spotlight` line, a default that ignores the DSN (a local checkout with a real DSN then sends each event to sentry.io and to the receiver), a `spotlight` that can be a string (the SDK then does not boot without a DSN), a `spotlight_url` without `env()`, and a default on port 8969. Do not flag a default other than `http://localhost:8979`: the receiver URL can change, and `SENTRY_SPOTLIGHT_URL` is the one place to change it.
- [ ] **No error path to the receiver** (MEDIUM severity): find how errors reach Sentry. When a `sentry` log channel joins the stack only under a DSN condition (`$sentryEnabled` in hihaho and mijntp), flag that condition when it does not also accept Spotlight. An app that calls `Integration::handles($exceptions)` in `bootstrap/app.php` needs no `logging.php` change.
- [ ] **`sentry` log channel below `warning` in local** (MEDIUM severity; only when the channel joins the stack under Spotlight): a `level` that resolves to `debug` or `info` locally, for example `env('LOG_LEVEL', 'debug')`, sends each log line as an event: a cost per line, and noise in the stream.
- [ ] **Exceptions reported twice** (MEDIUM severity): the app calls `Integration::handles($exceptions)` AND a `sentry` log channel at `error` or lower joins the stack. The handler and the channel can then each send the same exception. No reference app has both paths, so this is NEEDS-CONFIRMATION: report one exception and count the events with `node tools/verify/sentry-events.mjs --since 5m`. Keep one path when it arrives twice.
- [ ] **No `workspace` / `agent_peer` Context** (LOW severity): MISSING when no code adds both Context keys under the Spotlight + local guard. Any class is fine; `stubs/laravel-local-sentry/app/Providers/LocalSentryServiceProvider.php` is the canonical shape.
- [ ] **Provider registered twice** (MEDIUM severity): `LocalSentryServiceProvider` in both `bootstrap/providers.php` and the `providers` array of `config/app.php`. It must be in the one place the app uses.
- [ ] **`tools/verify/sentry-events.mjs` missing** (LOW severity): MISSING.
- [ ] **`phpunit.xml` without `SENTRY_SPOTLIGHT=false`** (LOW severity): a `.env` with `SENTRY_SPOTLIGHT=true` then turns Spotlight on in the test suite. Also flag an uncommented, empty `SENTRY_SPOTLIGHT=` in `.env.example`: it turns Spotlight off.
- [ ] **`composer sentry` script** (LOW severity): MISSING when `scripts.sentry` is absent. NON-CANONICAL when it lacks `Composer\Config::disableProcessTimeout`, `SENTRY_CLI_NO_TELEMETRY=1` or a `sentry@^4.8.0`-or-newer spec, or when its port differs from the `spotlight_url` default in `config/sentry.php`. Flag the receiver inside `composer dev`.
- [ ] **`'sentry-local'` missing from `withTags(...)`** (LOW severity; only with `sandermuller/project-boost-laravel`): without the tag (boost-skills 2.71.0 or later), the `local-sentry-events` skill from `sandermuller/boost-skills` does not sync.

## Package setup

- [ ] Run `php "$REPO_INIT_HOME/checklists/package-setup.php" .` and report each line with its ID and severity. It finds options of the installed `sandermuller/*` and `hihaho/*` packages that the repo does not use, or uses in a way that does nothing. Open the file behind a finding first, and leave it out when the "Not when" column of `$REPO_INIT_HOME/references/package-setup.md` applies. Report an `ASK` line as a question, not as drift.

## EXTRA findings

Informational. Common laravel-project extras (all legit, don't push for removal):

- Filament, Horizon, Pennant, Sentry, Nova — application deps.
- `barryvdh/laravel-debugbar`, `barryvdh/laravel-ide-helper`, `beyondcode/laravel-dump-server` — debug helpers.
- `brianium/paratest`, `mattiasgeniar/phpunit-query-count-assertions`, `worksome/request-factories` — test infrastructure.

## Report

Same format as `audit-laravel-package.md` §Report. Conversation-scoped.

## What's next

- User wants to apply fixes: open `$REPO_INIT_HOME/phases/upgrade-laravel-project.md`.
- User wants to defer or is done: stop.
