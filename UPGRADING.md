# Upgrading

Per-major / per-minor upgrade notes for `sandermuller/repo-init`. Each section is anchored so release notes can deep-link to the relevant breaking-change explanation.

> **Every version constraint below is historical — it records the floor that shipped in that release, not the current one.** Never copy a constraint out of this file into a target repo. The live canonical floors are `references/shared-dev-deps.md`, `references/per-category-deps.md` (+ `.yml`), and the `stubs/` `composer.json` files; the phase files cite those.

## From 0.x to 0.x (pre-1.0 cadence — historical)

Pre-`1.0.0` releases (0.1.0 through 0.8.x) introduced breaking changes in MINOR bumps; each is documented in the CHANGELOG and the per-version-pair sections below. From 1.0.0 onward repo-init follows standard SemVer: breaking changes ship as MAJOR only, additive as MINOR, fixes as PATCH.

To upgrade:

```bash
composer global update sandermuller/repo-init
```

The `post-update-cmd` hook re-syncs the skill into `~/.claude/skills/sandermuller__repo-init/`. If a stub or reference doc shape changed in a way that affects in-flight workflows, re-running `audit` on already-set-up repos will surface the new MISSING / NON-CANONICAL findings.

> **From 0.8.0 onward** there is no install-time auto-sync — boost-core 0.6.0 removed the Composer plugin. After every `composer global update sandermuller/repo-init`, run `composer global exec -- boost sync --scope=user --all` to refresh the user-scope skill dirs. See the `0.7.x → 0.8.0` section below.

---

## 1.33.x → 1.34.0 (Rector cache after a failed run)

Additive for repo-init itself — `composer global update sandermuller/repo-init`. Re-run `audit` and `upgrade` on each repo.

- **`rector-check.yml` saves the Rector cache after a failed run on `main` too.** Before, a failure after a package or config change left every pull request without a cache until a run passed. The workflow is replace-mode, so the upgrade phase rewrites it. A run with a Rector warning still saves nothing, because the next run could then pass without showing that warning.
- **Audit reports other workflows with the same gap as `RECTOR9`.** This includes a combined `actions/cache` step, which never saves after a failure. See `references/ci-costs.md` "Rector cache after a failed run" for the condition to use.

---

## 1.32.x → 1.33.0 (package setup check, fewer CI runs)

Additive for repo-init itself — `composer global update sandermuller/repo-init`. Re-run `audit` and `upgrade` on each repo.

- **Audit and upgrade check how a repo uses the `sandermuller/*` and `hihaho/*` packages.** A read-only PHP script prints each finding with an ID. An upgrade shows the diff for a `FIX` and asks first for an `ASK`. See `references/package-setup.md`.
- **`sandermuller/laravel-fluent-validation` floor is `^1.60.0`** for `laravel-project`. Before 1.60.0, a crafted key can skip a wildcard rule such as `items.*.price`. There is no advisory, so Dependabot does not report it.
- **CI runs once per pull request.** The `push` trigger of the stub workflows is only for `main`. A branch without a pull request gets no CI.
- **An update of only action versions runs one test combination** in the package categories. When branch protection requires jobs of the matrix, those names are not reported on such a pull request, so change the required checks first.
- **The `laravel-project` stub turns on `casts()` parsing and six queue rules of larastan.** They need larastan 3.12. With `calebdw/phpstan-laravel` the names differ: see `references/package-setup.md` "Queue rules".
- **`type_perfect.narrow_param` is no longer canonical.** The audit does not ask for it.
- **New for apps, optional:** ways to make CI cheaper and faster. See `references/ci-costs.md`.

---

## 1.30.x → 1.31.0 (PHPStan preset, richter)

Additive for repo-init itself — `composer global update sandermuller/repo-init`. Re-run `audit` and `upgrade` on each repo.

- **The PHPStan config comes from `sandermuller/phpstan-preset`.** `phpstan.neon.dist` loads a `phpstan.php` that calls `Preset::app()` or `Preset::package()`. The preset brings PHPStan and eight other packages, the PHPUnit and Mockery extensions included, so the stubs no longer list them. For an existing repo the upgrade asks first, compares the config before and after, and puts new findings in a separate baseline. A repo that declines keeps its own config. See `references/phpstan-config.md` "Move to the preset".
- **`hihaho/phpstan-rules` floor is `^4.4`** for `laravel-project`.
- **`laravel-project` gets `sandermuller/richter`** (`^0.92`) with a config file and an MCP server. The CI workflow is optional. See `references/laravel-richter.md`.
- **The PHPStan CI cache key includes `phpstan.php`.** Without it, CI can start from the cache of an older config.

---

## 1.30.0 → 1.30.1 (PHP 8.4 is back for packages)

Additive — `composer global update sandermuller/repo-init`.

- **The package floor is `^8.4` again.** 1.30.0 raised it to `^8.5`, which dropped a PHP version that many consumers still run. `--php=` accepts `8.4` (default), `8.5` and `8.6` for a package, and the audit no longer flags a `^8.4` package. `laravel-project` stays on `^8.6`.
- **The package stubs test PHP 8.4, 8.5 and 8.6.** A package that 1.30.0 scaffolded or upgraded to `^8.5` can go back to `^8.4`: lower `require.php`, set the workflows to `8.4` and add an `8.4` cell.

---

## 1.29.x → 1.30.0 (PHP 8.6)

Additive for repo-init itself — `composer global update sandermuller/repo-init`. Re-run `audit` on each repo.

- **Both PHP floors move up one minor, because PHP 8.6 is stable.** `laravel-project` is now `^8.6` and every package category is `^8.5`. `--php=` accepts `8.5` and `8.6`. The audit flags an existing `^8.4` package as NON-CANONICAL. Keep `^8.4` in a package whose consumers still need it.
- **The package stubs test PHP 8.5 and 8.6.** The matrix has one `8.6` cell next to the two floor cells.
- **PHPStan can analyse for PHP 8.6.** The range in `references/phpstan-config.md` is updated for PHPStan 2.4.

---

## 1.28.x → 1.29.0 (actions pinned to a commit SHA)

Additive for repo-init itself — `composer global update sandermuller/repo-init`. Re-run `audit` and `upgrade` on each repo.

- **Every GitHub Action is pinned to a full commit SHA.** The stub workflows pass when the repository setting "Require actions to be pinned to a full-length commit SHA" is on. The audit flags a tag in any workflow, the repo's own ones included.
- **`.github/zizmor.yml` no longer turns `unpinned-uses` off.** The zizmor job now fails on a tag, so pin every workflow in the same change as this file. See `references/version-defaults.md` "GitHub Actions pins".
- **A pin that differs from the stub is correct.** Dependabot updates the SHA and the release comment in each repo, and the upgrade keeps a newer pin.

---

## 1.28.1 → 1.28.2 (changelog script)

Additive — `composer global update sandermuller/repo-init`.

- **`prepend-changelog.sh` leaves hidden comments out of the changelog.** It copied the `<!-- verified-sha: ... -->` line from the release notes into `CHANGELOG.md`. Re-run `upgrade` to get the fixed script. It does not remove lines that are already there.

---

## 1.28.0 → 1.28.1 (rector-rules 1.7.3)

Additive — `composer global update sandermuller/repo-init`.

- **`hihaho/rector-rules` floor is `^1.7.3`.** That release requires `webmozart/assert` itself, so `laravel-project` no longer lists it as a dev dependency. An app that got it from 1.28.0 can remove it with `composer remove --dev webmozart/assert`, unless its own code uses it.

---

## 1.27.x → 1.28.0 (bundled rector-laravel as the default)

Additive for repo-init itself — `composer global update sandermuller/repo-init`. Re-run `audit` on a Laravel repo; the upgrade phase asks before the move.

