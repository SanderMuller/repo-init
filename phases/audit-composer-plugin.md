# Audit: composer-plugin

Read-only check of an existing `composer-plugin` repo (framework-agnostic Composer plugin) against the canonical baseline.

## Pre-flight

Run `$REPO_INIT_HOME/checklists/preflight.md`.

Verify detection per `$REPO_INIT_HOME/references/detection-rules.md`: target has `type: composer-plugin`. If `type:` is `library` or absent, this is `php-package` — re-route to `audit-php-package.md`.

## Opt-in confirmation

Detect sub-flags from the plugin's `src/`:

- **`command-provider`** — auto-`y` if the class named in `extra.class` implements `Composer\Plugin\Capable` AND `getCapabilities()` returns `CommandProvider::class`. Otherwise auto-`N`.
- **`event-subscriber`** — auto-`y` if the class named in `extra.class` implements `Composer\EventDispatcher\EventSubscriberInterface`. Otherwise auto-`N`.
- **`boost-skill-provider`** — auto-`y` if `resources/boost/skills/` dir exists. Otherwise auto-`N`.
- **`runtime-api`** — auto-`y` if `composer-runtime-api` is already in `require` OR source uses `Composer\InstalledVersions`. Otherwise auto-`N`.

Detect `test-framework` from existing deps (`pestphp/pest` vs `phpunit/phpunit`).

## MISSING files

**Shared:**

- [ ] `.editorconfig`
- [ ] `.gitattributes` (with package-boost managed block)
- [ ] `.gitignore`
- [ ] `.config/boost.php` (boost-core agent config — pins claude-code / copilot / codex; canonical location, boost-core ≥ 0.17). A legacy root `boost.php` does NOT satisfy this — see NON-CANONICAL findings (it is flagged as drift to migrate).
- [ ] `pint.json`
- [ ] `phpstan.neon.dist` (a hand-written `phpstan.neon` counts as present)
- [ ] `phpstan.php` — only when the repo uses `sandermuller/phpstan-preset`
- [ ] `phpstan-baseline.neon`
- [ ] `rector.php`
- [ ] `phpunit.xml` (if test-framework=phpunit) OR `tests/Pest.php` (if pest)
- [ ] 6 shared workflows (`phpstan.yml`, `pint-check.yml`, `rector-check.yml`, `cache-prune.yml`, `zizmor.yml`, `update-changelog.yml`) + `.github/scripts/prepend-changelog.sh` + `run-tests.yml` (PHP-only matrix, no Laravel axis)
- [ ] `.github/zizmor.yml` (zizmor rule config)
- [ ] `.github/dependabot.yml`

**Per-category exclusion**: `.mcp.json` from the shared stub set is SKIPPED for `composer-plugin`. The canonical `.mcp.json` ships a Laravel/testbench MCP server config (`vendor/bin/testbench boost:mcp`) which has no equivalent for framework-agnostic Composer plugins. Don't flag MISSING.

**Category-specific (composer-plugin):**

- [ ] `composer.json` with `type: composer-plugin`
- [ ] `composer.json` `extra.class` set to a FQCN
- [ ] `src/Plugin.php` (or whatever `extra.class` resolves to) — implements `Composer\Plugin\PluginInterface`

## MISSING runtime deps (must be in `require`)

- [ ] `composer-plugin-api: ^2.6` (the contract version the plugin targets). If absent, plugin won't be recognized as a composer plugin by Composer 2.6+. Flag MISSING.

If sub-flag `runtime-api` is `y`:

- [ ] `composer-runtime-api: ^2.2`

## MISSING dev deps (must be in `require-dev`)

**Follow `$REPO_INIT_HOME/references/shared-dev-deps.md#audit-verification-protocol-mandatory`.** Every bullet below gets an explicit PRESENT/MISSING verdict. Skimming is the failure mode.