- **Rector's bundled copy of rector-laravel is canonical.** Bootstrap no longer installs `driftingly/rector-laravel`, and the Laravel stubs require `rector/rector: ^2.9.6`. The audit flags the standalone package, because it holds Rector at 2.9.4, and the upgrade offers the move. A repo that must stay on an older Rector keeps it. See `references/rector-config.md` "rector-laravel: standalone or bundled".
- **`sandermuller/rector-preset` floor is `^2.9.1`.** That release adds the Laravel sets from the bundled copy, so the manual sets, skips and `unskip` from 1.27.0 are no longer needed. A Laravel package without `extra.laravel` providers or aliases must list the sets itself.
- **`webmozart/assert` is a `laravel-project` dev dependency.** `hihaho/rector-rules` 1.7.2 and older use it but do not require it, and the standalone rector-laravel no longer brings it in.
- **A new Laravel-aware `rector-extension` requires `rector/rector: ^2.9.6`.** Rector 2.9.5 crashes on some first-class callables.

---

## 1.26.x → 1.27.0 (fluent-validation `RULE_SET`, Rector 2.9.5, phpstan-laravel)

Additive for repo-init itself — `composer global update sandermuller/repo-init`. Re-run `audit` on a Laravel repo; the upgrade phase asks before it edits `rector.php`.

- **The stub `rector.php` adds `FluentValidationSetList::RULE_SET`** next to `SCHEMA` and `VALIDATED_INPUT`. The set rewrites an inline `Validator::make()` or `validator()` call to `RuleSet::from()`. See `references/rector-config.md` "laravel-fluent-validation sets".
- **Higher floors.** `sandermuller/laravel-fluent-validation-rector` goes from `^1.16` to `^1.21.1`, and `sandermuller/laravel-fluent-validation` from `^1.47` to `^1.48.3`, which the Rector package requires.
- **Rector 2.9.5 and later are supported without `driftingly/rector-laravel`.** That Rector bundles the package and conflicts with the standalone one. The audit accepts both arrangements, and bootstrap still installs the standalone package. A move to the bundled copy needs extra steps with `sandermuller/rector-preset` 2.9.0 and `hihaho/rector-rules` 1.7.2. See `references/rector-config.md` "rector-laravel: standalone or bundled".
- **A Laravel-aware `rector-extension` requires `rector/rector: ^2.9.5`** instead of `driftingly/rector-laravel`. An extension that has the standalone package in `require` stays valid, but keeps its consumers on Rector 2.9.4.
- **`calebdw/phpstan-laravel` is accepted in place of `larastan/larastan`.** Bootstrap still installs larastan. See `references/phpstan-config.md` "`calebdw/phpstan-laravel` in place of larastan".

---

## 1.26.0 → 1.26.1 (local Sentry receiver fixes)

Patch for repo-init itself — `composer global update sandermuller/repo-init`. Re-run `audit` on an app that applied 1.26.0.

- **Spotlight stays off by default when a DSN is set.** With 1.26.0, a local checkout with a real DSN sent each event to sentry.io and to the receiver. The `$spotlight` default in `config/sentry.php` now also checks the DSN.
- **`phpunit.xml` sets `SENTRY_SPOTLIGHT=false`**, and `.env.example` lists the keys commented out.

---

## 1.25.x → 1.26.0 (local Sentry receiver)

Additive for repo-init itself — `composer global update sandermuller/repo-init`. Re-run `audit` on a `laravel-project` that requires `sentry/sentry-laravel`; the upgrade phase asks before each change.

- **App side of the local Sentry receiver.** In local development the app sends its Sentry events to `http://localhost:8979`, and `tools/verify/sentry-events.mjs` reads the events of one checkout. The parts: edits to `config/sentry.php` and, where errors go through a log channel, `config/logging.php`; a new `LocalSentryServiceProvider` stub; the reader stub; a `composer sentry` script that starts the receiver or shows its events; and the `sentry-local` skill tag, which needs `sandermuller/boost-skills` `^2.71`. See `references/laravel-local-sentry.md`.
- **No new dependency.** repo-init does not add `sentry/sentry-laravel`, and bootstrap skips this. How a Mac keeps the receiver running is out of scope; `composer sentry` runs it in a terminal tab.
- **sentry-php 5 is not covered.** 5.0 removes `spotlight_url`.

---

## 1.24.x → 1.25.0 (rector-preset caret constraint)

Additive for repo-init itself — `composer global update sandermuller/repo-init`. Re-run `audit`; the upgrade phase asks before it changes the constraint.

- **`sandermuller/rector-preset` uses `^2.9`, not `~2.8.0`.** With a `~X.Y.0` constraint, `composer update` and `composer bump` never reach the next preset minor, so Rector also stays on one minor. Each preset release caps `rector/rector` at its own minor (preset 2.9.x requires `rector/rector: ~2.9.2`), so the caret moves both together when the preset releases a new minor. The audit flags a `~X.Y.Z` constraint, and a caret below `^2.9`, as NON-CANONICAL. The upgrade phase offers `^X.Y` at the installed minor or `^2.9`, whichever is higher.

---

## 1.23.x → 1.24.0 (laravel-project rule packs)

Additive for repo-init itself — `composer global update sandermuller/repo-init`. Re-run `audit` on a `laravel-project`; the upgrade phase adds the packages and asks before each config edit.

- **The hihaho rule packs are mandatory for `laravel-project`.** `hihaho/phpstan-rules: ^4.0.1` and `hihaho/rector-rules: ^1.7` were the `--with-hihaho-rules` opt-in. The opt-in is gone, and `repo new` installs the packages for every vendor. Its `--with-hihaho-rules` flag is deprecated. With repo-new before 1.3.3, pass `--no-with-hihaho-rules`, because those versions look for config hints the stubs no longer carry.
- **laravel-fluent-validation is mandatory for `laravel-project`.** `sandermuller/laravel-fluent-validation: ^1.47` goes in `require`, and `sandermuller/laravel-fluent-validation-phpstan: ^0.5.1` and `sandermuller/laravel-fluent-validation-rector: ^1.16` in `require-dev`.
- **The stub `phpstan.neon.dist` configures the hihaho rules** the way `mijntp` does: `unescapedHtml` and `swallowedException` on `App`, `routeBindingProviders`, `routeFiles`, and the `named-argument-manifest.neon` include, which writes `.config/named-arguments-manifest.json`. Commit that file. See `references/phpstan-config.md` "`hihaho/phpstan-rules`".
- **The stub `phpstan.neon.dist` also ignores `method.alreadyNarrowedType` in `tests/`.** The Laravel 13 skeleton calls `$this->assertTrue(true)`, which reports that identifier, not `staticMethod.alreadyNarrowedType`. Add the same `tests/*` entry to an existing project that keeps the example test.
- **`rector-check.yml` keys its cache on the named-argument manifest and the route files.** Rector caches a file on its own content, so a cache built before the manifest or a route file changed hides the rewrites that change causes. The key now hashes `.config/named-arguments-manifest.json` and `routes/**/*.php`, and the bare `rector-cache-` restore key is gone. Copy the new key into every repo; after a `composer.lock` change, the first run is a cold run.
- **The stub `rector.php` configures six hihaho rules** and adds `FluentValidationSetList::SCHEMA` and `VALIDATED_INPUT`. Two values depend on the app: the `throttle` class and the middleware that marks a route internal. See `references/rector-config.md` "`hihaho/rector-rules` wiring".

---

## 1.22.x → 1.23.0 (php-lean)

Additive for repo-init itself — `composer global update sandermuller/repo-init`. Re-run `audit` on a repo that ships a `.lpv`; the upgrade phase applies the migration.

- **`stolt/php-lean` replaces `stolt/lean-package-validator`.** The old package is abandoned. The `php-package`, `composer-plugin` and `skill-bundle` stubs require `stolt/php-lean: ^0.9.3`, and their `validate-gitattributes` script runs `vendor/bin/php-lean lint`. php-lean has no `validate` command. The script name stays the same, so `qa` and `qa-check` need no change.
- **`.lpv` lines no longer end in `/`.** The validator appends `*` to the joined glob, so `tests/` matched every path inside `tests/`. `validate-gitattributes` then failed on a stub `.gitattributes`, although the archive was lean. Remove the trailing slashes from an existing `.lpv`.
- **`.lpv` stays out of the archive.** Each stub `.lpv` lists itself, and the shared and skill-bundle `_gitattributes` carry `.lpv export-ignore`. An existing package ships its `.lpv` until it gets both lines.
- **The skill-bundle `_gitattributes` lost three nested lines** (`.config/boost.php`, `.github/dependabot.yml`, `.github/workflows/`). They only satisfied the trailing-slash check. Their parent folders are still export-ignored, so the archive does not change.