Apply per-category exclusions for `composer-plugin`: DROP `orchestra/testbench` (plugins don't fit testbench). `composer-plugin` is a framework-agnostic Composer package, so it DOES get `sandermuller/package-boost-php` like the other agnostic categories (the pre-0.5.0 exclusion that dropped it was removed in repo-init 0.5.0).

From `$REPO_INIT_HOME/references/per-category-deps.md#composer-plugin` MANDATORY:

- [ ] `composer/composer: ^2.6` (for BaseCommand parent class, type hints, test fixtures — dev-only; never promote to `require`)

Plus shared (minus exclusions above):

- [ ] `laravel/pao`
- [ ] `laravel/pint`
- [ ] `sandermuller/phpstan-preset: ^2.4.3` — the shared PHPStan config. With the preset, none of the nine packages that it brings is MISSING, and a direct entry in `require-dev` is NON-CANONICAL (LOW) unless the repo pins it narrower on purpose. Without the preset, report it as MISSING (MEDIUM, DRIFT), and also give each of the nine its own PRESENT/MISSING verdict (`tomasvotruba/type-coverage` at `^2.3`; `phpstan/phpstan` only when no other package brings it; `phpstan/phpstan-mockery` only when the repo has `mockery/mockery`). See `$REPO_INIT_HOME/references/shared-dev-deps.md` "PHPStan preset dep".
- [ ] `rector/rector`
- [ ] `sandermuller/rector-preset: ^2.9.1` — the shared Rector config. Each preset release caps `rector/rector` at its own minor, so `^` moves both together. A `~X.Y.Z` constraint is NON-CANONICAL: it holds Rector on one minor. A caret below `^2.9.1` is NON-CANONICAL too: it lets a lowest-version install pick 2.9.0, which drops the Laravel sets on Rector 2.9.5 and later. Fix = `^2.9.1`, or `^X.Y` at the installed minor when that is higher. See `$REPO_INIT_HOME/references/rector-config.md`.
- [ ] `symplify/phpstan-rules: ^14.19` — a constraint that can resolve below 14.19 does NOT count (no error formatter before 14.11; the `modern` and `collections` switches below need 14.19). The preset turns the rule sets off. In a hand-written config, `phpstan.neon.dist` sets `parameters.symplify.<set>: false` for all ten default-on sets — any missing = NON-CANONICAL (HIGH: the constraint resolves 14.19+, so a missing set runs; a block that has the 14.17 eight but lacks `modern` and `collections` is the common case). See `$REPO_INIT_HOME/references/phpstan-config.md` "Symplify rules". `symplify/phpstan-extensions` anywhere = NON-CANONICAL, it is abandoned upstream and superseded. See `$REPO_INIT_HOME/references/shared-dev-deps.md` "Symplify formatter dep".
- [ ] `nunomaduro/collision`
- [ ] `sandermuller/package-boost-php`
- [ ] `sandermuller/boost-skills` — canonical floor `^2.27.0`, the version that ships the voice guideline the always-on `voice` tag needs. A constraint that can resolve below 2.27.0 does NOT count: flag it NON-CANONICAL on its own, even when `'voice'` is already in `withTags([...])` (the tag is a silent no-op there). See the voice-tag finding below.
- [ ] `stolt/php-lean`

Test-framework split:

- pest: `pestphp/pest: ^5.0`, `pestphp/pest-plugin-arch: ^5.0`, `pestphp/pest-plugin-rector: ^5.0`, `pestphp/pest-plugin-phpstan: ^5.0`, `pestphp/pest-plugin-agent: ^5.0`. (NOT `pestphp/pest-plugin-laravel` — this is framework-agnostic.) Pest 5 requires PHP `^8.4`, so a `pest` repo on a `^8.3` floor is NON-CANONICAL — see the Pest findings below. `mrpunyapal/rector-pest` present = NON-CANONICAL (replaced by `pestphp/pest-plugin-rector`).
- phpunit: `phpunit/phpunit`.

## MISSING composer.json scripts

**Follow `$REPO_INIT_HOME/references/composer-scripts.md#audit-verification-protocol-mandatory`.** Every key below gets an explicit PRESENT / MISSING / MISMATCH verdict. Skimming is the failure mode — see the laravel-package upgrade incident (2026-05-25) where the agent shipped Windows-broken `post-install-cmd` and no `post-update-cmd` because it inferred the canonical block from training data.

Baseline minus `sync-ai` + composer-plugin additions (11 keys). The composer-plugin stub deliberately omits `sync-ai` — `post-install-cmd` / `post-update-cmd` already trigger boost sync via the PHP callback:

- [ ] `phpstan` → `vendor/bin/phpstan analyse --memory-limit=2G`
- [ ] `phpstan-simplified` → `vendor/bin/phpstan analyse --memory-limit=2G --error-format symplify`
- [ ] `phpstan-clear-cache` → `vendor/bin/phpstan clear-result-cache`
- [ ] `format` → `vendor/bin/pint`
- [ ] `rector` → `vendor/bin/rector process`
- [ ] `test` → `vendor/bin/pest` (or `vendor/bin/phpunit` if `test-framework=phpunit`)
- [ ] `test-coverage` → `vendor/bin/pest --coverage` (or `vendor/bin/phpunit --coverage-html=coverage`)
- [ ] `validate-gitattributes` → `vendor/bin/php-lean lint`
- [ ] `qa` → `["@rector", "@format", "@phpstan-simplified", "@validate-gitattributes"]`
- [ ] `post-install-cmd` → `["SanderMuller\\PackageBoostPhp\\Scripts\\AutoSync::run"]`
- [ ] `post-update-cmd` → `["SanderMuller\\PackageBoostPhp\\Scripts\\AutoSync::run"]`
- [ ] **Floor coupling (ATOMIC)**: if either hook above is MISSING or MISMATCH, the fix MUST also bump `sandermuller/package-boost-php` in `require-dev` to `^1.0` (repo-init's canonical floor) in the same change — the façade class ships from 0.16.0, so a pre-0.16 floor leaves the autosync hook referencing a non-autoloadable class that Composer skip-warns (`class_exists()` guard) and silently no-ops; `^1.0` keeps the scaffold on the current line. See the ATOMIC rule in this category's upgrade phase.

MISMATCH cases worth HIGH severity: POSIX-shell `post-install-cmd` (Windows-broken; predates boost-core 0.6); `post-update-cmd` absent entirely.

## OUTDATED files (per merge mode)

Same logic as audit-php-package.md, with composer-plugin stub paths from `$REPO_INIT_HOME/stubs/composer-plugin/`. Apply each file's mode from `$REPO_INIT_HOME/references/upgrade-merge-modes.md`.

## NON-CANONICAL findings

- [ ] **GitHub Action not pinned to a full commit SHA** (HIGH severity when the repository setting requires pins, else MEDIUM, DRIFT): a `uses:` line in `.github/` names a tag or a branch. Check every workflow, the repo's own ones included, with the command in `$REPO_INIT_HOME/references/version-defaults.md` "GitHub Actions pins".
- [ ] **Dependabot setup incomplete** (DRIFT): compare `.github/dependabot.yml` and the repository settings with `$REPO_INIT_HOME/references/dependabot.md`. HIGH severity: Dependabot alerts or security updates are off or paused, its latest jobs all fail or are cancelled, or a critical or high alert with a fix is open for more than a week. MEDIUM: an ecosystem that the repo uses has no entry (`npm` included), an entry has no cooldown or one below 3 days (3 to 6 days is a choice of the repo, not a finding), a package source other than Packagist or npm has no `registries` entry, or Composer updates are grouped. Report a setting that the token cannot read as "not checked".
- [ ] **Pest below `^5.0`** (HIGH severity, applies only when the repo uses Pest): canonical Pest is `pestphp/pest: ^5.0` with every `pestphp/*` plugin on `^5.0`. Pest 5 requires PHP `^8.4` and PHPUnit 13, so the fix is ATOMIC — raise `require.php` to `^8.4`, raise `pestphp/*` to `^5.0`, and apply the canonical dep set in the same pass — REMOVE `rector/type-perfect`, and SET `tomasvotruba/type-coverage: ^2.3` and `symplify/phpstan-rules: ^14.19` (those two are the mandatory replacements, never dropped). Also drop every matrix cell below the repo's floor from `run-tests.yml`. See `$REPO_INIT_HOME/references/version-defaults.md` "Pest" and the matching `upgrade-<category>.md`.
- [ ] **`mrpunyapal/rector-pest` in `require-dev`** (MEDIUM severity): replaced by the first-party `pestphp/pest-plugin-rector: ^5.0`. Companion finding: `rector.php` importing `RectorPest\Set\PestSetList` or using `PestSetList::PEST_CODE_QUALITY` / `PEST_CHAIN` / `PEST_LARAVEL`. Canonical is `use Pest\Rector\Set\PestSetList;` with the single set `PestSetList::CODING_STYLE`.
- [ ] **The PHPStan config does not use `sandermuller/phpstan-preset`** (MEDIUM severity, DRIFT): `phpstan.neon.dist` holds the rules and parameters itself, instead of an include of a `phpstan.php` that returns `Preset::package()`. Flag NON-CANONICAL; fix = offer the migration in the upgrade phase. A repo on the preset skips each finding marked "hand-written config only". See `$REPO_INIT_HOME/references/phpstan-config.md` "Move to the preset".
- [ ] **`phpstan.php` on the preset is not clean** (LOW severity, DRIFT; HIGH for the first item, because PHPStan then does not read the config): a tracked `phpstan.neon` sits next to `phpstan.neon.dist`; `phpstan.php` does not end with `->build()`; it repeats a preset default; or the cache key in `phpstan.yml` does not name `phpstan.php`. Flag each one.
- [ ] **`phpstan.neon.dist` registers no Symplify rule** (MEDIUM severity, DRIFT; hand-written config only): the canonical config turns the `symplify/phpstan-rules` rule sets off (`parameters.symplify`) and registers a hand-picked list instead. Flag NON-CANONICAL when the `rules:` block is missing or short of the canonical list. Fix = add the block from `$REPO_INIT_HOME/references/phpstan-config.md` → "Symplify rules".
- [ ] **`type_coverage.constant` below 100** (LOW severity, DRIFT; hand-written config only): the canonical `phpstan.neon.dist` runs every `type_coverage` dial at 100, constants included. Both reference apps do too. Flag NON-CANONICAL; fix = `constant: 100`, then baseline what the repo cannot reach yet.
- [ ] **The PHPStan config sets `phpVersion`** (LOW severity, DRIFT): PHPStan 2 derives the analysed version range from `composer.json` `require.php` whenever `phpVersion` is null, so a declared value only adds a second source that can drift. Flag NON-CANONICAL; fix = delete the key and let `require.php` decide. See `$REPO_INIT_HOME/references/phpstan-config.md` → "PHP version".
- [ ] **`.cache` not excluded in the IDE project model** (LOW severity, ADVISORY, report only): PhpStorm indexes `.cache/` (the PHPStan and Rector cache) unless the module marks it excluded. repo-init NEVER writes under `.idea/` — see `$REPO_INIT_HOME/checklists/per-category-never-touch.md`. Report it and leave the fix to the user: right-click `.cache` → Mark Directory as → Excluded, which adds an `<excludeFolder>` to `.idea/<project>.iml`. Skip the check entirely when no `.idea/` directory exists.
- [ ] **`rector.php` does not use `sandermuller/rector-preset`** (MEDIUM severity, DRIFT): the config starts from `RectorConfig::configure()` instead of `Preset::package()`. The preset owns the cache, the parallel workers, the prepared sets, the shared skips, the paths, the composer-based sets and the extension sets, so the hand-written findings below can come back with each Rector release. Flag NON-CANONICAL; fix = offer the migration in the upgrade phase. A repo on the preset skips the hand-written findings below — the preset covers them; check only that it calls `withPhpSets()` and does not call `withPreparedSets()` or `withCache()` again. See `$REPO_INIT_HOME/references/rector-config.md`.
- [ ] **`rector.php` in the legacy closure format** (HIGH severity, DRIFT): a config shaped `return static function (RectorConfig $rectorConfig): void { $rectorConfig->sets([...]); }`, or one calling `$rectorConfig->rule()` / `->ruleWithConfiguration()` / `->paths()` / `->skip()` / `->parallel()`. Canonical is `Preset::package()` from `sandermuller/rector-preset`. `rector.php` is `notify-only` (see `$REPO_INIT_HOME/references/upgrade-merge-modes.md`), so nothing rewrites it automatically — flag NON-CANONICAL and port it by hand to the preset with the upgrade phase's migration step, carrying every existing `skip` entry across. See `$REPO_INIT_HOME/references/rector-config.md`.
- [ ] **`rector.php` calling `withPhp53Sets()` … `withPhp74Sets()`** (MEDIUM severity, DRIFT): Rector 2.6 marks every `withPhp5xSets()` / `withPhp7xSets()` method `@deprecated`. Each one now routes to `reportDeprecatedPhpSetsMethod()`, which only records the call name and adds NO rules — so the config keeps running and silently applies no PHP set. Flag NON-CANONICAL; fix = one `withPhpSets()` call naming the repo's `require.php` floor, for example `withPhpSets(php84: true)`.
- [ ] **`rector.php` passing `instanceOf:` / `if:` / `earlyReturn:` to `withPreparedSets()`** (MEDIUM severity, DRIFT): Rector 2.6 marks all three parameters `@deprecated` — the instanceof and early-return rules moved into `codeQuality`, and the `if` rules moved into `codeQuality` / `codingStyle` or were dropped. Flag NON-CANONICAL; fix = delete the three lines. `codeQuality: true` already covers them. See `$REPO_INIT_HOME/references/rector-config.md`.
- [ ] **`rector.php` does not skip `ExplicitNullableObjectInstanceRector`** (HIGH severity once `rector/rector` resolves 2.8+, DRIFT): the rule is in `codeQuality` from 2.8.0, and together with the `deadCode` rules it deleted code that still runs in a reference app (a nullable-enum guard became an `instanceof` check, then a method body became `return;`). Flag NON-CANONICAL; fix = add the skip and its `use` import, or migrate to the preset, which skips it. See `$REPO_INIT_HOME/references/rector-config.md` "Skips in the preset".
- [ ] **`rector.php` does not skip `TernaryToNullsafeCoalesceRector`** (MEDIUM severity, DRIFT): the `php80` set runs it, and its `$x?->prop ?? $d` output fails the canonical PHPStan config with `nullsafe.neverNull`. Flag NON-CANONICAL; fix = add the skip and its `use` import, or migrate to the preset, which skips it. See `$REPO_INIT_HOME/references/rector-config.md` "Skips in the preset".
- [ ] **`rector.php` skips a rule that no Rector 2.8 set runs** (LOW severity, DRIFT): `EncapsedStringsToSprintfRector`, `ExplicitBoolCompareRector`, `NullToStrictStringFuncCallArgRector`, or any other `@deprecated` rule. The skip does nothing, and Rector warns "This skipped rule is never registered". Flag NON-CANONICAL; fix = delete the skip and its `use` import.
- [ ] **`rector.php` sets `containerCacheDirectory` to `./.cache/rectorContainer`** (LOW severity, DRIFT): the canon shares PHPStan's `tmpDir`, because Rector writes the same reflection cache. Flag NON-CANONICAL; fix = point the `mkdir` line and `containerCacheDirectory` at `.cache/phpstan`, then delete `.cache/rectorContainer/`.
- [ ] **`rector.php` missing a `withComposerBased(...)` flag the repo qualifies for** (MEDIUM severity, DRIFT): `withComposerBased()` is the only builder path that pushes `PHPUnitSetList::COMPOSER_BASED` / `LaravelSetList::COMPOSER_BASED` into the set list, and `withSetProviders()` is `@deprecated` in favour of it. Each flag is conditional: `phpunit: true` on a PHPUnit repo ONLY (its rules rewrite `TestCase` subclasses, which a Pest suite does not have), `laravel: true` on `laravel-project` ONLY. Flag NON-CANONICAL when a flag the repo qualifies for is absent, AND when a flag it does not qualify for is present. A repo that qualifies for neither omits the call — an argument-less `withComposerBased()` registers nothing. See `$REPO_INIT_HOME/references/rector-config.md`. Flag NON-CANONICAL; fix = add `->withComposerBased(phpunit: true)`.
- [ ] **`tests/Pest.php` without `pest()->tia()->locally()`** (LOW severity, applies only when the repo uses Pest): the Tia engine re-runs only the tests a change touched, on developer machines only. Fix = add the call to `tests/Pest.php`. Do NOT add `--tia` to any composer script or CI step. See `$REPO_INIT_HOME/references/pest-vs-phpunit.md` "Tia engine".
- [ ] **`stolt/lean-package-validator` in `require-dev`** (MEDIUM severity, applies only when the repo carries it): the package is abandoned, and its successor is `stolt/php-lean`. Flag NON-CANONICAL. Fix = replace it with `stolt/php-lean: ^0.9.3` and set the `validate-gitattributes` script to `vendor/bin/php-lean lint`.

- [ ] **`rector/type-perfect` present alongside a `tomasvotruba/type-coverage` constraint that can resolve to >= 2.3** (HIGH severity, PHPStan does not boot): `tomasvotruba/type-coverage` 2.3.0 absorbed type-perfect and now includes `packages/type-perfect/config/extension.neon` itself. With both installed, `phpstan/extension-installer` includes that file twice and PHPStan aborts at startup on the duplicate `MethodNodeAnalyser` service. Composer resolves against the **runtime** PHP, not `require.php` — so an uncapped `^2.2` (what every repo scaffolded before this rule landed carries) was green on a PHP 8.3 CI cell and is dead on 8.4. Flag NON-CANONICAL: remove `rector/type-perfect` and move to `tomasvotruba/type-coverage: ^2.3`. A repo below the `^8.4` floor cannot take that move — both successors need PHP `^8.4` — so the floor bump is part of the same atomic pass. The fix is ATOMIC — see the matching `upgrade-<category>.md`.

- [ ] **`minimum-stability` / `prefer-stable`** (LOW severity; MEDIUM if the package has downstream / production dependents): canonical `composer.json` declares `"minimum-stability": "stable"` and `"prefer-stable": true` (see `references/version-defaults.md`). Flag NON-CANONICAL if either key is absent, if `prefer-stable` is not `true`, or if `minimum-stability` is looser than `stable` (`dev` / `alpha` / `beta` / `RC`). **`stable` is the default expectation — recommend tightening to it.** A looser `minimum-stability` (typically `dev` + `prefer-stable: true`) is an allowed *but justified* exception, NOT a free pass: legitimate only when the package is actively co-developed against UNRELEASED sibling packages and the author deliberately opted in. Being on `0.x` is **not** by itself a justification — and a package with downstream / production dependents should lean `stable` (`prefer-stable` narrows but does not remove the risk of resolving unreleased code into a tagged release). Default recommendation: tighten to `stable` unless the author confirms an active co-development reason to keep `dev`. Fix via the matching `upgrade-<category>.md`; never loosen a passing `stable` baseline.
- [ ] **Legacy root `boost.php` (boost config not under `.config/`)** (MEDIUM severity, DRIFT): boost-core ≥ 0.17's canonical location is `.config/boost.php`. A root `boost.php` still works but is non-canonical. Flag NON-CANONICAL; suggest migration via `phases/upgrade-composer-plugin.md` (MOVE the file — never copy).
- [ ] **BOTH `.config/boost.php` AND root `boost.php` present** (HIGH severity, URGENT): two configs is a hard error in boost-core ≥ 0.17 (`AmbiguousBoostConfigException`) — `vendor/bin/boost sync` / `install` / any config resolve will throw. Flag NON-CANONICAL; fix = remove the root `boost.php`, keep `.config/boost.php`.
- [ ] **Variadic `withTags(...)` / `withAgents(...)` in the boost config** (HIGH severity, DRIFT): boost-core 0.20 made every `BoostConfig` builder method take a single `array`. A pre-0.20 variadic call (`->withTags(Tag::Php, Tag::Github)`) throws when `boost.php` / `.config/boost.php` loads under boost-core ≥ 0.20 (`TypeError` on 0.20–0.22; catchable `InvalidBoostConfigException` on ≥ 0.23) — `composer install`/`update` autosync and every `boost` command fail. Flag NON-CANONICAL; fix = wrap the arguments in brackets (`->withTags([...])`). `boost sync` cannot auto-migrate it (loading the config runs the call first); `upgrade-<category>` does the hand-edit. Especially relevant when bumping the boost floor to the `1.x` line, which crosses 0.20.
- [ ] **`'voice'` missing from `withTags(...)` in the boost config** (MEDIUM severity, DRIFT): the canonical setup keeps the `voice` tag on in EVERY repo that carries `sandermuller/boost-skills` — the tag ships that package's writing-voice guideline (`resources/boost/guidelines/voice.md`, mapped to `voice` in its `resources/boost/guidelines/.boost-tags.yaml`). Without the tag the guideline never syncs into `AGENTS.md` / `CLAUDE.md`. It is structural, not a knob — see `$REPO_INIT_HOME/references/placeholder-rules.md` (`__SKILL_TAGS__`). Flag NON-CANONICAL; fix = add `'voice'` to the `withTags([...])` array and re-run `vendor/bin/boost sync`. **A config with NO `withTags(...)` call at all is the same finding** — `vendor/bin/boost install` removes the call when the operator selects no tags (`BoostConfigWriter`, empty-tags branch), so an absent call is drift, not an opt-out; fix = add `->withTags(['voice'])` to the chain. **Floor coupling:** the tag resolves to nothing unless the installed `sandermuller/boost-skills` ships the guideline — the same change MUST ensure the `require-dev` constraint is `^2.27.0` (repo-init's canonical floor).
- [ ] **Canonical remote skills**: apply the "Audit findings" rows in `$REPO_INIT_HOME/references/remote-skills.md` to the boost config.
- [ ] **`config.allow-plugins` lists `sandermuller/package-boost-php`** (MEDIUM severity, stale post package-boost-php 0.9.0): from `sandermuller/package-boost-php` 0.9.0, the package is `type: library` (dropped the Composer plugin; subcommands moved to `vendor/bin/package-boost-php`). The `sandermuller/package-boost-php: true` entry is a leftover from pre-0.9.0 scaffolds — Composer ignores it, harmless but stale. Flag NON-CANONICAL; suggest removal. (Distinct from the self-allow rule below, which still applies.)
- [ ] **`config.allow-plugins` lists `sandermuller/boost-core`** (MEDIUM severity, stale post boost-core 0.6.0): boost-core is `type: library` from 0.6.0, no longer a composer-plugin. The `sandermuller/boost-core: true` entry is a leftover from pre-0.6.0 scaffolds — Composer ignores it, harmless but stale. Flag NON-CANONICAL; suggest removal.
- [ ] `composer.lock` committed (libraries should not commit lockfiles).
- [ ] **`extra.class` missing** (HIGH severity): Composer rejects the plugin at install time with "no class found". Flag NON-CANONICAL.
- [ ] **`extra.class` points to a class that does NOT exist in autoload** (HIGH severity): grep PSR-4 mapping + verify file. If class missing or namespace mismatched, plugin won't load.
- [ ] **`extra.class` resolves to a class that does NOT implement `PluginInterface`** (HIGH severity): Composer rejects at activation.
- [ ] **`composer/composer` in `require` instead of `require-dev`** (HIGH severity): pulls Composer at runtime into consumers (~5 MB bloat + transitive). Flag NON-CANONICAL; move to require-dev.
- [ ] **Self-allow missing in `config.allow-plugins`** (MEDIUM severity): if the plugin has itself in `require-dev` for dogfooding (common pattern), or if any other composer-plugin is in deps, those entries MUST be in `config.allow-plugins`. Otherwise `composer install` here errors with "blocked by allow-plugins config". Flag missing entries.
- [ ] **`command-provider` shape declared but commands extend wrong parent** (HIGH severity, only when sub-flag `command-provider=y`): Composer's CommandProvider capability validates instances are `Composer\Command\BaseCommand`. If commands extend plain `Symfony\Component\Console\Command\Command`, plugin throws "invalid value, we expected an array of Composer\Command\BaseCommand objects" at install. Verify: `getCommands()` returns `Composer\Command\BaseCommand` instances.
- [ ] **`event-subscriber` shape declared but `getSubscribedEvents()` returns empty array** (LOW severity, only when sub-flag `event-subscriber=y`): plugin will load silently but hook nothing. Flag as suspicious — confirm intent.
- [ ] **PHPUnit cache rules** (if a `phpunit.xml` is present — Pest reuses PHPUnit's config, so these rules apply to Pest repos too; see `phpunit-config.md` Pest exception): apply `$REPO_INIT_HOME/references/phpunit-config.md` Audit-rule section — flag `.phpunit.cache/` at root, missing/wrong `cacheDirectory` attribute in `phpunit.xml`, committed `.phpunit.cache`.
- [ ] **CI path filter drift — `phpstan.yml`** (MEDIUM severity): grep `.github/workflows/phpstan.yml` `paths:` blocks under `push` and `pull_request`; both MUST include `composer.json` AND `composer.lock`. Flag NON-CANONICAL if either missing.
- [ ] **CI runs twice per pull request** (MEDIUM severity): in each `.github/workflows/*.yml` with a `pull_request` trigger, the `push` trigger MUST have a `branches:` list with only the default branch (or a `tags:` list). Without it, a push to a pull request branch starts the workflow for both events, and `concurrency` does not cancel either run because their refs differ. Flag NON-CANONICAL if missing.
- [ ] **Action updates run the full test matrix** (LOW severity): `run-tests.yml` has a matrix of 4 or more jobs and no `scope` job. A new version of `setup-php` or `checkout` then runs every PHP version. Flag OUTDATED against `$REPO_INIT_HOME/stubs/composer-plugin/.github/workflows/run-tests.yml`. Skip a private repo with a small matrix: GitHub bills the extra job as a full minute on every run.
- [ ] **`.gitattributes` managed block missing `.ai/ export-ignore`** (MEDIUM severity): per `$REPO_INIT_HOME/references/gitattributes-managed-block.md`, `.ai/` is the boost SOURCE/authoring dir and MUST be in the managed block. Without it, `boost sync`-populated dev skills leak into the published Composer archive. Flag NON-CANONICAL.
- [ ] `larastan/larastan` in `require-dev` for a composer-plugin — Laravel-aware deps don't belong in a framework-agnostic plugin. Flag and ask: "does this plugin actually need Laravel runtime? Most composer plugins don't."
- [ ] `illuminate/*` in `require` — same. composer-plugin is framework-agnostic by definition; flag as misalignment.
- [ ] `orchestra/testbench` in `require-dev` — composer-plugin category excludes testbench (no Laravel runtime to bootstrap). Flag NON-CANONICAL; suggest removal.
- [ ] **PHP floor below the category floor in `require.php`** (`^8.4` for a package, `^8.6` for `laravel-project`): NON-CANONICAL. The bump is ATOMIC with dropping `rector/type-perfect` and `symplify/phpstan-extensions` — both successors need PHP `^8.4`. See `$REPO_INIT_HOME/references/version-defaults.md` "PHP".
- [ ] **`phpunit.xml.dist` committed (with `.dist` suffix)**: canonical baseline ships `phpunit.xml` (no `.dist`). Flag NON-CANONICAL.
- [ ] Missing `validate-gitattributes` script in `composer.json` — composer-plugin should have it (same lean-archive reasoning as php-package).
- [ ] **POSIX-shell `post-install-cmd` / `post-update-cmd`** (HIGH severity): if either script's value is a shell conditional like `if [ "$COMPOSER_DEV_MODE" = "1" ]; then vendor/bin/boost sync; fi` (or older `vendor/bin/testbench package-boost:sync`), it is Windows-broken and predates boost-core 0.6's PHP callback. Canonical is the array `["SanderMuller\\PackageBoostPhp\\Scripts\\AutoSync::run"]` for BOTH keys. Flag NON-CANONICAL; suggest the merge-keys replace via `phases/upgrade-composer-plugin.md`.
- [ ] **`.lpv` line ends in `/`, or `.lpv` does not list itself** (MEDIUM severity): the validator joins the lines into one glob and appends `*`, so `tests/` becomes `tests/*`. The check then asks for an export-ignore line for every path inside `tests/` and fails, although the archive is lean. Without its own line, `.lpv` ships in the archive. Flag NON-CANONICAL. Fix = remove the trailing slashes, add a `.lpv` line, and add `.lpv export-ignore` to the managed block.
- [ ] `.lpv` exists but no `vendor/bin/php-lean lint` clean.
- [ ] **`.gitattributes` package-boost managed block MISSING** (HIGH severity): without it, `composer archive` ships local-only files. Flag NON-CANONICAL.
- [ ] **README badge row MISSING or incomplete** (HIGH severity): the first 30 lines of `README.md` MUST contain the canonical badge set — Packagist version, run-tests CI status, Total Downloads, License — each on its own line, all using `?style=flat-square` on shields.io URLs. Any missing → flag NON-CANONICAL with the specific badge(s) absent.

## Package setup

- [ ] Run `php "$REPO_INIT_HOME/checklists/package-setup.php" .` and report each line with its ID and severity. It finds options of the installed `sandermuller/*` and `hihaho/*` packages that the repo does not use, or uses in a way that does nothing. Open the file behind a finding first, and leave it out when the "Not when" column of `$REPO_INIT_HOME/references/package-setup.md` applies. Report an `ASK` line as a question, not as drift.

## EXTRA findings

Informational. Example: plugin ships its own `bin/<binary>` for standalone invocation (e.g. `sandermuller/boost-core` ships `bin/boost`) — legitimate when the plugin also offers a standalone CLI surface. Don't flag. If present alongside `command-provider=y`, note: the standalone bin and the plugin command path should share a CommandRegistry to avoid drift.

## Report

Same format as audit-php-package.md. Conversation-scoped.

## What's next

- Apply fixes: `phases/upgrade-composer-plugin.md`.
- Defer / done: stop.