---

## 1.21.x → 1.22.0 (shared Rector preset)

Additive for repo-init itself — `composer global update sandermuller/repo-init`. `rector.php` is notify-only, so nothing rewrites an existing config.

- **Every stub `rector.php` uses `sandermuller/rector-preset`.** A stub is now `Preset::package()`, or `Preset::app()` for `laravel-project`, plus `withPhpSets()`. The preset owns the cache, parallel workers, prepared sets, shared skips, paths, composer-based sets and extension sets. Re-run `audit`: a `rector.php` that does not use the preset is a MEDIUM finding. The upgrade phase offers the migration, asks first, keeps the project's own rules and skips, and runs `rector process --dry-run` before and after. See `references/rector-config.md`.
- **New shared dev dependency `sandermuller/rector-preset: ~2.8.0`.** It requires PHP `^8.4` and `rector/rector: ~2.8.0`: its minor follows Rector's, so a later Rector minor arrives through a preset bump. A project that passes `withoutSets` needs `~2.8.1`.
- **A new `laravel-project` scaffold scans different paths.** The preset scans the folders that exist, adds `database/factories` and `database/seeders`, and never scans `database/migrations`. The old stub scanned all of `database/`. `Preset::app()` also carries its own skip list; see `references/rector-config.md` "Skips in the preset".
- **`rector-check.yml` fails on a Rector warning.** Rector exits 0 on a clean dry run even when it prints `[WARNING]`, for example for a skipped rule that no set registers. The workflow is replace-mode, so the upgrade phase rewrites it. Expect the first run to fail on a stale skip; remove the skip.

## 1.20.x → 1.21.0 (symplify 14.19, stricter PHPStan defaults, Rector 2.8)

Additive for repo-init itself — `composer global update sandermuller/repo-init`. `phpstan.neon.dist` is notify-only, so edit existing repos by hand where noted.

- **`symplify/phpstan-rules` floor is `^14.19`.** 14.19.0 adds two default-on rule sets, `modern` and `collections`. `^14.17` already resolves 14.19, so a repo scaffolded before this release runs `ForbiddenTraitRule` (every trait fails) and the other `modern` rules. Add `modern: false` and `collections: false` to `parameters.symplify`, and raise the constraint in the same pass: 14.17 and 14.18 reject the two keys. The upgrade phase adds the two keys under the existing symplify exception. See `references/phpstan-config.md` "Symplify rules".
- **Five more PHPStan checks in every stub:** `checkTooWideReturnTypesInProtectedAndPublicMethods`, `checkTooWideParameterOutInProtectedAndPublicMethods`, `checkTooWideThrowTypesInProtectedAndPublicMethods`, `reportAlwaysTrueInLastCondition`, `reportAnyTypeWideningInVarTag`. Copy them into an existing `phpstan.neon.dist` if wanted.
- **`type_coverage.declare` is removed from every stub.** type-coverage 2.5.1 deprecates it, has it do nothing, and prints a warning on each run. Pint's `declare_strict_types` rule already enforces `declare(strict_types=1)`. Delete the line from an existing `phpstan.neon.dist`.
- **`laravel-project` reads config types.** The stub sets larastan's `checkConfigTypes: true`. Expect findings where an `env()` string reaches a typed parameter; cast in the config file.
- **Rector shares PHPStan's cache directory.** Every stub `rector.php` sets `containerCacheDirectory: './.cache/phpstan'` and creates that directory, instead of `./.cache/rectorContainer`. Rector writes the same reflection cache PHPStan does, so one copy replaces two. `rector.php` is notify-only: change the `mkdir` line and the parameter by hand, then delete `.cache/rectorContainer/`. The shared `rector-check.yml` (replace mode) now creates `.cache/phpstan/` and caches `.cache/phpstan/cache/PHPStan`.
- **`rector/rector` floor is `^2.8`, and deprecated skips are gone.** Rector 2.8.0 no longer runs any `@deprecated` rule, so a skip for one does nothing. The stub defaults drop `EncapsedStringsToSprintfRector` and `ExplicitBoolCompareRector`. The stub defaults also drop `NullToStrictStringFuncCallArgRector`, which no set runs from Rector 2.6.0. The `laravel-project` reference list drops seven deprecated rules. See `references/rector-config.md` "`withSkip`".
- **Every stub skips `ExplicitNullableObjectInstanceRector`.** It is in `codeQuality` from Rector 2.8.0. Together with the `deadCode` rules it removed code that still runs in hihaho: on a nullable enum, a guard became an `instanceof` check, then a method body became `return;`. Add the skip and its `use` import to an existing `rector.php`.
- **Every stub skips `TernaryToNullsafeCoalesceRector`.** The `php80` set runs it in every category, and its `$x?->prop ?? $d` output fails the canonical PHPStan config with `nullsafe.neverNull`. Add the skip and its `use` import to an existing `rector.php`.
- **`driftingly/rector-laravel` floor is `^2.7.3`** in the Laravel stubs. Before 2.7.3, `RemoveDefaultAuthorizeTrueFromFormRequestRector` (in `LARAVEL_CODE_QUALITY`) removed an `authorize()` that throws on a denied Gate check.
- **CI caches stop freezing.** `actions/cache` never overwrites a key that exists, and the old keys held only file hashes, so the first saved cache was restored for every later run. `phpstan.yml`, `pint-check.yml` and `rector-check.yml` now use separate restore and save steps with the commit SHA in the key, and save only on a push to `main`. `pint-check.yml` and `rector-check.yml` now also run on a push to `main` for that save. All three are replace-mode, so the upgrade phase rewrites them.
- **New shared workflow `cache-prune.yml`.** It runs each night and keeps the newest 3 entries for each of the three cache prefixes on `main`. It needs `actions: write`, so the job holds that permission and runs no third-party action.

## 1.19.x → 1.20.0 (canonical remote skills, `project-boost-laravel`)

Additive for repo-init itself — `composer global update sandermuller/repo-init`. Re-run `audit` on existing repos to find the gaps; `upgrade` applies them.

- **Canonical remote skills.** Every scaffolded `.config/boost.php` declares Cloudflare's `security-audit` skill in `withRemoteSkills()`, pinned to a commit SHA. The first `boost sync` downloads it. See `references/remote-skills.md` for the entry, the audit findings (entry missing is MEDIUM), and how to opt out with `withExcludedSkills()`.
- **`laravel-project` takes `sandermuller/project-boost-laravel`.** It sits next to `laravel/boost` and reads its own `stubs/laravel-project/.config/boost.php`, so the remote skills reach applications too. Run `php artisan project-boost:reconcile` first: it backs up the `laravel/boost`-seeded agent files, captures hand edits, and replaces `CLAUDE.md` with an `@AGENTS.md` import. A successful sync archives `boost.json` to `.config/boost/boost.json.retired`. After that, sync with `php artisan project-boost:sync` and never run `php artisan boost:update`. The upgrade phase prompts before it adds the wrapper.
- **`laravel-project` takes `sandermuller/boost-skills` and the `voice` tag.** Both reach the app through the wrapper, like every package category. The skill-tag picker now applies to `laravel-project` too; its stub hard-codes `voice` and `laravel`.
- **`stubs/laravel-project/boost.json` uses the current `laravel/boost` agent names** (`copilot`, `codex`). boost-core has no case for the old `github_copilot` / `codex_cli` names, so `project-boost:sync` could not adopt them.

## 1.18.x → 1.19.0 (proprietary licence for applications)

Additive for repo-init itself — `composer global update sandermuller/repo-init`.

- **`laravel-project` is proprietary.** Bootstrap sets `composer.json` `"license": "proprietary"` (`laravel new` writes `"MIT"`) and no longer copies the MIT `LICENSE` stub (`LICENSE` is in the category's `shared-stub-skip`).
- **New audit finding** (MEDIUM, `laravel-project` only): a `license` other than `"proprietary"`, or an open-source `LICENSE` file. The upgrade phase prompts to fix each one.
- **Packages keep MIT.** No package category changes, and an MIT package is not flagged.

## 1.16.x → 1.17.0 (symplify 14.17, scaffold fixes)

Additive for repo-init itself — `composer global update sandermuller/repo-init`. Existing repos need the edits below by hand where noted: `phpstan.neon.dist` and `rector.php` are notify-only, so an upgrade never rewrites them.

- **`symplify/phpstan-rules` floor is `^14.17`.** From 14.17.0 the package turns on all its rule sets (naming, complexity, configurable, static, symfony, symfonyConfig, doctrine, phpunit) through `phpstan/extension-installer`, so a repo that resolves 14.17 gets many new errors. Every stub `phpstan.neon.dist` now sets `parameters.symplify.<set>: false` for all eight. Those keys are unknown to older versions, so raise the constraint in the same pass. See `references/phpstan-config.md` "Symplify rules".
- **`testbench.yaml` no longer lists `SanderMuller\PackageBoost\PackageBoostServiceProvider`.** `sandermuller/package-boost-laravel` has no such class, so `vendor/bin/testbench` and Larastan could not boot. The file is `replace` mode, so the upgrade phase fixes it.
- **PHP version in CI workflows.** On a `^8.5` floor, every `8.4` in `.github/workflows/` becomes `8.5`: the `run-tests.yml` cells and the `php-version:` of `phpstan.yml`, `pint-check.yml` and `rector-check.yml`. An added `8.5` cell next to `8.4` could not install. `laravel-project` is always `^8.5`, so its shared workflows always take `8.5`. See `references/version-defaults.md` "PHP version in CI workflows".
- **`rector.php` creates `.cache/rectorContainer/`.** Rector fails when `containerCacheDirectory` does not exist, which hit every local run on a fresh clone. Add the `is_dir(...) || mkdir(...)` line before `RectorConfig::configure()`.
- **`.mcp.json` in `shared-stub-skip`** for `laravel-project`, `php-package`, `phpstan-extension`, `rector-extension` and `composer-plugin`, matching the bootstrap phases. No change to what an agent scaffolds.
- **The `rector-extension` stub `run-tests.yml` runs `vendor/bin/phpunit`**, matching its PHPUnit-only stub. The Pest swap changes it to `vendor/bin/pest --ci`.
- **The user-scope skill path is `~/.{agent}/skills/repo-init-user/`** with boost-core 1.13+. Checks accept the old `sandermuller__repo-init/` path too.

## 1.15.x → 1.16.0 (Blade: no inline `@php(...)`)

Additive for repo-init itself — `composer global update sandermuller/repo-init`.

- **Two new `laravel-project` stubs.** `.ai/rules/views.md` is a `laravel/boost` path-scoped rule: Blade PHP is a `@php ... @endphp` block, never the inline `@php(...)` directive. `tests/Unit/Blade/InlinePhpDirectiveTest.php` enforces it, because Pint does not format Blade. The rule file gets a row in `.ai/rules/index.md`.
- **New audit finding.** An existing `@php(` or `@php (` in `resources/views` is NON-CANONICAL (LOW). The upgrade phase prompts, then rewrites each hit as a block. Do the rewrite in the same pass as the test copy, or the suite goes red.
- **Package categories are not covered.** A package may have no `resources/views`, and Finder throws on a missing directory.

## 1.14.x → 1.15.0 (Rector 2.6 canon, PHPStan strictness, PHP floors)

Additive for repo-init itself — `composer global update sandermuller/repo-init`. Every change lands in the `rector.php` canon, verified against `rector/rector` 2.6.7.

- **Deprecated `withPreparedSets()` flags dropped.** Rector 2.6 marks `instanceOf:`, `if:` and `earlyReturn:` `@deprecated`: the instanceof and early-return rules moved into `codeQuality`, and the `if` rules moved into `codeQuality` / `codingStyle` or were dropped. All nine stubs now pass neither, and `codeQuality: true` covers them.
- **`withComposerBased()` added, conditionally.** It is the only builder path that registers `PHPUnitSetList::COMPOSER_BASED` / `LaravelSetList::COMPOSER_BASED`; a config without it registers no composer-based set. Each flag has its own trigger. `phpunit: true` goes on a PHPUnit repo ONLY — its rules rewrite `PHPUnit\Framework\TestCase` subclasses, which a Pest suite does not have. `laravel: true` goes on `laravel-project` ALONE — it derives upgrade rules from the installed Laravel version, which is safe for an app that pins one version and unsafe for a package that supports a Laravel range. A Pest package earns neither flag and gets no call; an argument-less call registers nothing. The bootstrap test-framework variant step flips the `phpunit:` flag when the user picks the other framework.
- **`LaravelSetList::LARAVEL_COLLECTION` added** to the Laravel categories. The canonical Laravel set list is five entries, not four.
- **New audit findings** — four on every category, five on the Laravel categories (the `LARAVEL_COLLECTION` one). They cover a legacy closure-style `rector.php` (`return static function (RectorConfig $rectorConfig)`), a `withPhp5xSets()` / `withPhp7xSets()` call, the deprecated prepared-set flags, and a missing `withComposerBased()`. `rector.php` stays `notify-only`, so none of these is rewritten automatically — the upgrade phase prompts on each.

### PHP floors — 8.3 is dropped

Two floors now, one minor apart: **`^8.5` for `laravel-project`** (an application controls its interpreter, so it takes the newest stable PHP) and **`^8.4` for every package and plugin category** (a package floors one minor lower for its consumers). `--php=` accepts `8.4` and `8.5`. Both floors move together when a new PHP goes stable.

This is what removes the last abandoned packages from the canon. `symplify/phpstan-extensions` and `rector/type-perfect` were carried only to serve a `^8.3` floor; their successors each require PHP `^8.4`. Gone with them: the whole PHP-floor conditional in `shared-dev-deps.md` and `per-category-deps.yml`, the mandatory `tomasvotruba/type-coverage: >=2.2.0 <2.2.2` cap, and every 8.3 CI cell.

**This one is breaking for an existing repo on `^8.3`.** Re-running `audit` flags `require.php`. The upgrade is a single `composer.json` edit plus one `composer update`, and it drops both abandoned packages in the same pass — but a repo that must keep 8.3 support should not take this release's floor.

### PHPStan — stricter, and the unregistered rules are now registered

- **Symplify rules registered by hand.** `symplify/phpstan-rules` spreads its rules over opt-in config files; its `extra.phpstan.includes` auto-loads only `services.neon`, `ctor-rules.neon`, `mock-rules.neon` and `phpstan-extensions.neon` (the error formatter the dep was carried for). `phpstan/extension-installer` reaches NONE of the rules, so every repo scaffolded so far ran none of them. The canonical `phpstan.neon.dist` now carries a `rules:` block with 11 of them, taken from `hihaho/phpstan.neon`.
- **`type_coverage.constant: 100`.** The canon ran `constant: 0`, which was looser than both reference apps.
- **`type_perfect` gains `narrow_param: true`.** `no_mixed` stays off on purpose: it rejects `mixed` that a framework or PSR interface forces on an implementer.
- **`laravel-project` gains four larastan parameters** (`noEnvCallsOutsideOfConfig`, `checkModelProperties`, `checkModelAppends`, `checkOctaneCompatibility: false`) and `excludePaths: [bootstrap/cache, .cache]`, all set the same way in both reference apps.
- **No `phpVersion:` key.** PHPStan 2 derives the analysed version range from `composer.json` `require.php` whenever `phpVersion` is null, so declaring it only adds a second source that can drift. `require.php` is the single source of truth.

Measured on a real Laravel app (`azzeria`, PHP 8.4, Pest, larastan): the canonical config boots and the 11 Symplify rules report **zero** findings, as does `constant: 100`. `narrow_param: true` accounts for 5 findings. The rules are strict but not noisy on code written to this toolchain. On an older codebase, baseline what it cannot reach yet rather than dropping the rules.

Nothing in the Rector or PHPStan changes is breaking on its own; re-running `audit` surfaces each as a finding. The PHP floor is the breaking part.

---

## 1.13.x → 1.14.0 (security-advisories dropped, laravel-project sync hook corrected)

Additive for repo-init itself — `composer global update sandermuller/repo-init` (+ `composer global exec -- boost sync --scope=user --all`). Both changes land in the `laravel-project` canon.

- **`roave/security-advisories` is dropped.** The `--with-security-advisories` opt-in is gone from every prompt, phase and reference. Composer ships `composer audit`. `composer update` runs the audit by default (`--no-audit` skips it); `composer install` runs it with `--audit`. An existing app can keep the package or run `composer remove --dev roave/security-advisories`. The audit phase no longer asks and no longer flags it.
- **`laravel-project` auto-sync hook corrected.** The 1.13.0 canon gated `post-install-cmd` / `post-update-cmd` on `sandermuller/boost-core` and set them to `SanderMuller\BoostCore\Scripts\BoostAutoSync::run`. That rule was wrong twice over: `sandermuller/project-boost-laravel` pulls boost-core transitively, so the detection fired on a wrapper scaffold, and the callback it named runs the bare `vendor/bin/boost sync`, which bypasses the wrapper's injection pipeline and syncs a smaller skill set while reporting success. Detection is now the wrapper in `require-dev`. The value is a dev-mode-guarded `@php -r` one-liner, verified against Composer 2.10.2 — the wrapper is a dev dependency, so a bare `@php artisan project-boost:sync` aborts every `composer install --no-dev`. The rule applies to the boost ENTRY in each array, never the whole key: the Laravel skeleton ships its own `post-update-cmd`. The audit gains two HIGH-severity findings, for the unguarded shape and for `BoostAutoSync::run`. A vanilla `laravel/boost`-only app still gets no boost entry.

Nothing here is breaking. Re-running `audit` on an already-scaffolded `laravel-project` surfaces the hook findings; the upgrade phase prompts on each.

---

## 1.12.x → 1.13.0 (Laravel security canon)

Additive for repo-init itself — `composer global update sandermuller/repo-init` (+ `composer global exec -- boost sync --scope=user --all`). The change lands in the `laravel-project` scaffold: **the security configuration is now canon**, taken from `hihaho/hihaho`, `mijntp` and `collectiq`.

What is new:

- **`references/laravel-security-canon.md`** — the full canon: session-cookie flags, HSTS, the security-header set, the integrity test, and the supporting `app` / `hashing` / `auth` / `cors` values. It records the deviations found in the three reference apps rather than presenting them as agreement.
- **Session-cookie flags are literals.** `encrypt`, `secure`, `http_only` and `partitioned` are the literal `true` in `config/session.php`, never an `env()` call. An `env()`-driven security flag fails open: a missing key or an un-updated `.env` downgrades the app with nothing to see. `secure => true` means the session cookie is dropped on plain `http://`, so local sites must serve HTTPS — that is the accepted cost, not a bug to work around with an env knob.
- **`same_site` defaults to `'lax'`.** `'none'` is for an app framed cross-origin (hihaho's player, mijntp's portal) and only works together with `secure => true`. Never `'strict'` — it breaks return-from-redirect login flows.
- **Three new `laravel-project` stubs**: `config/hsts.php`, `app/Http/Middleware/SecurityHeaders.php`, and `tests/Feature/ApplicationIntegrityTest.php`. The middleware sends `X-Frame-Options`, `X-XSS-Protection`, `Referrer-Policy` and `X-Content-Type-Options` — the four all three apps agree on — plus `Permissions-Policy`, which only collectiq sends today; the test asserts that contract, and the CORS headers that must be absent, on a real request.
- **`zae/strict-transport-security` is a mandatory `require` dep** for `laravel-project` — the first runtime dep repo-init mandates for the category. `spatie/security-advisories-health-check` follows conditionally, when the app carries `spatie/laravel-health`.
- **The middleware registers with `$middleware->append([...])`, not `->web()`** — API and webhook responses need the headers too.
- **New audit findings** for each of the above, plus the wildcard-CORS-with-credentials pair, `mazedlx/feature-policy` (the deprecated predecessor of `Permissions-Policy`), and the dead `SESSION_ENCRYPT` key the Laravel skeleton writes into `.env.example`.

Nothing here is breaking. Re-running `audit` on an already-scaffolded `laravel-project` will surface the findings; the upgrade phase prompts on each. Two prompts carry a warning the agent must pass on before acting: a session-cookie rename logs every session out, and `preload => true` on the HSTS header is a commitment that takes months to undo.

---

## 1.11.x → 1.12.0 (Rector canon corrected)

Additive for repo-init itself — `composer global update sandermuller/repo-init` (+ `composer global exec -- boost sync --scope=user --all`). The change lands in the scaffold: **`references/rector-config.md` stated things that were not true**, and the stubs had two gaps behind it.

What moved:

- **Every `rector.php` stub now sets `containerCacheDirectory: './.cache/rectorContainer'`.** Rector's default writes the container cache to the system temp directory, while the shipped `rector-check.yml` caches `.cache/rectorContainer/` — so the workflow's cache step could never hit. Add the argument to an existing scaffolded `rector.php` to make that cache live.
- **The `laravel-project` stub registers the Pest set.** Its bootstrap, audit and upgrade phases all required `pestphp/pest-plugin-rector`, but the stub used no Pest set, so a Pest laravel-project installed the plugin and never ran it. The stub now takes `PestSetList::CODING_STYLE` through the same `class_exists()` guard as the other Laravel categories.
- **`stubs/composer-plugin/rector.php` exists.** The composer-plugin audit and upgrade phases listed `rector.php` as an expected file, and no stub tree shipped one — so a bootstrapped composer plugin was audited for a file it could not have. The stub takes the framework-agnostic shape: `withPaths([src, tests])`, the Pest set, no Laravel sets.
- **`--with-hihaho-rules` wiring is documented correctly.** The class is `Hihaho\RectorRules\Set\HihahoSetList` (the doc named a `Hihaho\RectorRules\Sets` that does not exist), and `hihaho/rector-rules` does not self-register — `references/composer-scripts.md` claimed it did. `HihahoSetList::ALL` also does not reach `MiddlewareStringToClassRector`, `NamedArgumentFromManifestRector` or `TestFieldStringToConstantRector`; those belong to no set and need `withConfiguredRule()`.
- **The documented `withSkip` list is now honest.** The previous "Common `withSkip` defaults" section attributed nine rules to the canonical reference repos; none of the nine appears in either. The doc now separates repo-init's own stub defaults from a verified list of the 30 blanket skips both reference apps actually share, offered to a `laravel-project` target.

A new CI check, `.github/scripts/check-rector-sync.py`, asserts that the stubs, `references/rector-config.md` and the phase files agree, so this class of drift fails the build rather than shipping.

Nothing here is breaking. Re-running `audit` on an already-scaffolded repo will surface the missing `containerCacheDirectory`, and — for a Pest laravel-project or a composer plugin — the missing Rector wiring.

---

## 1.10.x → 1.11.0 (Pest 5 + Tia canonical)

Additive for repo-init itself — `composer global update sandermuller/repo-init` (+ `composer global exec -- boost sync --scope=user --all`). The change lands in the scaffold: **Pest 5 is the canonical test runner**, and every Pest repo takes a PHP `^8.4` floor.

What moved:

- **`pestphp/pest: ^5.0`**, with `pest-plugin-arch`, `pest-plugin-rector`, `pest-plugin-phpstan`, and `pest-plugin-agent` all on `^5.0` (`pest-plugin-laravel: ^5.0` for the Laravel categories).
- **`mrpunyapal/rector-pest` is out** — the first-party `pestphp/pest-plugin-rector` replaces it. `rector.php` imports `Pest\Rector\Set\PestSetList` and uses the single set `PestSetList::CODING_STYLE` (it carries what `PEST_CODE_QUALITY`, `PEST_CHAIN`, and `PEST_LARAVEL` used to split).
- **PHP floor `^8.4` for Pest repos** — Pest 5 requires it. That also drops the two abandoned packages a `^8.3` floor carries: no more `rector/type-perfect` (`tomasvotruba/type-coverage: ^2.3` bundles its rules) and `symplify/phpstan-rules: ^14.12` instead of `symplify/phpstan-extensions`.
- **Tia engine on by default** — `tests/Pest.php` calls `pest()->tia()->locally()`, so test impact analysis runs on developer machines and never in CI. It needs PCOV or Xdebug for the first recording run and stores its graph in `~/.pest/`, outside the repository. It also needs at least one commit in the repository — before the initial commit, run `vendor/bin/pest --no-tia`. `locally()` switches Tia off for any run carrying `--ci`, which is what the stub CI passes.
- **`orchestra/testbench: ^11.0`** for Laravel packages on Pest. Pest 5 needs `symfony/process: ^8.1` and testbench 10 pins `^7.2`, so the pair cannot install. The runtime `illuminate/*` range stays `^12.0||^13.0`, but the suite and the CI matrix run Laravel 13 only.
- **`stolt/lean-package-validator: ^6.0.1`** in the `php-package` and `composer-plugin` stubs. 6.0.1 widened `sebastian/diff` to `^8||^9`, which is what allows PHPUnit 13 — and so Pest 5 — in the validator-carrying categories.

To upgrade a scaffolded repo, run the `upgrade` phase for its category; it carries a "Migrate Pest 4 → 5 (ATOMIC)" step that does the PHP floor bump, the plugin bumps, and the PHP >= 8.4 dep set in one resolution. Pest 5 builds on PHPUnit 13, so a suite that uses removed PHPUnit APIs needs a hand pass.

Staying on Pest 4 is still possible — a package that must test against Laravel 12 has no other option — but the audit flags it and it is a deliberate exception.

**Note**: PHPUnit 13 requires PHP `>= 8.4.1`. A `^8.4` constraint accepts 8.4.0, where the install fails; use 8.4.1 or later.

---

## 1.5.1 → 1.6.0 (boost family `1.x` adoption)

Additive — no breaking change to repo-init itself. `composer global update sandermuller/repo-init` (+ `composer global exec -- boost sync --scope=user --all`) and you are on 1.6.0.

The boost family reached its stable `1.x` line, and repo-init's scaffold / recommended floors move onto it. The bump is mechanical: boost-core 1.0.0 is a drop-in over 0.23.3 (the SemVer freeze, no API change), package-boost-php 1.0.0 only narrows its boost-core requirement to `^1.0`, and package-boost-laravel 1.0.0 froze its surface. **No code migration** — the `boost.php` authoring API, the `AutoSync` façade hooks, and the CLI contract are all unchanged.

- **Canonical boost floors raised to `1.x`:**
  - `sandermuller/boost-core: ^1.1` — skill-bundle's direct `require` and repo-init itself (`^1.1` picks up the `laravel/boost` coexistence advisories added in boost-core 1.1; `.config/boost.php` still needs ≥ 0.18, satisfied).
  - `sandermuller/package-boost-php: ^1.0` — the framework-agnostic categories' umbrella (`php-package`, `phpstan-extension`, `rector-extension`, `composer-plugin`).
  - `sandermuller/package-boost-laravel: ^1.0` — the Laravel categories' umbrella (`laravel-package` + `laravel-package-spatie`, `filament-plugin`, `nova-tool`).
  - `sandermuller/boost-skills: ^2.0.0` in the scaffolded stubs, aligning them with repo-init's own dev floor (they previously trailed at `^1.9.0`).
- **package-boost-laravel 1.0.0 removed dead scaffolding** — its (empty) service provider, config file, config key, publish tag, and `extra.laravel.providers` discovery entry, and it moved `illuminate/*` to `require-dev`. **Impact: none for normal use** — repo-init's Laravel scaffolds never registered the provider or read the config, and the package now installs cleanly as a dev tool regardless of the consumer's Laravel major.

**The one hand-edit the bump requires — `withTags()` array form.** boost-core 0.20 changed every `BoostConfig` builder method to take a single `array`; `withTags()` was the last variadic one. A package whose previous floor was below boost-core 0.20 (the pre-1.6.0 repo-init floor was `^0.19.0`) has a `boost.php` / `.config/boost.php` with a variadic call:

```php
// before (variadic — throws once boost-core >= 0.20 loads the config)
->withTags(Tag::Php, Tag::Github)
// after
->withTags([Tag::Php, Tag::Github])
```

`boost sync` cannot auto-migrate it (loading the config executes the call first), so it is a manual edit. On boost-core ≥ 0.23 the error is a clear, catchable `InvalidBoostConfigException` with a migration hint; on 0.20–0.22 it is a raw `TypeError`. `audit-<category>` flags a variadic call; `upgrade-<category>` makes the edit.

Re-auditing a pre-1.6.0 scaffold flags the old floors through the same floor-coupling path as before (`audit-<category>` → `upgrade-<category>`); the upgrade bumps them.

Not breaking: a package on the previous `0.x` floors keeps working; the new floors only constrain freshly scaffolded or upgraded repos.

---

## 1.5.0 → 1.5.1

Additive — no breaking change to repo-init itself. `composer global update sandermuller/repo-init` (+ `composer global exec -- boost sync --scope=user --all`) and you are on 1.5.1.

Three refinements:

- **Firmer `minimum-stability` audit guidance.** `stable` is now stated as the **default expectation** at every release; a looser `minimum-stability` (`dev` + `prefer-stable: true`) is a *justified exception*, not a free pass — legitimate only while a package is actively co-developed against UNRELEASED sibling packages. Being on `0.x` is **not** by itself a justification, and a package with downstream / production dependents should lean `stable` (the finding escalates to MEDIUM severity there). The default recommendation is to tighten to `stable`.
- **Canonical boost floors raised.** The scaffolded / recommended floors moved to `sandermuller/boost-core: ^0.19.0` (skill-bundle's direct require + repo-init itself) and `sandermuller/package-boost-php: ^0.17.0` (the framework-agnostic categories' umbrella). `package-boost-php` 0.17 requires `boost-core ^0.18||^0.19`, so the `.config/` layout (which needs boost-core ≥ 0.18) stays satisfied transitively. `package-boost-laravel` is unchanged (`^0.10.0`). Re-auditing a pre-1.5.1 scaffold flags the old floor; the matching `upgrade-<category>` bumps it.
- **Internal cleanup.** Removed repo-init's own orphaned root `.lpv` (a leftover of the long-removed, structurally-incompatible lpv gate) — no consumer-facing effect.

Not breaking: a package on the previous floors keeps working; `minimum-stability: stable` repos are unaffected.

---

## 1.4.x → 1.5.0 (`.config/boost.php` canonical layout)

Additive — no breaking change to repo-init itself. `composer global update sandermuller/repo-init` (+ `composer global exec -- boost sync --scope=user --all`) and you are on 1.5.0.

boost-core 0.17 added `.config/boost.php` as an alternative config location and 0.18 moved the gitignored sync manifest to `.config/boost/` under that layout. From 1.5.0, repo-init scaffolds the **`.config/` layout as canonical**: bootstrap writes `.config/boost.php` (not a root `boost.php`), audit flags a legacy root `boost.php` as drift, and upgrade migrates it. The boost-core floor moved to `^0.18.0` (repo-init itself + the `skill-bundle` stub's direct require; the other categories get it transitively through `package-boost-php` ≥ 0.16.2 / `package-boost-laravel`, which already permit it).

### Re-auditing repos set up before 1.5.0

Running `audit` on an older scaffold flags two new NON-CANONICAL findings:

- **Legacy root `boost.php`** (MEDIUM, drift) — boost-core still reads it, but `.config/boost.php` is canonical. `upgrade-<category>` migrates it: it **moves** (never copies) `boost.php → .config/boost.php`, ensures boost-core ≥ 0.18, and runs `vendor/bin/boost sync` (which auto-migrates the manifest `.boost/ → .config/boost/` and rewrites the managed `.gitignore` / `.gitattributes` blocks).
- **Both `.config/boost.php` AND root `boost.php` present** (HIGH, urgent) — two configs is a hard error in boost-core ≥ 0.17 (`AmbiguousBoostConfigException`); any `boost` command throws. Fix: remove the root copy, keep `.config/boost.php`.

The dist-exclusion entry in the `.gitattributes` managed block changed from `boost.php export-ignore` to `.config/ export-ignore` (one whole-dir entry covering both `.config/boost.php` and the gitignored `.config/boost/`). It is a preserved foreign line — `boost sync` keeps it. `.lpv` files swap their `boost.php` glob for `.config/`.

Unchanged: `laravel-project` still has no boost-core config (it uses `laravel/boost`). Not breaking — a root `boost.php` keeps working; this only changes where repo-init *puts* it and what audit prefers.

---

## 1.3.x → 1.4.0 (one-package-install façade)

Additive — no breaking change to repo-init itself. `composer global update sandermuller/repo-init` (+ `composer global exec -- boost sync --scope=user --all`) and you are on 1.4.0.

Scaffolds and the audit/upgrade phases now wire the boost auto-sync hook through each wrapper's own namespace façade instead of boost-core's transitive `BoostAutoSync` class — so a scaffolded package references only a class from its direct dependency and consumers require one boost package, not two.

### Re-auditing repos set up before 1.4.0

Running `audit` on an older scaffold now flags its `post-install-cmd` / `post-update-cmd` as NON-CANONICAL (they name `SanderMuller\BoostCore\Scripts\BoostAutoSync::run`; the new canonical is the per-category wrapper façade):

| Category | New canonical callback | `require-dev` floor |
|---|---|---|
| php-package, composer-plugin, rector-extension, phpstan-extension | `SanderMuller\PackageBoostPhp\Scripts\AutoSync::run` | `sandermuller/package-boost-php: ^0.16.0` |
| laravel-package (+ spatie / filament-plugin / nova-tool) | `SanderMuller\PackageBoostLaravel\Scripts\AutoSync::run` | `sandermuller/package-boost-laravel: ^0.10.0` |

**Atomic rule:** the upgrade swaps the callback AND bumps the wrapper floor in the same change. A façade callback paired with a pre-façade floor references a class that isn't autoloadable, and Composer silently skips the hook (autosync stops) rather than failing loudly. The `upgrade-<category>` phases handle this automatically.

Unchanged: `skill-bundle` keeps `BoostAutoSync::run` (it depends on `boost-core` directly); `laravel-project` keeps its `@php artisan project-boost:sync` hook. **Superseded in 1.14.0** — that bare hook aborts `composer install --no-dev`; the current value is the dev-mode-guarded one-liner in the 1.14.0 entry above. This paragraph records the 1.4.0 state. Requires the wrapper packages at their façade-introducing releases (`package-boost-php` 0.16.0+, `package-boost-laravel` 0.10.0+).

---

## 0.8.x → 1.0.0

Stability declaration — no content changes, no breaking changes, no migration steps. `composer global update sandermuller/repo-init` (+ `composer global exec -- boost sync --scope=user --all` per the post-0.8.0 install flow) and you are on 1.0.0.

What 1.0.0 changes:

- **Versioning contract.** Repo-init follows standard SemVer from here: breaking changes ship as **MAJOR** (2.0.0+) only, additive as MINOR, fixes as PATCH. The pre-1.0 cadence (breaking-MINOR allowed, surfaced per pair in this file) is closed; the historical entries below remain for users coming from 0.x.
- **Nothing in the published archive.** Scaffold output, audit phases, stubs, references, the `repo-init` skill — identical to 0.8.1.

---

## 0.7.x → 0.8.0 (boost-core 0.6.0 alignment)

(Version provisional — final tag chosen at release time.)

boost-core 0.6.0 (BREAKING) removed its Composer plugin and is now `type: library`. repo-init's scaffold + audit/upgrade phases re-align across the family. Upgrade repo-init itself:

```bash
composer global update sandermuller/repo-init
composer global exec -- boost sync --scope=user --all
```

The second command is new and required after every global update: boost-core 0.6 removed the install-time auto-sync. `composer global exec -- boost sync --scope=user --all` runs boost from Composer's global `vendor/bin/` (regardless of your current directory) and publishes every globally-installed package's `resources/boost/skills/` into the user-scope agent dirs (`~/.{agent}/skills/<vendor>__<package>/`).

### Scaffold constraint bumps

| Category | Old pin | New pin |
|---|---|---|
| `skill-bundle` (direct `boost-core`) | `^0.5.0` | `^0.6.0` |
| `php-package` / `phpstan-extension` / `rector-extension` / `composer-plugin` | `package-boost-php ^0.5.0` | `package-boost-php ^0.7.0` |
| `laravel-package` / `laravel-package-spatie` / `filament-plugin` / `nova-tool` | `package-boost-laravel ^0.5.0` | `package-boost-laravel ^0.7.0` (0.7.0 is the `boost-core ^0.6` release; pbl is `type: library` — it never had an `allow-plugins` entry to remove) |

`laravel-project` is unaffected — it uses `laravel/boost`, not `sandermuller/boost-core`.

### `config.allow-plugins` — drop `sandermuller/boost-core`

boost-core 0.6.0 is `type: library`, no longer a composer-plugin. The `sandermuller/boost-core: true` allow-plugins entry is unnecessary — Composer ignores it; harmless but stale. `audit-<category>.md` flags it; `upgrade-<category>.md` removes it on confirmation. `sandermuller/package-boost-php` stays in `allow-plugins` — it remains `type: composer-plugin` through 0.7.0+.

### `post-install-cmd` / `post-update-cmd` switch to `BoostAutoSync::run`

Auto-firing hooks should be silent-by-default. `::runWithSummary` was wrong for these hooks (always printed a sync summary on `composer install` — noise on routine no-op installs). The canonical wiring is now:

- `post-install-cmd` / `post-update-cmd` → `BoostAutoSync::run`
- User-invoked scripts (e.g. `composer sync-ai`) — `::runWithSummary` stays correct there, where silence would read as a no-op.

From boost-core 0.6.0, `run()` prints the one-line sync summary only when `wrote>0` (silent on routine no-op installs, visible on real syncs). `audit-<category>.md` flags a stale `::runWithSummary` in those two hooks; `upgrade-<category>.md` replaces with `::run`.

### `BaseCommandAdapter` removed (composer-plugin authors only)

boost-core 0.6.0 removed its `BaseCommandAdapter` class. The composer-plugin phase docs previously cited it as a reference pattern; that citation is dropped. Plugins shipping Composer commands should extend `Composer\Command\BaseCommand` directly — the native parent. The adapter idiom solved a dual-surface problem (plugin + standalone bin) specific to boost-core and is not a general fix path.

### `composer boost:*` commands gone

The `composer boost:install` / `composer boost:sync` plugin commands are gone. Use the standalone bin instead:

```bash
# In a project (cwd is the package, vendor/ present):
vendor/bin/boost install        # was: composer boost:install
vendor/bin/boost sync           # was: composer boost:sync

# After `composer global require` (any cwd — runs from Composer's global vendor/bin):
composer global exec -- boost sync --scope=user --all   # new: global skill refresh
```

---

## 0.6.x → 0.7.0

0.7.0 changes what repo-init scaffolds — new packages ship `sandermuller/boost-skills` and a tag-configured `boost.php`. Upgrade repo-init itself:

```bash
composer global update sandermuller/repo-init
```

### New: boost-skills + the skill-tag picker

A newly bootstrapped package now gets `sandermuller/boost-skills` (in `require-dev` and the `boost.php` `withAllowedVendors()`), and the bootstrap flow interactively prompts for which skill tags to activate (`php` / `frontend` / `github` / `jira`) — written into `boost.php` as `->withTags(...)`. For a package scaffolded before 0.7.0, `audit-<category>.md` flags `sandermuller/boost-skills` as MISSING and `upgrade-<category>.md` installs it; the tag set is then a manual `boost.php` edit or a `vendor/bin/boost install` re-run. Not breaking.

### Stub constraints → boost 0.5.0 family

Scaffold stubs now pin `sandermuller/package-boost-php` / `sandermuller/package-boost-laravel` at `^0.5.0` (and `skill-bundle`'s direct `sandermuller/boost-core` at `^0.5.0`). boost-core 0.5.0 is required for the `withTags()` API. Existing repos: `audit` surfaces the constraint drift, `upgrade` applies it.

`laravel-project` gets none of this — it uses `laravel/boost`, not `sandermuller/boost-core`.

### New: `shared-stub-skip` key in `per-category-deps.yml`

`references/per-category-deps.yml` gained a `shared-stub-skip` key — a per-category denylist of `stubs/shared/` files a category does not plain-copy. Nothing to do: it does not change what repo-init scaffolds; it only exposes the existing skip behaviour in a machine-readable form for CLI tooling built on `per-category-deps.yml`.

---

## 0.5.x → 0.6.0

0.6.0 adds one file to what repo-init scaffolds. Upgrade repo-init itself the usual way:

```bash
composer global update sandermuller/repo-init
```

### New: `boost.php` scaffolded by default

Newly bootstrapped packages now ship a `boost.php` — boost-core's config — pinning the AI agent set to Claude Code, Copilot, and Codex. For a package scaffolded before 0.6.0, `audit-<category>.md` flags `boost.php` as MISSING and `upgrade-<category>.md` adds it (with the matching `export-ignore` entry in the `.gitattributes` managed block + `.lpv`). Not breaking — boost-core works without `boost.php` (agent selection is just implicit); the file only makes the agent set explicit and deterministic. `laravel-project` does **not** get a `boost.php` — it uses `laravel/boost`, not `sandermuller/boost-core`.

---

## 0.4.x → 0.5.0

0.5.0 changes what repo-init **scaffolds** — the stub `composer.json` files and the per-category dependency map. Upgrading repo-init itself is the usual one-liner:

```bash
composer global update sandermuller/repo-init
```

### If you have a repo scaffolded by repo-init < 0.5.0

Run `audit-<category>.md` then `upgrade-<category>.md` against it. Two findings will surface:

- **Blocking — `config.allow-plugins` missing the boost plugins.** Pre-0.5.0 stubs shipped a `composer.json` that requires a boost umbrella but never allow-listed `sandermuller/boost-core` (a `composer-plugin` pulled in transitively). The result: `composer install --no-interaction` aborts with "blocked by your allow-plugins config". The upgrade phase adds `sandermuller/boost-core` + `sandermuller/package-boost-php` to `config.allow-plugins`. **This is the highest-priority fix** — apply it even if you skip everything else.
- **`post-install-cmd` modernization.** The old POSIX-shell `post-install-cmd` (`if [ "$COMPOSER_DEV_MODE" = "1" ]; then ...`) is Windows-broken. The upgrade phase replaces it with boost-core's `BoostAutoSync::run` callback and adds the missing `post-update-cmd`. (`::run` not `::runWithSummary` — auto-firing hooks should be silent-on-no-op; `::runWithSummary` is for user-invoked scripts. See the `0.7.x → 0.8.0` section.)

### Boost-family dependency remap (BREAKING for new scaffolds)

The boost umbrella is no longer a single shared dev-dep. It is now assigned per category:

| Category | Boost-family dep |
|---|---|
| `php-package`, `phpstan-extension`, `rector-extension`, `composer-plugin` | `sandermuller/package-boost-php` |
| `laravel-package`, `filament-plugin`, `nova-tool` | `sandermuller/package-boost-laravel` |
| `laravel-project` | `laravel/boost` (Laravel's own AI tooling) |
| `skill-bundle` | `sandermuller/boost-core` directly, in runtime `require` |

Existing repos are not force-migrated — audit surfaces the drift; upgrade applies it on confirmation. A `laravel-package` previously carrying `sandermuller/package-boost-php` is migrated to `sandermuller/package-boost-laravel`.

### New `skill-bundle` category

0.5.0 adds a 7th category for distributable packages whose product is AI agent skills (`type: library`, `sandermuller/boost-core` in runtime `require`, ships `resources/boost/skills/`, no `src/`). It has its own bootstrap / audit / upgrade phases. Existing categories are unaffected.

---

## 0.3.x → 0.4.0

**Breaking (user-scope skill path).** `sandermuller/package-boost-php` was bumped to `^0.4.0`, which pulls `sandermuller/boost-core 0.4.0` transitively. boost-core 0.4.0 changes where user-scope skills land:

- **Before:** `~/.{agent}/skills/repo-init/` (bare package basename)
- **After:** `~/.{agent}/skills/sandermuller__repo-init/` (full `vendor__package` slug — `/` replaced by `__`, a sequence the Composer name spec forbids, so distinct packages never collide)

To upgrade:

```bash
composer global update sandermuller/repo-init
```

On the first sync after the upgrade, boost-core's `UserScopeMigrator` performs a **one-time, ownership-checked rename** of the legacy `~/.{agent}/skills/repo-init/` dir to `~/.{agent}/skills/sandermuller__repo-init/` for every enabled agent. It runs only when the legacy dir's contents are provably reproducible from this package's `resources/boost/skills/` tree — if a foreign file is present (a pre-0.2 basename collision with another package), the rename is skipped and the legacy dir is left for manual cleanup.

**What you must do:** nothing in the common case — the migration is automatic. Two exceptions:

- **Hard-coded paths.** If you have scripts, dotfiles, or docs that reference `~/.{agent}/skills/repo-init/` directly, update them to `~/.{agent}/skills/sandermuller__repo-init/`.
- **Pre-0.2 collision state.** If the auto-migration left a legacy `~/.{agent}/skills/repo-init/` dir in place, inspect it, copy any wanted files into `~/.{agent}/skills/sandermuller__repo-init/`, then `rm -rf ~/.{agent}/skills/repo-init/`.

Project-scope `.claude/skills/<skill>/` paths are **unaffected** — the `__` namespacing applies to user-scope (`$HOME`) sync only.

---

## 0.1.0 → 0.x

(No upgrades yet — 0.1.0 is the initial release.)

When 0.2.0 ships, this section gains breaking-change details and migration steps.

---

## Common upgrade patterns

### Stub shape changed

If a stub gained a new key/file/script in a newer repo-init version:

- Run `audit-<category>.md` on each affected target. The audit picks up the new expectation as MISSING.
- Run `upgrade-<category>.md` to apply.

No manual migration needed unless the upgrade is irreversible (e.g. a stub file was REMOVED — see the relevant release section).

### Reference doc renamed / removed

If a phase file referenced an old reference doc that's been removed:

- `audit` may emit "missing reference: …" warnings.
- Upgrade to the matching repo-init MINOR/MAJOR to get the new reference docs.

### Composer.json schema changed

If `composer.json` `extra.repo-init.*` keys are introduced or restructured (none currently, but reserved for v0.2+):

- Schema migration documented in this file per release.

### Skill propagation breakage

If `package-boost` is bumped to a major that changes its propagation contract:

- repo-init's `composer.json` `require` pins the compatible `package-boost` major range.
- On `composer global update`, the new package-boost is pulled in; the `post-update-cmd` hook re-syncs.
- If the user has a project-local install pinned to an older `package-boost`, the project-local install shadows the global one (per SPEC §3.4) — re-run `composer require --dev sandermuller/repo-init` in that project to refresh.
