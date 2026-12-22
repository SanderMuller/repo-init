# Shared PHPStan Preset (`sandermuller/phpstan-preset`) and PHP Config Builder (`sandermuller/phpstan-php-config`)

<!-- spec:planned-at 94e6ada995dd26bd5880b0a6d807c7d3380cf8d6 2026-12-21 -->

## Overview

About 50 repos each keep their own `phpstan.neon(.dist)` with the same includes, parameters and ignores, and these copies drift. This spec defines two Composer packages:

- `sandermuller/phpstan-php-config` is a small, unopinionated builder. A repo writes its PHPStan config in a `phpstan.php` file with a fluent API, and the builder gives PHPStan the array it loads. Other people can use it and contribute to it.
- `sandermuller/phpstan-preset` builds on it, as `sandermuller/rector-preset` builds on Rector's builder. `Preset::app()` and `Preset::package()` return a builder that already holds the shared setup, the extensions it detects and the fixes for known Laravel and Carbon false positives. A repo then keeps only its own paths, ignores and parameter overrides.

**Status:** draft. The user made the design decisions on 2026-12-21 (see `## Assumptions` and `## Resolved Questions`).

## Non-Goals

- **Out of scope:** new PHPStan rules or type extensions. A false positive that a type extension can fix belongs in `hihaho/phpstan-rules` (or upstream). The preset only configures and includes.
- **Out of scope:** a NEON-to-PHP converter command. Each repo migrates by hand (Phase `pilots`, `rollout`).
- **Out of scope:** a typed builder method for each of the 113 PHPStan parameters (`conf/parametersSchema.neon`). The builder types the common ones and has a generic `withParameters()`.
- **Out of scope:** typed "sets" for Symfony, Doctrine or TYPO3 in the builder (the eliashaeussler builder has them). `withParameters()` covers their keys.
- **Out of scope:** the preset's own copy of a PHPStan extension's NEON file. Extensions load through `phpstan/extension-installer`.
- **Anti-goal:** after a repo migrates, PHPStan reports a different set of errors than before, other than the differences listed before the switch.
- **Anti-goal:** after `composer update` of the preset or the builder, PHPStan keeps a container built from the old config.
- **Anti-goal:** the builder package depends on Laravel, on the preset, or on any PHPStan extension. Its only runtime dependency is `phpstan/phpstan`.

## Assumptions

Confirmed by the user in the audit:

- Two packages: the generic builder and the opinionated preset on top of it. The user proposed this split.
- Builder names: `sandermuller/phpstan-php-config`, namespace `SanderMuller\PhpstanPhpConfig`, entry `PHPStanConfig::configure(__DIR__)`.
- PHP floor `^8.4` for both packages, with the repo-init `php-package` scaffold (Pest 5, PHPUnit 13).
- The preset requires the extension stack that 49 of 50 repos already have (§2.2). Larastan, calebdw/phpstan-laravel, symplify/phpstan-rules, hihaho/phpstan-rules, phpstan-phpunit and phpstan-mockery stay optional, and the preset configures each one only when it is loaded. The user first asked for research on version spread (§1.3).
- The preset follows PHPStan's minor version: preset `2.4.x` requires `phpstan/phpstan: ~2.4.0`. The user first asked for research on PHPStan's release cadence (§1.1).
- A repo removes a preset include, rule or ignore with the builder's `without*()` methods, not with preset parameters. The user first asked for research on how many repos need a removal (§1.3).
- When Larastan is loaded, the preset ships three Laravel fixes: the Eloquent dynamic-call ignore, the skeleton config ignore (app only) and the `LARAVEL_VERSION` bootstrap file (§4.4). The relation return-type ignore of the first draft is not needed: type-coverage 2.3.6 fixed the false positive, and the preset requires that version (`## Findings`). The user also asked to check what is being built in hihaho/phpstan-rules (§1.5).
- From hihaho/phpstan-rules, `facade-spy` and `carbon-strict-mode` are on by default. `artisan-pending-command`, `final-class-mocks`, `disallowed-str-limit` and `disallowed-file-responses` are opt-in (§4.5). The user first chose all four test presets as defaults. After the phpstan-rules session reported the adoption cost (§1.5), the user kept `facade-spy`, added `carbon-strict-mode` ("all my projects always use it") and made the others opt-in.

The assistant's calls. The user can correct them by reading this list:

- The spec lives in `repo-init/specs/`, like the rector preset spec, because Phase `repo-init-migration` changes repo-init. Move it into the preset repo when that repo exists.
- A repo keeps a two-line `phpstan.neon.dist` that includes `phpstan.php` (§3.6). Then IDE integrations, CI scripts and a plain `vendor/bin/phpstan analyse` keep finding the config without `-c`.
- The builder always writes the resolved config to a generated, content-addressed include file in `tmpDir` (§3.5). This is not optional: without it, a change in vendor code or detection does not reach PHPStan (§1.1, tested).
- The builder is one mutable class, `PHPStanConfig`: `configure()` creates it, and each `with*()` returns `$this`. Rector splits this into `RectorConfig` and `RectorConfigBuilder`; one class is enough here.
- The terminal call is `->build()`, which writes the generated include and returns `['includes' => [<file>]]`. `->toArray()` returns the resolved config with no side effects, for tests and debugging.
- `without*()` throws an `InvalidArgumentException` when nothing matches, as rector-preset's `withoutSets` does. A typo then fails instead of doing nothing.
- The preset factories take only `?string $projectRoot`. There is no `detect` parameter. This deviates from the option text the user picked ("take only projectRoot and detect"): every detection here decides whether a parameter key is valid, so switching detection off would produce a config that PHPStan rejects (§1.1). `withPaths()` and `without*()` cover every opt-out.
- The builder is versioned on its own semver, starting at `1.0.0`, with `phpstan/phpstan: ^2.1` as the planned floor. CI with `prefer-lowest` confirms the real floor.
- The builder's `1.0.0` and the preset's `2.4.0` are tagged only after a dry run of both pilots on path repositories (Phase `pilot-dry-run`). Real repos then use the public API before it freezes.
- The preset's first release is `2.4.0`.
- Paths per profile follow the repo-init stubs (§4.2). `database/migrations` stays in the app paths, because PHPStan only reads code, unlike Rector.
- An opt-in hihaho preset is added by its vendor path: `->withIncludes(['vendor/hihaho/phpstan-rules/presets/artisan-pending-command.neon'])` (§4.5). There is no enum: an enum of another package's file names would turn a rename in hihaho into a breaking change in the preset.
- For apps, the preset derives the two hihaho parameters that feed type inference (§4.5): `routeFiles` from `routes/` and its subfolders, and `routeBindingProviders` as every class in `app/Providers/`. The rule families `unescapedHtml` and `swallowedException` stay inert, as hihaho ships them. They add errors, and only 5 repos set them today (§1.5), so a repo opts in with one `withParameters()` line.
- From the cold-reader check:
  - Optional extensions get a `conflict` below the version that knows every key the preset writes (§2.2). The 6 repos on hihaho/phpstan-rules below 4.0 upgrade it when they adopt the preset.
  - `withParameters()` and `withConfig()` get `replace: true`, so a repo can drop a list value a preset set (§3.2).
  - `without*()` acts on the entries present at the time of the call. Include paths are normalised before they are compared (§3.2).
  - `facade-spy` and `carbon-strict-mode` apply to both profiles; the named-argument manifest only to apps (§4.5).
  - Derived paths are absolute (§4.5).
  - Boot tests run two legs: every optional extension with Larastan, and none (§5). The cold-reader check added a third, calebdw, leg; the evaluation pass removed it, because the preset writes no calebdw key. mijntp's migration covers calebdw (Open Question 2).
  - A migration bumps the dependencies before it takes the "before" output (§6.2).
  - Outward-facing steps need the user's go-ahead each time: creating a GitHub repo, registering on Packagist, pushing, and opening a PR. The user tags every release.
  - The four new hihaho/phpstan-rules presets ship in 4.2.0 (released). The preset's `require-dev` uses `hihaho/phpstan-rules: ^4.2`.
- The package-only test ignores for a package's own `@internal` symbols (rector-preset's 8 identifiers, boost-core's regex) stay out of v1. They vary per repo, and an unscoped version would also hide calls to third-party internal API in tests.
- No `calebdw/phpstan-laravel` configuration in v1. Only mijntp requires it in `composer.json` (its `laravel:` block is at mijntp/phpstan.neon:189). hihaho's checkout has it in `vendor/` (v1.14.1), but hihaho's `composer.lock` on `master` has Larastan 3.11.0, so its vendor comes from another branch (§1.3).
- The preset never enables the options that repo-init's `phpstan-config.md` lists under "Probed and rejected" (`checkMissingCallableSignature`, `checkBenevolentUnionTypes`, `type_perfect.no_mixed` and so on).
- From the evaluation pass:
  - The builder has a typed method only for what the preset calls, plus `withConfig()` for sections other than `parameters`. Other keys (`scanFiles`, `scanDirectories`, `stubFiles`, the `analyse` form of `excludePaths`, `rawMessage`, `count`) go through `withParameters()`, which resolves their paths too (§3.3). Adding a method later is not a breaking change; removing one after 1.0.0 is.
  - `withLevel()` does not validate. PHPStan 2.4.0 fails on a level it does not know (§1.1, tested).
  - Mockery gets a `conflict` below 1.6.13, the floor of `facade-spy`, in place of a version check (§2.2). A consumer on an older Mockery cannot install the preset.
  - The builder never touches or prunes a generated include. Each file is a few KB in a cache directory. A prune would race with a concurrent run: run A finds the file, run B deletes it, and A's `touch()` creates an empty file.
  - A preset release removes a default only in a new minor (the PHPStan-minor release), and the release notes list it as breaking, because a repo's `without*()` call for that default then throws (§2.2).

---

## Terminology

- **Entry file:** the repo's `phpstan.php`, which returns the builder's `build()` result.
- **Generated include:** the PHP file that `build()` writes into `tmpDir`, holding the resolved config array. PHPStan loads it as an include.
- **Loaded extension:** a package listed in `PHPStan\ExtensionInstaller\GeneratedConfig::EXTENSIONS`. "Installed" is not enough: a repo can tell extension-installer to ignore a package, and then its parameters do not exist.
- **Profile:** `app` (Laravel application) or `package` (Composer package), as in rector-preset.

---

## 1. Current State (research)

Facts traced on 2026-12-21. PHPStan facts come from the 2.4.0 phar in `rector-preset/vendor/phpstan/phpstan/phpstan.phar`. "Tested" means a run in a scratch project with that phar.

### 1.1 How PHPStan loads a PHP config

| Fact | Evidence |
|---|---|
| A `.php` config file is loaded with Nette's `PhpAdapter`, which does `return require $file;` with an `array` return type. The file must return a plain array. | `src/DependencyInjection/ContainerFactory.php`, `getConfigFiles()`: `if (str_ends_with($configFile, '.php')) { $data = $phpAdapter->load($configFile); }`. `vendor/nette/di/src/DI/Config/Adapters/PhpAdapter.php:21-23`. |
| The same branch exists in 2.1.31. | finconnect's phar. |
| `phpstan.php` is never auto-discovered. | `src/Command/CommandHelper.php`: `$discoverableConfigNames = ['.phpstan.neon', 'phpstan.neon', '.phpstan.neon.dist', 'phpstan.neon.dist', '.phpstan.dist.neon', 'phpstan.dist.neon']`. |
| `-c phpstan.php` works, and a `phpstan.neon.dist` with `includes: [phpstan.php]` works. | Tested. |
| `includes` in a PHP array work. A relative include resolves against the including file. `phar://phpstan.phar/conf/bleedingEdge.neon` works from PHP. | `getConfigFiles()` and `expandIncludedFile()`; tested. |
| Relative paths in parameters are expanded only by the NEON reader. The keys are in `expandRelativePaths` (`conf/parametersSchema.neon`): `paths`, `excludePaths` (and `analyse`, `analyseAndScan`), `ignoreErrors[].path` and `[].paths`, `bootstrapFiles`, `scanFiles`, `scanDirectories`, `tmpDir`, `pro.tmpDir`, `memoryLimitFile`, `benchmarkFile`, `stubFiles`, `symfony.consoleApplicationLoader`, `symfony.containerXmlPath` and `doctrine.objectManagerLoader`. | `LoaderFactory::createLoader()` passes the list to `NeonCachedFileReader` only. Tested: an `ignoreErrors` entry with `paths: ['src/*']` in a PHP config did not match (the error stayed, plus an unmatched-ignore error). With an absolute path it matched. |
| The container cache key holds the static parameters (among them the list `allConfigFiles` and `usedLevel`) and a SHA-256 of each config file's content. It does not hold what a PHP config returns. | `Configurator::loadContainer()`, `getAllConfigFilesHashes()`. |
| So a `phpstan.php` whose result depends on anything outside its own text gives a stale container. | Tested: `ignoreErrors` read from a flag file. After the flag changed, PHPStan kept the old result in both directions, until the cache was cleared. `level` is the one exception, because `usedLevel` is in the key. |
| Fix: write the resolved array to a generated `.php` file and return `['includes' => [<file>]]`. The file's hash is then in the key. | Tested: three flag changes in a row, each result correct. |
| An unknown parameter key fails the run. | Tested without Larastan: `Invalid configuration: Unexpected item 'parameters › checkModelProperties'`. |
| A file included twice fails the run. | `ContainerFactory::detectDuplicateIncludedFiles()` throws `DuplicateIncludedFilesException`. |
| Inside `phpstan.php`, the project's autoloader works. `Composer\InstalledVersions::getAllRawData()` returns two installations: `phpstan/phpstan-src` (the phar) first, then the project. `GeneratedConfig::EXTENSIONS` can be read. | Probed with a PHP config from rector-preset: 2 roots, 10 loaded extensions. |
| On a host with `pcntl`, one run executes the entry file 3 times, all in the main process. The workers are forked from the booted main process and do not execute it. A spawned worker (no `pcntl`, for example on Windows) gets `--configuration` and executes it again. | Tested on macOS with 400 files: 10 workers, and a `phpstan.php` that logs its PID and arguments ran 3 times, all as `analyse` with one PID. `CommandHelper` loads the project config to read `paths`, `level` and `tmpDir` (`src/Command/CommandHelper.php:203-218`), and `ContainerFactory` loads it again. `src/Parallel/ForkedProcess.php:94` forks; `src/Process/ProcessHelper.php:76-77` passes the config to a spawned worker. |
| A level PHPStan does not know fails the run: "Level config file …/conf/config.level11.neon was not found." The `--level` option wins over the config's `level`. | Tested with `level: 11`. `src/Command/CommandHelper.php:214-229`. |
| `--generate-baseline` works with a PHP config that includes the baseline. PHPStan skips the file it generates. | Tested. `getConfigFiles()` and `NeonLoader::load()` compare against `generateBaselineFile`. |
| `phpstan dump-parameters --json` works with a PHP config. | Tested. |
| PHPStan prunes containers that no run used in 7 days. | repo-init `references/phpstan-config.md`, "Container cache — no prune script". |
| The maintainer calls PHP configs undocumented: "it's supported only because @mglaman needed it for phpstan-drupal" (2021-01-20). He also wrote: "I discourage you to actually use .php for configs. Neon is much nicer." (2022-01-07). | [phpstan/phpstan#4393](https://github.com/phpstan/phpstan/issues/4393), [discussion #6316](https://github.com/phpstan/phpstan/discussions/6316). |
| Release cadence: 2.1 lasted 17 months (57 patches). 2.2 came on 2026-05-28, 2.3 on 2026-10-06 and 2.4 on 2026-12-04. | Packagist. |

### 1.2 Prior art

- **eliashaeussler/phpstan-config 4.0.0** (2025-12-09, about 839k installs) has a fluent `Config::create(__DIR__)->in()->not()->level()->withBleedingEdge()->withBaseline()->with()->bootstrapFiles()->stubFiles()->useCacheDir()->ignoreError()->withSet(fn (SymfonySet $s) => ...)->toArray()`. It has sets for Doctrine, Symfony and TYPO3, and none for Laravel. The README says it is personal, with no support and no pull requests. The licence is GPL-3.0-or-later: take ideas from its API, and copy no code into these MIT packages. Its README ends with `return $config->toArray();`, so it hands PHPStan the plain array. NEEDS-CONFIRMATION: whether it handles the stale container of §1.1.
- **symplify/phpstan-php-config** converted `phpstan.php` to NEON with a CLI in the PHPStan 0.12 days. It is abandoned.
- **hosmelq/php-coding-standard, matchory/coding-style, waynestate/pinstripe, konradmichalik/phpstan-typo3-preset**: shared presets that ship a PHP builder for Rector or ECS, but only static NEON files for PHPStan.

### 1.3 Survey of the repos

50 configs under `~/Documents/GitHub`: 20 Laravel apps and 30 packages. Forks (rector-src, phpstan-src, rector-laravel, phpstan-laravel) and the phpstan-rules repo itself are left out. The canonical stubs are `repo-init/stubs/*/phpstan.neon.dist`. `laravel-package`, `filament-plugin`, `nova-tool` and `laravel-package-spatie` are `php-package` plus a `workbench` path. `composer-plugin`, `phpstan-extension` and `rector-extension` are the same as `php-package`. `laravel-project` adds the Larastan and hihaho blocks, two test ignores and `excludePaths`.

Shared by almost every repo:

- `includes`: `bleedingEdge` and the three spaze sets (dangerous, execution, insecure) in 48. A baseline in 50.
- `tmpDir: .cache/phpstan` in 49. `editorUrl` (the PhpStorm URL) in 46. `treatPhpDocTypesAsCertain: false` in 48.
- `strictRules.allRules: true` in 36, false in 12. `type_coverage` in all 50 (constant at 0 in 15; below 100 elsewhere in 5). `cognitive_complexity` 80/20 in 34. `type_perfect` in 46, with 15 different flag combinations.
- `level: max` in 39 (12 of 20 apps, 27 of 30 packages).
- The five "Off at every level" flags (`checkTooWide*` ×3, `reportAlwaysTrueInLastCondition`, `reportAnyTypeWideningInVarTag`) in 15 to 17 repos only (the count depends on the flag). They came into the stub recently.
- `symplify` block in 22 or 23, and the hand-picked rules in 25 or 26 (a `grep` count and the survey agent's count differ by one). 18 repos turn all 10 sets off.
- Ignores: `trait.unused` in 37. `method.internalClass` scoped to tests in 29. `symplify.noDynamicName` scoped to tests in 19.

Extensions (`composer.json`): extension-installer, strict-rules, deprecation-rules, type-coverage, cognitive-complexity and disallowed-calls are in 49 of 50 (all except `connect`). All are on one major each: 1.x, 2.x, 2.x, 2.x, 1.x and 4.x. Locked spaze versions run from 4.6 to 4.15. `phpstan/phpstan` is a direct require in only 14 repos; the others get it through Larastan. Locked PHPStan: 18 on 2.4, 12 on 2.3, 11 on 2.2, 8 on 2.1. type-coverage 2.3 and later bundles type-perfect: the 10 repos on 2.0 to 2.2 also install `rector/type-perfect`, and the repos on 2.3 or later do not (INFERRED from lock data). Larastan in 37, calebdw/phpstan-laravel in 1 (mijntp), symplify/phpstan-rules in 31, hihaho/phpstan-rules in 12.

Deviations a repo would still need, from the survey:

- Value overrides, which a later `withParameters()` handles: level (11 repos), `strictRules.allRules: false` (12), `cognitive_complexity` (16), `type_coverage` below 100 (5), `reportUnmatchedIgnoredErrors: false` (8, the legacy apps).
- List removals: only one repo, 123metpensioen, which leaves out `NoGlobalConstRule`.

Laravel false positives with no project name (survey citations checked by hand):

- Larastan declares Eloquent builder methods as `@method static`, so strict-rules flags every `Model::query()->...->count()` chain as `staticMethod.dynamicCall`. Repos solve it in three ways: a message-scoped ignore (RivalByte/phpstan.neon.dist:149-157, colorguide:93-101, colorguide-accounts:93-101, productaivideo:100-108), `strictRules.dynamicCallOnStaticMethod: false` (azzeria:46, lensmeadow:61, catalog-tagging:28, 123metpensioen:87, mijntp:151), or `allRules: false` (household-ledger:41-46).
- type-perfect's `narrowReturnObjectType` fires on every relation method, because `belongsTo()` returns exactly `BelongsTo` (RivalByte:139-147).
- `arrayFilter.strict` on the skeleton's `config/app.php` and `config/database.php` (catalog-tagging:74-80).
- 5 repos ship a `phpstan-bootstrap.php` that defines `LARAVEL_VERSION` when it is not defined yet. Four read `Application::VERSION`; richter reads the version through `InstalledVersions`. The files differ in wording and guards, so they are not copies. Larastan can leave the constant undefined and then crash in `LarastanStubFilesExtension` (larastan#2480; the docblock in RivalByte/phpstan-bootstrap.php). Config lines: RivalByte:13, boost-pipeline:11, dipcatch:29, mijntp:32, richter:42.
- The Eloquent dynamic-call false positive depends on the Larastan version. productaivideo:100-105 says Larastan 3.12.2 reports the methods the Eloquent builder forwards to the query builder, and `Request` macros such as `Request::validate()`, while hihaho on Larastan 3.11.0 does not report them.

Carbon: the Carbon ignores in the repos name a project's macros (hihaho:351-353) or `App\Models` (dipcatch:168, htm:88). Carbon ships its own PHPStan extension (`vendor/nesbot/carbon/extension.neon`, loaded by extension-installer). Its `MacroExtension` resolves a macro only when `hasMacro()` returns true in the PHPStan process (`src/Carbon/PHPStan/MacroExtension.php:64-76`). See Open Question 1.

### 1.4 What rector-preset gives to reuse (at 779efc8)

- `src/Internal/ComposerProject.php:31` `current()` picks the Composer installation that contains the package. A PHPStan run has the same two-installation problem (§1.1). `isInstalled()` (`:48`) ignores the root package.
- `src/Internal/ProjectRoot.php:16`, `src/Internal/CacheDirectory.php:19` (race-tolerant `mkdir`), `src/Internal/BaseConfig.php:52` (relative or absolute directory).
- `PUBLIC_API.md`, the version scheme, and `tests/Fixtures/laravel-app` and `tests/Fixtures/package-project` with a boot test.

### 1.5 hihaho/phpstan-rules (main at 3899267)

Since v4.1.1, main has four new opt-in presets in `presets/`, none released yet: `carbon-strict-mode.neon`, `artisan-pending-command.neon`, `facade-spy.neon` and `final-class-mocks.neon`. `disallowed-str-limit.neon` and `disallowed-file-responses.neon` shipped in v4.1.1. Conditions from the README and from the session that works in that repo:

- `carbon-strict-mode`: correct only when strict mode stays on globally and no Carbon subclass sets `$createFromFormatFunction`. When those do not hold, it hides real nulls.
- `facade-spy`: needs Mockery 1.6.13 or later (1.6.12 gives a new false positive on `->twice()`). Outside `*/tests/*` it reports `hihaho.testing.facadeSpyOutsideTests`. Ignores for the old `staticMethod.notFound` become unmatched.
- `artisan-pending-command`: needs spaze 4.9 or later. It bans `withoutMockingConsoleOutput()` and `$mockConsoleOutput`.
- `final-class-mocks`: does nothing without dg/bypass-finals. Adoption is noisy: on finconnect it cleared 32 ignores and showed about 100 new errors (reported by that session; not checked here).
- `disallowed-file-responses`: fails without `fileResponsePaths`, which has no default.
- An unmerged branch has a 5.0.0 draft that requires PHPStan `^2.3.5` and removes the named-argument manifest file (reported by that session as `presets/named-argument-manifest.neon`; on main the file is at the package root, `named-argument-manifest.neon`, and no local branch shows the draft, so NEEDS-CONFIRMATION). The presets ship in 4.2.0 or 5.0.0; the version is the user's call.
- `unescapedHtml` and `swallowedException` first appear in v4.0.0, `routeFiles` in v3.12.0 and `routeBindingProviders` in v3.11.0 (`git log -S` on `extension.neon`). Six repos lock older versions in `composer.lock`: cbt-coach and hihaho-translation-manager on v2.1.0, RivalByte on v3.15.2, and catalog-tagging, hihaho and macrocrumb on v3.18.1.
- The parameters `unescapedHtml`, `swallowedException`, `routeBindingProviders` and `routeFiles` default to empty in `extension.neon`, so the rules do nothing until a repo sets them. `named-argument-manifest.neon` defaults its namespaces to `App`, `Database\Factories`, `Tests`, and its `outputPath` to `named-arguments-manifest.json`.
- `unescapedHtml` and `swallowedException` are rules: `extension.neon:60-75` ships them inert "until a project opts in". 5 repos set them: 123metpensioen, collectiq, hihaho, mijntp and towerdefense. `routeFiles` and `routeBindingProviders` feed a return-type extension that only infers types. It returns no binding for a provider class that does not exist or declares none (`src/ReturnTypes/RouteBindingReturnTypeExtension.php:143-175`).
- Survey of these parameters: the PSR-4 entries for `App\`, `Database\Factories\` and `Tests\` are the same in every repo that uses them. `routeBindingProviders` is wrong in 3 of 6 repos: dipcatch names a `RouteServiceProvider` that does not exist, and towerdefense and RivalByte name an `AppServiceProvider` with no `Route::model(` or `Route::bind(` (checked). `routeFiles` lists only some of the route files in 4 repos (survey agent). hihaho keeps route files in a subfolder too (`routes/api/player.php`, `routes/api/v2.php`).

---

## 2. Package Identity and Versioning

### 2.1 `sandermuller/phpstan-php-config`

- **Namespace:** `SanderMuller\PhpstanPhpConfig`. **Type:** `library`. **Licence:** MIT.
- **`require`:** `php: ^8.4`, `phpstan/phpstan: ^2.1`. Nothing else.
- **Version scheme:** its own semver, from `1.0.0`. The public API is the class `PHPStanConfig` (§3). Everything else is `@internal`.
- **PHPStan breaks:** the builder allows every PHPStan 2.x from its floor. When a PHPStan release breaks PHP config loading, the weekly job fails (§5), and the builder ships a patch with a `conflict` on that PHPStan version until it has a fix.
- **Contributions:** a `CONTRIBUTING.md` that states the scope: core PHPStan parameters and the generated include. No framework or extension opinions; those go in presets such as `sandermuller/phpstan-preset`.
- **Built from:** the repo-init `php-package` category.

### 2.2 `sandermuller/phpstan-preset`

- **Namespace:** `SanderMuller\PhpstanPreset`. **Type:** `library`. **Licence:** MIT. Consumers install it with `require-dev`.
- **`require`:**
  - `php: ^8.4`, `composer-runtime-api: ^2.2`
  - `phpstan/phpstan: ~2.4.0`, `sandermuller/phpstan-php-config: ^1.0`
  - `phpstan/extension-installer: ^1.4`, `phpstan/phpstan-strict-rules: ^2.0`, `phpstan/phpstan-deprecation-rules: ^2.0`
  - `tomasvotruba/type-coverage: ^2.3.6` (bundles type-perfect; 2.3.6 skips a relation return that differs only in generics, see `## Findings`), `tomasvotruba/cognitive-complexity: ^1.0`
  - `spaze/phpstan-disallowed-calls: ^4.9` (the floor of the artisan preset)
- **`suggest`:** `larastan/larastan`, `calebdw/phpstan-laravel`, `symplify/phpstan-rules`, `hihaho/phpstan-rules`, `phpstan/phpstan-phpunit`, `phpstan/phpstan-mockery`.
- **`conflict`:** each optional extension below the version that knows every key the preset writes for it, because an unknown key fails the run (§1.1):
  - `symplify/phpstan-rules: <14.19`: older versions reject the `modern` and `collections` keys (repo-init `phpstan-config.md`, "Symplify rules").
  - `hihaho/phpstan-rules: <4.0`: `unescapedHtml` and `swallowedException` exist from v4.0.0 (§1.5). v4 requires PHP 8.4, as the preset does.
  - `mockery/mockery: <1.6.13`: older versions give `facade-spy` a false positive on `->twice()` (§1.5).
  - `larastan/larastan: <3.4`: 3.4.0 added `checkConfigTypes` (3.3.1 does not have it).
  - `rector/type-perfect: *`: next to type-coverage the run fails with "Multiple services of type Rector\TypePerfect\Reflection\MethodNodeAnalyser found" (checked in Phase `preset-scaffold`).
- **Version scheme:** the major and minor follow PHPStan. Package `2.4.x` requires `~2.4.0`; when PHPStan releases 2.5.0, the package releases `2.5.0` with `~2.5.0` after its boot tests pass. The patch number is the package's own.
- **Preset changes:** a new default, ignore or detection ships in any patch release. Removing a default waits for the next minor (the PHPStan-minor release), because a repo's `without*()` call for that default then throws (§3.2). The release notes list every change in which errors PHPStan reports, and list a removal as breaking.
- **Factory parameters:** as in rector-preset (`PUBLIC_API.md:11`), the parameters of `Preset::app()` and `Preset::package()` do not change in a way that breaks existing calls inside one minor.
- **Builder API:** the factories return the builder's `PHPStanConfig`, so the builder's API is part of the preset's. The preset requires the builder at `^1.0`; a builder `2.0` needs a new preset minor.
- **Consumers** require `sandermuller/phpstan-preset: ^2.4`. Each release pins PHPStan to its own minor, so `composer update` moves the preset and PHPStan together. A repo removes the extension requires that the preset now carries.
- **Dogfooding:** the preset's own repo analyses itself with `Preset::package()`.

---

## 3. Builder API (`sandermuller/phpstan-php-config`)

### 3.1 Entry and terminal calls

```php
<?php declare(strict_types=1);

use SanderMuller\PhpstanPhpConfig\PHPStanConfig;

return PHPStanConfig::configure(__DIR__)
    ->withPaths(['src', 'tests'])
    ->withLevel('max')
    ->withBleedingEdge()
    ->withBaseline()
    ->withIgnoredError(identifier: 'trait.unused', reportUnmatched: false)
    ->build();
```

- `PHPStanConfig::configure(string $projectRoot): self`, on a `final` class. The root goes through `realpath()`; a root that is not a directory throws a `RuntimeException`.
- `toArray(): array` returns the resolved config: absolute paths, the sections `includes`, `rules`, `parameters` and any raw sections. It has no side effects.
- `build(): array` writes the generated include (§3.5) and returns `['includes' => [<absolute path>]]`. This is what the entry file returns.

### 3.2 Methods

Every method returns `$this`. "Append" adds to the end; `toArray()` removes duplicates (§3.3).

| Method | Writes | Semantics |
|---|---|---|
| `withPaths(list<string>)` | `parameters.paths` | Replaces. A preset's detected paths are replaced, not extended. |
| `withExcludePaths(list<string>)` | `parameters.excludePaths.analyseAndScan` | Appends. PHPStan reads only the `{analyse, analyseAndScan}` form from a PHP config, so `toArray()` also moves a list given through `withParameters()` to `analyseAndScan` (`## Findings`). |
| `withLevel(int\|string)` | `parameters.level` | Replaces. PHPStan validates the value: a level it does not know fails the run (§1.1). |
| `withTmpDir(string)` | `parameters.tmpDir` | Replaces. |
| `withBootstrapFiles(list<string>)` | `parameters.bootstrapFiles` | Appends. |
| `withIncludes(list<string>)` | `includes` | Appends. |
| `withBleedingEdge()` | `includes` | Adds `phar://phpstan.phar/conf/bleedingEdge.neon`. Calling it twice has no extra effect. |
| `withBaseline(string $file = 'phpstan-baseline.neon')` | `includes` | Adds the file only when it exists. |
| `withRules(list<class-string>)` | `rules` | Appends. |
| `withIgnoredError(?string $identifier = null, ?string $message = null, list<string> $paths = [], ?bool $reportUnmatched = null)` | `parameters.ignoreErrors[]` | Appends one entry. At least one of identifier or message is required, or it throws an `InvalidArgumentException`. Null arguments are left out of the entry. An entry with `rawMessage`, `count` or the singular `path` goes through `withParameters()`. |
| `withParameters(array $parameters, bool $replace = false)` | `parameters` | Deep merge, with Nette's rules: maps merge, lists append, scalars replace. With `replace: true`, each top-level key given replaces the builder's value for that key. This is how a repo drops a list value a preset set, for example `excludePaths`, `bootstrapFiles` or `unescapedHtml`. |
| `withConfig(array $config, bool $replace = false)` | any top-level section, for example `services` or `conditionalTags` | Same as `withParameters()`. |
| `withoutIncludes(list<string>)`, `withoutRules(list<class-string>)`, `withoutIgnoredErrors(list<string> $identifiers)` | — | Remove the matching entries present at the time of the call. A later `with*()` call can add an entry again. An identifier removes every ignore entry with that identifier. A value that matches nothing throws an `InvalidArgumentException` that lists what exists. |

Include paths are normalised before they are stored and before they are compared: made absolute against the project root (§3.3), then passed through `realpath()` when the file exists. So `vendor/hihaho/...`, an absolute path and the `…/vendor/composer/../hihaho/...` form that `InstalledVersions::getInstallPath()` returns all match the same entry. A path whose file does not exist stays as given, and PHPStan reports the missing include.

The builder does not validate extension parameter names: it cannot know which extensions are loaded. PHPStan reports an unknown key itself (§1.1).

### 3.3 Path resolution

At `toArray()`, the builder makes every path absolute in the typed methods' keys, in `includes`, and in every key of PHPStan's `expandRelativePaths` list (§1.1) that comes in through `withParameters()`, `ignoreErrors[].path` and `[].paths` included. It also resolves the top-level `attributeServicesDirectories` from `withConfig()`, which is in the same list. So a PHP config resolves paths the same way as a NEON file next to it. The builder uses the 2.4.0 list for every supported PHPStan version: an absolute path is valid in every version, so a key that an older version does not expand is still correct.

- A path is kept as it is when it is absolute (`#^([A-Za-z]:)?[/\\]#`), has a scheme (`phar://`), starts with `%` (a PHPStan parameter such as `%currentWorkingDirectory%`), or starts with `*` (a pattern such as `*/tests/*`, which the NEON reader also keeps).
- Otherwise the project root is put in front, and `.` and `..` segments are resolved, as the NEON reader does. Globs such as `tests/*` keep their pattern.
- Path parameters of other extensions (for example `facadeSpyTestPaths`) are passed as given. Each extension documents how it resolves them.

After resolution, `toArray()` removes duplicate entries from `includes`, `rules` and each path-list key, whichever method added them, and keeps the first position. A duplicate include would fail the run (§1.1).

### 3.4 Values

`toArray()` throws an `InvalidArgumentException` when a value is not a scalar, null or array (for example an object or a closure). `var_export()` cannot write such a value into the generated include.

### 3.5 The generated include

Why: the container key hashes config files, not their output (§1.1). Preset defaults live in vendor code, detection reads the project, and a repo can `glob()`. None of that changes the entry file's hash, so without a generated file PHPStan keeps a stale container.

- **Location:** `<base>/phpstan-php-config/config-<first 16 hex of sha256(content)>.php`. `<base>` is the resolved `tmpDir` when set, otherwise `sys_get_temp_dir() . '/phpstan'` (PHPStan's own default, `src/Command/CommandHelper.php:300-301`). The content holds absolute paths, so two projects share a name only when their configs are equal, and then the shared file is correct for both.
- **Content:** `<?php declare(strict_types=1);`, a comment that names the package and says "do not edit", then `return <var_export of toArray()>;`. No timestamp: the same config must give the same bytes.
- **Write:** only when the file is missing. Write to a temporary file in the same directory, then `rename()`, so a concurrent reader never sees half a file. Create the directory when it is missing, tolerating a race (port rector-preset's `CacheDirectory::ensure()`).
- **No cleanup:** the builder never touches or deletes a generated file. Each config change leaves one old file of a few KB in the cache directory. A prune would race with a concurrent run (see `## Assumptions`). When something else deletes the file (an OS temp cleaner, `rm -rf .cache`), the next `build()` writes it again under the same name, so PHPStan keeps its container.
- **Why content-addressed:** one run executes the entry file several times, and a spawned worker executes it again (§1.1). The same config gives the same name, so these repeat runs write nothing. Two runs with different results (for example a different environment variable) each get their own file, and neither overwrites the other's. A new config gives a new file name, so `allConfigFiles` changes and PHPStan builds a new container.

### 3.6 Wiring in a repo

`phpstan.neon.dist`, the file PHPStan and the tools discover:

```neon
includes:
    - phpstan.php
```

`phpstan.php` holds the builder chain and returns `->build()`. A developer's local `phpstan.neon` can still include `phpstan.neon.dist` and add to it.

---

## 4. Preset (`sandermuller/phpstan-preset`)

### 4.1 Factory

```php
<?php declare(strict_types=1);

use SanderMuller\PhpstanPreset\Preset;

return Preset::app()
    ->withIgnoredError(identifier: 'argument.type', paths: ['tests/Legacy/*'])
    ->withoutRules([Symplify\PHPStanRules\Rules\NoGlobalConstRule::class])
    ->build();
```

- `Preset::app(?string $projectRoot = null): PHPStanConfig` and `Preset::package(?string $projectRoot = null): PHPStanConfig`.
- The root defaults to the root of the Composer installation that contains the preset (port `ComposerProject` and `ProjectRoot`, §1.4).
- extension-installer ships `GeneratedConfig` as a stub with an empty `EXTENSIONS` list and replaces it when its plugin runs. When the list is empty (the plugin is not allowed in `allow-plugins`, or never ran), the factory throws a `RuntimeException` that names `config.allow-plugins.phpstan/extension-installer`. The preset requires several extensions, so an empty list always means the plugin did not run.
- An extension counts as loaded only when it is in `GeneratedConfig::EXTENSIONS` (see Terminology). The root package never counts.

### 4.2 Base (both profiles)

| Setting | Value | Condition |
|---|---|---|
| `tmpDir` | `.cache/phpstan` | always |
| `level` | `max` | always |
| `includes` | `bleedingEdge`; the baseline `phpstan-baseline.neon` | the baseline only when the file exists |
| `editorUrl` | `phpstorm://open?file=%%file%%&line=%%line%%` | always |
| `treatPhpDocTypesAsCertain` | `false` | always |
| `checkTooWideReturnTypesInProtectedAndPublicMethods`, `checkTooWideParameterOutInProtectedAndPublicMethods`, `checkTooWideThrowTypesInProtectedAndPublicMethods`, `reportAlwaysTrueInLastCondition`, `reportAnyTypeWideningInVarTag` | `true` | always. New for 33 repos: each migration lists the new errors. |
| ignore `trait.unused` | `reportUnmatched: false` | always |
| ignore `method.internalClass` in `tests/*` | `reportUnmatched: false` | always (Pest's expectation API is `@internal`) |
| `paths` | app: each of `app`, `config`, `database`, `routes`, `tests` that exists. package: each of `src`, `tests`, `workbench` that exists. | `withPaths()` replaces them |
| `excludePaths` | `bootstrap/cache`, `.cache` | app, each when it exists |
| ignores `staticMethod.alreadyNarrowedType`, `method.alreadyNarrowedType` in `tests/*` | `reportUnmatched: false` | app (the skeleton's `assertTrue(true)`) |

`phpVersion` is not set: PHPStan 2 derives it from `composer.json` `require.php` (repo-init `phpstan-config.md`, "PHP version").

### 4.3 The required stack (each when loaded)

| Extension | Setting |
|---|---|
| `phpstan/phpstan-strict-rules` | `strictRules.allRules: true` |
| `tomasvotruba/type-coverage` | `type_coverage`: `return`, `param`, `property`, `constant` at 100. No `declare` key (deprecated in 2.5.1). `type_perfect`: `null_over_false`, `narrow_return`, `narrow_param` true. |
| `tomasvotruba/cognitive-complexity` | `cognitive_complexity`: `class: 80`, `function: 20` |
| `spaze/phpstan-disallowed-calls` | includes `disallowed-dangerous-calls.neon`, `disallowed-execution-calls.neon`, `disallowed-insecure-calls.neon` (extension-installer loads only its `extension.neon`) |

`phpstan/phpstan-deprecation-rules` needs no setting.

### 4.4 Optional extensions (each when loaded)

| Extension | Setting | Profile |
|---|---|---|
| `symplify/phpstan-rules` | all 10 `symplify.*` sets `false`; the 11 rules of the `laravel-project` stub; ignore `symplify.noDynamicName` in `tests/*` (`reportUnmatched: false`) | both |
| `larastan/larastan` | `noEnvCallsOutsideOfConfig: true`, `checkModelProperties: true`, `checkModelAppends: true`, `checkOctaneCompatibility: false`, `checkConfigTypes: true` | app |
| `larastan/larastan` | `bootstrapFiles`: the preset's own `resources/phpstan-bootstrap.php`, which defines `LARAVEL_VERSION` from `Application::VERSION` when it is not defined yet and the class exists (§1.3) | both |
| `larastan/larastan` + strict-rules | ignore A below | both |
| strict-rules + `laravel/framework` installed | ignore `arrayFilter.strict` on `config/app.php` and `config/database.php`, each when it exists, `reportUnmatched: false` (catalog-tagging:74-80) | app |

- **Ignore A:** `identifier: staticMethod.dynamicCall`, `reportUnmatched: false`, and this message pattern. It covers the Eloquent builder (RivalByte:149-157) and the `Request` macros that Larastan 3.12 reports (productaivideo:100-108):

  ```
  #^Dynamic call to static method Illuminate\\(Database\\Eloquent\\Builder|Http\\Request)\b#
  ```

- **No relation return-type ignore.** RivalByte:139-147 ignores `typePerfect.narrowReturnObjectType` on `Illuminate\\Database\\Eloquent\\Relations\\`. type-coverage 2.3.6 skips a return type that differs only in generics (TomasVotruba/type-coverage#87), which was the cause, so the preset requires `^2.3.6` instead. The fixture's relation method proves it: the boot test reports no error for it.

Each preset ignore carries a one-line comment in the source that gives the reason and the survey source, as the repos do today.

The patterns above are written as the value PHPStan receives, which is also the NEON single-quoted form the repos use. In PHP source, each `\\` becomes `\\\\` in a single-quoted string. These ignores have `reportUnmatched: false`, so a wrong escape fails silently: the boot fixtures therefore hold an Eloquent builder chain and a relation method, and a test runs them with `reportUnmatched` forced on (§5).

### 4.5 `hihaho/phpstan-rules` (when loaded)

Default includes, each only when the file exists in the installed version:

| File | Condition | Profile |
|---|---|---|
| `presets/facade-spy.neon` | `mockery/mockery` is installed (the `conflict` of §2.2 keeps it at 1.6.13 or later) | both |
| `presets/carbon-strict-mode.neon` | `nesbot/carbon` is installed | both |
| `named-argument-manifest.neon` (package root), plus `namedArgumentManifest.outputPath: <root>/.config/named-arguments-manifest.json` | `hihaho/rector-rules` is installed (it reads the manifest) | app. Its default namespaces (`App`, `Database\Factories`, `Tests`) fit an app, not a package. |

The preset finds each file through `InstalledVersions::getInstallPath('hihaho/phpstan-rules')`. A repo adds an opt-in preset, or removes a default, by its vendor path. The builder normalises both forms to the same path (§3.2):

- Add: `->withIncludes(['vendor/hihaho/phpstan-rules/presets/artisan-pending-command.neon'])`. The opt-in files are `artisan-pending-command`, `final-class-mocks`, `disallowed-str-limit` and `disallowed-file-responses`.
- Remove: `->withoutIncludes(['vendor/hihaho/phpstan-rules/presets/carbon-strict-mode.neon'])`.

Derived parameters, app profile only. Both feed hihaho's route-binding return-type extension, which only infers types (§1.5):

- `routeFiles`: every `.php` file under `routes/`, subfolders included, except `routes/console.php` and `routes/channels.php`, as absolute paths. hihaho resolves this key against the working directory with `is_file()`, so a relative path breaks when PHPStan runs from another directory.
- `routeBindingProviders`: the class `App\Providers\<name>` for each `app/Providers/*.php`. hihaho returns no binding for a provider that declares none or does not exist (§1.5), so listing every provider is safe.
- A repo replaces either with `withParameters([...], replace: true)` (§3.2).

The rule families `unescapedHtml` and `swallowedException` stay inert, as hihaho ships them (§1.5). A repo opts in with:

```php
->withParameters(['unescapedHtml' => ['namespaces' => ['App']], 'swallowedException' => ['namespaces' => ['App']]])
```

`carbon-strict-mode` is on by default by the user's decision (§1.5 lists its conditions). The README states the conditions and gives the removal line above.

---

## 5. Testing and CI

**Builder:**

- Unit tests for each method of §3.2: merge rules, path resolution (relative, `./`, absolute, Windows, `phar://`, `%param%`, globs), dedupe across methods at `toArray()`, `without*()` throws on no match, the value check of §3.4.
- Boot tests that run the real PHPStan on a fixture project, each with the entry file:
  - `-c phpstan.php`, and the NEON stub without `-c`.
  - The stale-container test of §1.1: a fixture whose entry file reads a flag file. Change the flag three times and assert each result. Without the generated include this test fails, so it is the proof that §3.5 works.
  - A relative `ignoreErrors` path matches.
  - `--generate-baseline` with the baseline included.
  - `dump-parameters --json` shows absolute paths.
- CI matrix: PHP 8.4 and 8.5 × `prefer-lowest`/`prefer-stable`. A separate `phpstan-floor` job runs the builder suite on the `phpstan/phpstan` floor without the dev tools, because those tools keep `prefer-lowest` above the floor (`## Findings`).
- A weekly scheduled job on the newest PHPStan release, so a release that drops or changes PHP config loading fails within a week.

**Preset:**

- Detection tests with an injected `ComposerProject` and an injected list of loaded extensions, as rector-preset's tests inject the package list.
- Boot tests: each profile runs `phpstan analyse` on its fixture (`tests/Fixtures/laravel-app`, `tests/Fixtures/package-project`) in two legs: every optional extension with Larastan, and none. This proves that no parameter key is unknown and that no include is a duplicate. There is no calebdw leg: the preset writes no calebdw key, and calebdw and Larastan cannot load together (repo-init `phpstan-config.md`, "calebdw/phpstan-laravel in place of larastan").
- Each optional extension's boot leg also runs at the `conflict` floor of §2.2 (`prefer-lowest`), so a key that the lowest allowed version does not know fails CI.
- The ignore test of §4.4: the fixtures hold an Eloquent builder chain, a relation method and the skeleton `config/app.php`, and the test asserts that each preset ignore matches.
- A test that every hihaho preset file the preset names exists in the installed hihaho/phpstan-rules, run in the weekly job too.
- CI matrix as for the builder. A weekly job on `prefer-stable`.
- Dependabot watches `phpstan/phpstan`. A new PHPStan minor is a manual preset release (§2.2).

---

## 6. Migration

### 6.1 repo-init

- Replace the 9 `stubs/*/phpstan.neon.dist` files with the two-line stub of §3.6 plus a `phpstan.php` that calls `Preset::app()` or `Preset::package()`.
- Per-category dev deps: add `sandermuller/phpstan-preset`. Remove the packages the preset requires (§2.2).
- Rewrite `references/phpstan-config.md` around the preset: what the preset sets, and what a repo still owns. Keep the "Probed and rejected" and "Baseline" sections.
- Update the audit and upgrade phases. The audit flags a repo that does not use the preset. The upgrade replaces a hand-written config and keeps the project's own ignores, paths and overrides.

### 6.2 Repos

For each repo:

1. Bump the dependencies first, with the old config still in place: PHPStan 2.4, type-coverage 2.3 or later, spaze 4.9 or later, hihaho/phpstan-rules 4.0 or later, and Mockery 1.6.13 or later where Mockery is used. Fix or baseline what the bump alone reports, in its own commit. Then the comparison below shows config differences only.
2. Run `vendor/bin/phpstan dump-parameters --json` and `vendor/bin/phpstan analyse --error-format=json`, and keep both outputs.
3. Write down the expected differences: for example the five flags of §4.2, the hihaho presets, absolute derived paths (§4.5), and paths. In the new `phpstan.php`, an `ignoreErrors` entry with the singular `path:` (20 configs) becomes `paths: [...]` in `withIgnoredError()`, or moves to `withParameters()` as it is. The 5 repos that set `unescapedHtml` or `swallowedException` keep them with the opt-in line of §4.5.
4. Switch, run both commands again, and compare. The difference must contain only the listed items.
5. Run `vendor/bin/phpstan clear-result-cache` before the final run (repo-init `phpstan-config.md`, "Baseline").

Pilots: boost-core (`package`) and towerdefense (`app`; its config is the same as the `laravel-project` stub). Each pilot runs this procedure twice: first as a dry run on a local branch with path repositories, before any tag (Phase `pilot-dry-run`), then on the released versions for its PR (Phase `pilots`). Then the other repos, one PR each.

---

## Edge Cases

| Scenario | Handling |
|----------|----------|
| A repo runs `vendor/bin/phpstan` with `phpstan.php` but no NEON stub | PHPStan finds no config. The README and the repo-init stubs always ship the stub (§3.6). |
| The entry file returns the builder and forgets `->build()` | Nette's `Loader` fails with "Cannot use object of type … as array", which names the class (tested with a stand-in class). The README shows `->build()` in every example. |
| The preset's defaults change after `composer update` | New content gives a new generated file name, so PHPStan builds a new container (§3.5). The builder's flag test and its "two configs give two files" test prove the mechanism (Phase `builder-generated-include`). |
| Detection or an environment variable changes the result while `phpstan.php` stays the same | Same mechanism. Phase `builder-generated-include`, the flag test. |
| One run executes the entry file several times (§1.1) | Same content, same file: no second write. |
| Two runs of one project produce different configs at the same time | Content-addressed names, so they never overwrite each other (§3.5). |
| `tmpDir` does not exist yet (fresh clone, CI) | The builder creates it, tolerating a race. Unit test. |
| No `tmpDir` set and several projects share the system temp directory | Each config holds absolute paths, so two projects get two names. Equal content gives one shared file, which is correct for both (§3.5). |
| An OS temp cleaner or `rm -rf .cache` deletes a generated file | The next `build()` writes it again under the same name (§3.5). Unit test. |
| `withLevel()` gets a level PHPStan does not know | PHPStan fails with "Level config file … was not found" (§1.1). |
| A relative path in `withParameters()`, for example `ignoreErrors[].paths` | Resolved against the project root for every `expandRelativePaths` key (§3.3). Boot test. |
| A non-exportable value (object, closure) | `toArray()` throws an `InvalidArgumentException` (§3.4). Unit test. |
| `without*()` names an entry the builder does not hold | Throws, listing what exists. Unit test. |
| An extension is installed but ignored by extension-installer | Not in `GeneratedConfig::EXTENSIONS`, so the preset sets none of its keys. Detection test. |
| extension-installer is not allowed in `allow-plugins` | The factory throws and names the setting (§4.1). Unit test. |
| A repo includes an extension NEON file that extension-installer also loads | PHPStan throws `DuplicateIncludedFilesException`. The preset never includes an auto-loaded file. The README warns. |
| `--generate-baseline` while the baseline is included through the generated file | PHPStan skips the file it generates (§1.1). Builder boot test. |
| No baseline file | `withBaseline()` adds nothing. |
| The preset runs on a repo that is itself one of the detected extensions (hihaho/phpstan-rules) | The root package never counts as loaded (§4.1). Detection test. |
| The installed hihaho/phpstan-rules has no preset files yet (v4.1.1) or has dropped `named-argument-manifest.neon` (the 5.0.0 draft) | Each file is included only when it exists (§4.5). Detection test with both shapes. |
| Mockery is older than 1.6.13 | Composer refuses it through the `conflict` (§2.2). |
| A preset release drops a default that a repo removes with `without*()` | That call would throw, so a removal ships only in a new minor and the release notes list it as breaking (§2.2). |
| A repo turns Carbon strict mode off | `carbon-strict-mode` hides real nulls there. Before migrating a repo, search it for `useStrictMode(false)` and `'strictMode' => false`. On a hit, remove the include in that repo and note it in `## Findings`. |
| A repo still requires `rector/type-perfect` | Composer refuses it through the `conflict` (§2.2): the two packages cannot load together. |
| symplify/phpstan-rules below 14.19, hihaho/phpstan-rules below 4.0, or a Larastan without `checkConfigTypes` | Composer refuses it through the `conflict` (§2.2). The boot legs at the floors prove each floor (§5). |
| A preset ignore regex is escaped wrongly | `reportUnmatched: false` would hide it. The ignore test runs with `reportUnmatched` forced on (§4.4, §5). |
| A repo needs to drop a list value the preset set (`excludePaths`, the Larastan bootstrap file, derived `routeFiles`) | `withParameters([...], replace: true)` (§3.2). Unit test. |
| A PHPStan release drops `.php` config loading | Consumers stay on the pinned minor. The weekly job fails, and the next preset release waits for a fix (§2.2, §5). |
| `withPaths()` after the preset | Replaces the detected paths (§3.2). Preset test. |
| The CLI passes `--level` | PHPStan's CLI wins, as with NEON (§1.1). No handling needed. |

## Implementation

### Phase 1: Scaffold the builder (Priority: HIGH)

**ID:** builder-scaffold · **Depends:** none

- [x] Create `SanderMuller/phpstan-php-config` from the repo-init `php-package` stub — the standard tooling and CI. Ask the user before creating the GitHub repo and before registering it on Packagist (local repo made with `repo new`; GitHub and Packagist wait for the user, see `## Findings`)
- [x] `composer.json`: `php: ^8.4`, `phpstan/phpstan: ^2.1`, MIT — §2.1
- [x] Tests — a smoke test that `PHPStanConfig::configure()` returns a `PHPStanConfig`

### Phase 2: Builder core (Priority: HIGH)

**ID:** builder-core · **Depends:** builder-scaffold

- [x] `PHPStanConfig` with `configure()` and every method of §3.2
- [x] Merge rules for `withParameters()` and `withConfig()` — maps merge, lists append, scalars replace
- [x] Path resolution and the dedupe of §3.3, with the `expandRelativePaths` key list copied from PHPStan 2.4.0 and a comment that names its source
- [x] `toArray()` with the value check of §3.4
- [x] Include path normalisation — §3.2
- [x] Tests — each method; the merge rules and `replace: true`; each path form; an include added through `withIncludes()` and again through `withConfig()` appears once; a relative, an absolute and the `vendor/composer/../` form of one include match one entry; `without*()` acts at call time and throws on no match; an object value throws

### Phase 3: Generated include and boot tests (Priority: HIGH)

**ID:** builder-generated-include · **Depends:** builder-core

- [x] `build()`: location, content and atomic write — §3.5
- [x] Race-tolerant directory creation — port `rector-preset/src/Internal/CacheDirectory.php:19`
- [x] Boot fixture project under `tests/Fixtures/`
- [x] Tests — the boot tests of §5 for the builder, the stale-container flag test included; two different configs give two files; a deleted generated file is written again under the same name

### Phase 4: Scaffold the preset (Priority: HIGH)

**ID:** preset-scaffold · **Depends:** none

- [x] Create `SanderMuller/phpstan-preset` from the repo-init `php-package` stub. Ask the user before creating the GitHub repo — outward-facing (local repo made with `repo new`; the GitHub repo waits for the user)
- [x] `composer.json` of §2.2. Until the builder's `1.0.0` exists, use a path repository to `../phpstan-php-config`, and remove it before the first release
- [x] Fixtures `tests/Fixtures/laravel-app` and `tests/Fixtures/package-project`, shaped like rector-preset's
- [x] Check whether `rector/type-perfect` next to type-coverage 2.3 fails; add the `conflict` if it does — §2.2
- [x] Find the Larastan version that added `checkConfigTypes` and add the `conflict` — §2.2
- [x] `require-dev` `hihaho/phpstan-rules: dev-main` until it releases the four new presets — §1.5
- [x] Tests — a smoke test that `Preset` exists

### Phase 5: Base preset and the required stack (Priority: HIGH)

**ID:** preset-base · **Depends:** builder-core, preset-scaffold

- [x] Port `ComposerProject` and `ProjectRoot` from rector-preset — §1.4
- [x] Loaded-extension reader on `GeneratedConfig::EXTENSIONS`, injectable for tests, and the missing-class error — §4.1
- [x] `Profile` enum (`App`, `Package`) with the base settings and paths of §4.2
- [x] The required-stack settings of §4.3
- [x] Tests — each row of §4.2 and §4.3 on and off; paths per profile; `withPaths()` replaces; an ignored extension gets no keys; the root package never counts

### Phase 6: Optional extensions and Laravel fixes (Priority: HIGH)

**ID:** preset-extensions · **Depends:** preset-base

- [x] symplify, Larastan and the Laravel fixes of §4.4, the bootstrap file included
- [x] hihaho/phpstan-rules defaults and the derived parameters of §4.5
- [x] Tests — each row of §4.4 and §4.5 on and off; the hihaho file checks with v4.1.1-shaped and 5.0.0-draft-shaped fixtures; route files (a subfolder included) and binding providers from fixture files; `unescapedHtml` and `swallowedException` stay unset; a default removed by its vendor path is gone

### Phase 7: Preset boot tests and CI (Priority: HIGH)

**ID:** preset-boot-ci · **Depends:** preset-extensions, builder-generated-include

- [x] Boot tests per profile in the two legs, each also at the `conflict` floors — §5
- [x] The ignore test with the Eloquent chain, relation method and skeleton config fixtures — §4.4, §5
- [x] The hihaho file test — §5
- [x] CI matrix, the weekly job, Dependabot on `phpstan/phpstan`
- [x] Tests — CI is green on every leg; record the run in `## Findings`

### Phase 8: Pilot dry run (Priority: HIGH)

**ID:** pilot-dry-run · **Depends:** preset-boot-ci

- [x] In boost-core (`Preset::package()`) and towerdefense (`Preset::app()`), on a local branch: point Composer at both packages with path repositories, and run the procedure of §6.2. Push nothing
- [x] Write each difference into `## Findings`. Fix the builder or the preset where a difference is not project-specific, or where a pilot needs a method the builder lacks
- [x] Tests — in each pilot, the `dump-parameters` and `analyse` comparisons of §6.2 show only the listed differences

### Phase 9: Builder CI, docs and release (Priority: HIGH)

**ID:** builder-release · **Depends:** pilot-dry-run

- [x] CI matrix PHP 8.4–8.5 × lowest/stable, and the weekly job on the newest PHPStan — §5
- [x] Raise the `phpstan/phpstan` floor to the lowest version where the boot tests pass, and record it in `## Findings`
- [x] README: wiring (§3.6), the method table, why `build()` writes a file, and the maintainer's stance on PHP configs (§1.1)
- [x] `PUBLIC_API.md` and `CONTRIBUTING.md` — §2.1
- [x] Release notes in `internal/release-notes-1.0.0.md`; the user tags `1.0.0`
- [x] Tests — the README examples run as a boot fixture

### Phase 10: Preset docs and first release (Priority: HIGH)

**ID:** preset-release · **Depends:** builder-release

- [x] Replace the path repository with `sandermuller/phpstan-php-config: ^1.0`, and `dev-main` of hihaho/phpstan-rules with the release that ships the presets — Resolved Question 5
- [x] Ask the user to register the package on Packagist — outward-facing (asked in the Phase 10 handoff)
- [x] README: install, the two profiles, the settings tables of §4, what a repo still owns, how to remove a default, the opt-in hihaho presets and rule families, the `carbon-strict-mode` condition and the version scheme
- [x] `PUBLIC_API.md`: `Preset` and the compatibility policy of §2.2; everything else `@internal`
- [x] Release notes in `internal/release-notes-2.4.0.md`; the user tags `2.4.0`
- [x] Tests — the README examples run as a boot fixture

### Phase 11: repo-init migration (Priority: MEDIUM)

**ID:** repo-init-migration · **Depends:** preset-release

- [x] Rewrite the 9 stubs and the per-category deps — §6.1
- [x] Rewrite `references/phpstan-config.md` — §6.1
- [x] Update the audit and upgrade phases — §6.1
- [x] Tests — the repo-init stub checks pass; a newly scaffolded package and app run `phpstan analyse` with no errors

### Phase 12: Pilot PRs (Priority: MEDIUM)

**ID:** pilots · **Depends:** preset-release

- [x] Switch both dry-run branches from the path repositories to the released versions, and run the comparisons of §6.2 again
- [x] Ask the user before pushing each branch and opening its PR — outward-facing
- [x] Tests — the comparisons show the same differences as the dry run

### Phase 13: Rollout (Priority: LOW)

**ID:** rollout · **Depends:** pilots, repo-init-migration

- [x] Migrate the other repos, one PR each — §6.2. Ask the user before each push. Record each repo that stays out, with the reason
- [x] Tests — the comparisons of §6.2 in each PR

---

## STOP Conditions

Stop and report — do not improvise — if any of these proves false during implementation:

1. **PHPStan loads a `.php` config with `includes` and resolves a PHP include** (§1.1). If a version in the planned range does not, the builder's floor or the whole approach changes.
2. **The generated include fixes the stale container** (§1.1, §3.5). If the flag test fails with the generated file, the preset cannot ship detection safely.
3. **`GeneratedConfig::EXTENSIONS` lists exactly the loaded extensions** (§4.1). If it lists ignored packages too, the preset can write keys PHPStan rejects.
4. **The preset's Laravel ignores and the hihaho defaults do not change which errors a pilot reports, other than the listed differences** (§6.2). If a pilot shows unlisted changes, stop before the rollout.
5. **The released hihaho preset file names match §4.5.** If the release renames them, update §4.5 before Phase `preset-extensions` ships.

---

## Open Questions

1. **Carbon macros.** Carbon's `MacroExtension` resolves a macro only when it is registered in the PHPStan process (§1.3). hihaho registers its macros with `mixin()` in `MacroServiceProvider` and still ignores 11 macro names (hihaho/phpstan.neon:351-353). Why the registered macros are not resolved is not traced. If a bootstrap that registers them fixes it, the preset could offer one. Research during the rollout; not needed for v1.
2. **calebdw/phpstan-laravel.** Do the Eloquent dynamic-call and relation ignores of §4.4 also apply under calebdw? Check in mijntp during the rollout.
3. **A lasting guard for Carbon strict mode.** The guard in `## Edge Cases` is a search at migration time. A later `useStrictMode(false)` would make `carbon-strict-mode` hide real nulls with no warning. The best place for a lasting check is a rule in hihaho's `carbon-strict-mode.neon` itself. Another option is a spaze `disallowedStaticCalls` entry in the preset, but whether spaze can match on an argument value is NEEDS-CONFIRMATION. Not needed for v1.
4. **Route derivation in hihaho/phpstan-rules.** `routeFiles` and `routeBindingProviders` depend on how hihaho reads routes, so hihaho could derive them itself as defaults. The preset's derivation (§4.5) then goes away. This needs a hihaho change. Not needed for v1.

---

## Resolved Questions

1. **Does the preset require the extension stack, or only suggest it?** **Decision:** require phpstan/phpstan and the 6 packages that 49 of 50 repos have; detect the rest. **Rationale:** one `composer require` gives the whole setup, and the major-level constraints conflict with no repo (§1.3).
2. **How is the preset versioned?** **Decision:** follow PHPStan's minor, `2.4.x` with `~2.4.0`. **Rationale:** each PHPStan minor changes which errors bleedingEdge and the rules report, so the preset moves with it after its boot tests pass, as rector-preset follows Rector (`PUBLIC_API.md:7-9`). The cost is one release every 2 to 4 months (§1.1). The risk that a minor breaks PHP config loading sits in the builder, which handles it with a `conflict` release (§2.1).
3. **How does a repo remove a preset default?** **Decision:** the builder's `without*()` methods. **Rationale:** one mechanism for every preset built on the builder; the preset factories need no flag per default. Only one repo needs a list removal today (§1.3).
4. **Which hihaho/phpstan-rules presets are on by default?** **Decision:** `facade-spy` (with Mockery 1.6.13 or later) and `carbon-strict-mode` (with nesbot/carbon). The others are opt-in. **Rationale:** the user keeps Carbon strict mode on in every project. `artisan-pending-command` and `final-class-mocks` add errors on adoption (§1.5).
5. **Which hihaho/phpstan-rules release ships the presets?** **Decision:** 4.2.0, released on 2026-12-21 with the six preset files under the names of §1.5. **Rationale:** the file names and the parameters `facadeSpyTestPaths` and `fileResponsePaths` did not change, so the preset needs no code change. The preset's `require-dev` and repo-init's `laravel-project` floor are now `^4.2`. The preset keeps `conflict: <4.0`, because its `is_file()` checks skip a preset file that an older release does not ship.
6. **May a repo on the preset turn constant type coverage off?** **Decision:** not when its PHP floor is 8.4 or higher. Only a package that keeps a lower floor (laravel-fluent-validation, `^8.2`) keeps `type_coverage.constant: 0`. **Rationale:** the user's rule from 2026-12-22: the overrides existed only for PHP 8.3, and a repo upgraded to 8.4 types its constants.

---

## Findings

<!-- Notes added during implementation. Do not remove this section. -->

### Builder (Phases 1–3)

- Both repos were made with `repo new … --type=php-package --vendor=sandermuller --php=8.4 --test-framework=pest --skill-tags=php,github -n` (repo-new 1.4.0, repo-init 1.29.0). The tags mirror rector-preset's `.config/boost.php`. The repo-init post-bootstrap checks pass in both: `composer validate`, lock file ignored, no placeholders left, every action pinned, Pint, PHPStan and Rector run, Pest 5.4.0, `validate-gitattributes` valid. Nothing is committed: the user decides when to commit, and the tests run with `vendor/bin/pest --no-tia` until the first commit.
- Not done, outward-facing: the GitHub repos and the Packagist registrations wait for the user's go-ahead.
- Deviation: the generated file name uses SHA-256, not SHA-1. spaze/phpstan-disallowed-calls forbids `sha1()` in this repo's own analysis. §3.5 now says SHA-256.
- Decision: a `tmpDir` that still holds a PHPStan parameter (`%...%`) cannot be resolved by the builder, so the generated include then goes to `sys_get_temp_dir()/phpstan`. Unit test.
- Superseded by the excludePaths finding under `### Preset (Phases 4–7)`: `withExcludePaths()` now always writes `analyseAndScan`.
- The boot tests take about 2.5 minutes: each test runs PHPStan on a fresh copy of the fixture, so each run builds a new container (about 10 s cold). The tests set `PAO_DISABLE=1`, because laravel/pao replaces PHPStan's JSON output when an AI agent runs the tests.
- The stale-container behaviour of §1.1 has its own boot test: the same entry file returning `toArray()` keeps the old result after the flag changes. This is the inversion of the flag test, and it fails when PHPStan starts to hash what a PHP config returns.

### Preset (Phases 4–7)

- Bug found in the builder while the preset analysed itself: PHPStan's NEON loader turns a list of `excludePaths` into `{analyseAndScan: list, analyse: []}` (`NeonAdapter::process()`), and its PHP loader does not. With the list form, PHPStan silently excluded nothing. The builder now writes `analyseAndScan`, and `toArray()` moves list entries given through `withParameters()` there. A builder boot test excludes `src/Broken.php` and expects no error; it fails with the list form.
- The same comparison with `NeonAdapter` showed two more differences, now fixed in the builder: a value that starts with `*` stays as it is, and `.` and `..` segments are resolved. Unit tests.
- Deviation: the relation return-type ignore (old "ignore B") is gone. type-coverage 2.3.6 (commit bb2e1d1, "Skip narrow return when only generics or template type differ") removed the false positive, so the preset requires `tomasvotruba/type-coverage: ^2.3.6`. With 2.5.2 the ignore never matched: the forced-`reportUnmatched` boot test reported it as unmatched. The fixture's `User::team(): BelongsTo` gives no error.
- Larastan added `checkConfigTypes` in 3.4.0 (`extension.neon` at v3.3.1 has no such key), so the conflict is `larastan/larastan: <3.4`. Under Laravel 13 (Testbench 11), `--prefer-lowest` installs Larastan 3.9.3, so the CI floor leg does not reach 3.4.0 itself.
- `rector/type-perfect` next to type-coverage fails the run: "Multiple services of type Rector\TypePerfect\Reflection\MethodNodeAnalyser found". The preset has `conflict: rector/type-perfect: *`.
- Deviation: extension-installer always ships `GeneratedConfig`, as a stub with `EXTENSIONS = []`, so the class is never missing. The factory throws when the list is empty. §4.1 updated. Unit test.
- Decision: `ProjectRoot` is a private method of `PresetFactory`: it has one caller. hihaho's files come from `ComposerProject::installPath()`, which reads the installation that contains the preset, not from `InstalledVersions::getInstallPath()`, which asks every registered installation.
- Decision: the spaze rule sets are included without a file check, unlike the hihaho files: a renamed spaze file then fails the run instead of silently dropping a security check.
- Fixtures: `laravel-app` has an `autoload.php` bootstrap that stands in for Composer's autoloader, because Larastan instantiates the models. The boot test gives the `package-project` copy a `vendor` link, because Larastan boots a package through Testbench, which reads `vendor/autoload.php`. Without the link, Larastan fails with "Laravel framework bootstrap failed".
- Dev dependencies added in both repos: `symfony/process` (the boot tests use it directly; rector-preset declares it too). In the preset: `phpstan/phpstan-phpunit: ^2.0.13`, the first version with `DynamicCallToAssertionIgnoreExtension`. Below it, strict-rules reports `$this->assertSame()` in the fixture as a dynamic call, and the `prefer-lowest` leg fails.
- Dogfooding: the preset repo now has `phpstan.php` with `Preset::package()` and a NEON stub. It ignores the `*.internalClass` and `*.internalEnum` identifiers in `tests/*`, as rector-preset does, because Pest test files have no namespace. `LoadedExtensions` reads `GeneratedConfig::EXTENSIONS` with an inline `@phpstan-ignore` for the internal-API identifiers. The phpstan workflow now hashes `phpstan.php` too. Rector and Pint skip `tests/Fixtures`.
- CI: `run-tests.yml` runs PHP 8.4 and 8.5 × `prefer-lowest`/`prefer-stable` × all/no optional extensions, and weekly on Mondays. The composer entry in `dependabot.yml` already covers `phpstan/phpstan`.
- Not done: "CI is green on every leg". There is no GitHub repo yet (outward-facing, waits for the user), and the path repository to `../phpstan-php-config` cannot resolve in CI until the builder is on Packagist. Local runs in scratch copies on PHP 8.5: all extensions at `prefer-stable` 67 passed; all at `prefer-lowest` 67 passed (Larastan 3.9.3, symplify 14.19.0, Mockery 1.6.13, type-coverage 2.3.6, spaze 4.9.0, strict-rules 2.0.0, PHPStan 2.4.0); none at `prefer-stable` and at `prefer-lowest` 65 passed, 2 skipped (the Larastan and hihaho tests). PHP 8.4, all at `prefer-stable`: 67 passed.

### Pilot dry run (Phase 8)

- Each pilot ran in a local clone in the session scratchpad (`git clone --local`, branch `phpstan-preset-pilot`), with path repositories to both packages. The user's own checkouts are unchanged, and nothing is pushed or committed. A pilot also needs `sandermuller/phpstan-php-config: ^1.0@dev` in its own `require-dev` while the builder is unreleased, because the `@dev` flag of the preset's requirement does not carry over.
- boost-core, `Preset::package()`: PHPStan 2.4.0, type-coverage 2.5.2 and spaze 4.15.1 were already installed, so step 1 of §6.2 needed no bump. Old config and new config both report 0 errors before the flags. `dump-parameters` differences: the five flags of §4.2, `type_perfect.narrow_param` true, `type_coverage.declare` gone (a no-op), the four `path:` ignores now `paths:`, the preset's `method.internalClass` ignore, and the generated include in `allConfigFiles`. `excludePaths` and `paths` are the same. `analyse` adds 2 errors, both from `reportAnyTypeWideningInVarTag`: `varTag.nativeType` in `tests/Unit/Architecture/InternalBoundaryTest.php:144` and `varTag.type` in `tests/Unit/Sync/SyncManifestTest.php:205`. boost-core keeps `type_coverage.constant: 0` with `withParameters()`.
- Finding (procedure): boost-core pins `tomasvotruba/cognitive-complexity: ~1.2.0`. Removing the pin as §6.1 says installs 1.3.0, which alone reports 23 new complexity errors with the old config. A repo keeps a pin that is narrower than the preset's constraint; §6.2 step 1 decides whether to move it.
- Finding (blocker for the boost-core PR, Phase `pilots`): boost-core requires `php: ^8.3` and its CI tests PHP 8.3. The preset and the builder require PHP 8.4, so boost-core's 8.3 CI legs cannot install its dev dependencies. Before Phase `pilots`, the user decides: boost-core raises its floor to 8.4, the 8.3 legs install without the preset, or another package pilots `package()`.
- towerdefense, `Preset::app()` with the `unescapedHtml` and `swallowedException` opt-in line: 0 errors before and after, with hihaho/phpstan-rules v4.1.1 (no preset files) and again with dev-main (3899267, which loads `facade-spy` and `carbon-strict-mode`). `dump-parameters` differences: the preset's bootstrap file, `routeBindingProviders` gains `App\Providers\TypeScriptTransformerServiceProvider`, the `arrayFilter.strict` and `staticMethod.dynamicCall` ignores, and the generated include. `namedArgumentManifest.firstPartyNamespaces` was `[App, App, Database\Factories, Database\Factories, Tests, Tests]` before, because the old config repeats the defaults of the manifest file it includes; the preset leaves the defaults alone. The written manifest is unchanged. Neither pilot turns Carbon strict mode off (`git grep` for `useStrictMode(false)` and `'strictMode' => false`: no hits).
- No pilot difference needed a builder or preset change. The one builder bug (the `excludePaths` list form) came from the preset's own dogfood run (see above).

### Builder and preset docs and release prep (Phases 9 and 10)

- Builder CI: `run-tests.yml` runs PHP 8.4 and 8.5 × `prefer-lowest`/`prefer-stable`, and runs every Monday at 06:00 (`schedule`) and on demand (`workflow_dispatch`). The `prefer-stable` legs of the weekly run use the newest PHPStan 2.x. zizmor reports no findings in either repo.
- Finding: `prefer-lowest` does not reach the builder's `phpstan/phpstan` floor. It installs 2.3.5, because the dev tools need a newer PHPStan: rector/rector 2.9.2 (`^2.3.5`), symplify/phpstan-rules (`^2.3`), pestphp/pest-plugin-phpstan (`^2.2.5`) and type-coverage (`^2.2`). So §5's "prefer-lowest fixes the real floor" does not hold. A separate `phpstan-floor` job removes those dev tools, pins `phpstan/phpstan:2.1.0` and runs the suite.
- Floor: the full builder suite passes on PHPStan 2.1.0 (44 tests, in a scratch copy without the dev tools) and also on 2.0.0 (44 tests). No raise is needed, so `^2.1` stays as planned. Lowering it to `^2.0` is possible; it is the user's call.
- Builder README: the wiring stub, the example, why `build()` writes a file, the method table, and the maintainer's stance (#4393 and discussion #6316). A boot test (`it runs the README example through the NEON stub`) takes the first `<?php` block of the README and runs it through `phpstan.neon.dist`. Tested by hand: a `phpstan.php` that returns the builder without `->build()` fails with "Cannot use object of type SanderMuller\PhpstanPhpConfig\PHPStanConfig as array", the message the README names.
- Builder `PUBLIC_API.md` (the class, its methods, `BLEEDING_EDGE`, and the `conflict` policy) and `CONTRIBUTING.md` (scope: core parameters, path resolution and the generated include; no framework opinions).
- Preset README: install and what the preset requires, the wiring, both profiles, the settings and ignore tables, what a repo still owns, `without*()` and `replace: true`, the opt-in hihaho presets and rule families, the `carbon-strict-mode` condition and the version scheme. A boot test (`it loads each README example`) runs `dump-parameters` on each PHP block of the README against the laravel-app fixture, with a vendor link so the `vendor/hihaho/...` paths resolve. It is skipped without symplify and hihaho, because the examples name them.
- Preset `PUBLIC_API.md`: `Preset::app()`, `Preset::package()`, the builder's API as part of the preset's, and the policy of §2.2.
- Release notes: `internal/release-notes-1.0.0.md` (builder) and `internal/release-notes-2.4.0.md` (preset). Both carry a placeholder `verified-sha`, because neither repo has a commit by the assistant. The user commits, sets the SHA, and tags.
- Not done, and blocked on the user: the GitHub repos, the first commits, Packagist registration, the `1.0.0` and `2.4.0` tags, and a hihaho/phpstan-rules release with the presets (Open Question 3; since resolved, see Resolved Question 5). Until those exist, the preset keeps the path repository and `hihaho/phpstan-rules: dev-main`, so Phase `preset-release` stays open and Phases `repo-init-migration` and `pilots` are not ready.

### repo-init migration (Phase 11)

- Deviation: Phase 11 ran before `preset-release` was complete. That phase waits only on outward-facing steps (Packagist, tags), and Phase 11 changes only local, uncommitted files in repo-init on the branch `phpstan-preset-migration`.
- Stubs: the 9 `phpstan.neon.dist` files are the two-line stub of §3.6. Each of the 8 package stubs gets a `phpstan.php` with `Preset::package()->build()`. The `laravel-project` stub uses `Preset::app()` and keeps `unescapedHtml` and `swallowedException` on for `App`. The stub `composer.json` files require `sandermuller/phpstan-preset: ^2.4` and drop the packages that the preset requires. `phpstan-extension` keeps `phpstan/phpstan: ^2` in `require`.
- Deviation: the stub `phpstan.yml` does not list `phpstan.php`. Its path filter `'**.php'` already matches the file, and `check-stub-drift.sh` compares the stub with laravel-queue-insights' workflow, which a new line would push past the drift threshold. The preset's own `phpstan.yml` now matches the stub. `phpstan.php` is export-ignored in the stub `.gitattributes` files and listed in the `.lpv` stubs; the preset's own `.gitattributes` and `.lpv` now do the same.
- `references/phpstan-config.md` is rewritten around the preset. "Probed and rejected" and "Baseline" stay. A new section, "Moving a repo to the preset", gives the steps that the upgrade phases follow.
- Audit: a repo whose PHPStan config does not use the preset is a NON-CANONICAL finding (MEDIUM) in the 6 audit phases. Upgrade: a prompted "Migrate the PHPStan config to the preset" section in the 6 upgrade phases keeps the repo's own ignores, paths and parameters. `phpstan.php` is notify-only (`references/upgrade-merge-modes.md`).
- Also updated: `per-category-deps.yml`/`.md`, `shared-dev-deps.md`, the bootstrap phases, `checklists/post-bootstrap-verification.md`, `rector-config.md`, `pest-vs-phpunit.md`, `README.md`, and a new `UPGRADING.md` section, "1.29.x → 1.30.0". The version number in that heading is a guess; the user picks the release.
- `hihaho/phpstan-rules` floor for `laravel-project` is `^4.2`, after the 4.2.0 release (Resolved Question 5).
- Not changed: `SPEC.md` still describes the hand-written NEON config (§5.1, §5.5 and the stub tree). `SPEC.md` is the original design record, and its later sections were not kept in step for the rector preset either.
- Checks: every `.github/scripts` check passes, `check-stub-drift.sh` included, and markdownlint (`markdownlint-cli2@0.18`, as in CI) reports 0 errors outside the ignored `internal/`.
- Scaffold test: `repo new` (repo-new 1.4.0 from a scratch copy whose `vendor/sandermuller/repo-init` links to the local repo-init) made a `php-package` and a `laravel-project`. A temporary `COMPOSER_HOME` added path repositories for the unreleased preset (as 2.4.0) and builder (as 1.0.0). In both, `phpstan analyse` reports no errors, `rector --dry-run` and `pint --test` pass, and the tests pass (php-package: 1 Pest test; laravel-project: 5 PHPUnit tests). The app resolves `routeFiles` to `routes/web.php` and `routeBindingProviders` to `App\Providers\AppServiceProvider`, includes `facade-spy.neon` and `carbon-strict-mode.neon` from hihaho/phpstan-rules 4.2.0, and writes `.config/named-arguments-manifest.json`.
- Finding: Herd's `laravel` binary (Laravel CLI 0.4.0) rejects `--git`, so `repo new --type=laravel-project` fails when it is first on `PATH`. The scaffold ran with the Composer-installed Laravel Installer 5.33.0 first on `PATH`. This is a repo-new issue, not a preset issue.

### GitHub repos (after the user's go-ahead)

- The user approved the first signed commits, the public GitHub repos and the push on 2026-12-21. Both repos are on GitHub: SanderMuller/phpstan-php-config (`3b3fb855349b2f656ec2152d8fcac7581e300c0a`) and SanderMuller/phpstan-preset (`ea7f4473984983ec1a3cfd6bf84a41f3b4eff4b1`). Both commits are signed.
- Builder CI is green on every leg of the first push: `run-tests` (PHP 8.4 and 8.5 × `prefer-lowest`/`prefer-stable`, and `PHPStan floor (2.1.0)`), `phpstan`, `rector-check`, `pint-check` and `zizmor`. `internal/release-notes-1.0.0.md` now pins that SHA.
- Preset CI fails at "Install dependencies" in `run-tests`, `phpstan`, `rector-check` and `pint-check`: "The `url` supplied for the path (../phpstan-php-config) repository does not exist". This is the open Phase 10 swap. It goes green after the builder is on Packagist with `1.0.0` and the preset requires `^1.0`. So Phase 7's "CI is green on every leg" stays open for the preset.
- The user registered both packages on Packagist and tagged the builder `v1.0.0` (with a `v`, not the bare `1.0.0` of the release convention). The preset now requires `sandermuller/phpstan-php-config: ^1.0` and has no path repository (signed commit `aa8025c424f81877f9412953651a0a3839351f36`, pushed with the user's go-ahead). This closes Phase 10.
- Preset CI on `aa8025c`: all 8 `run-tests` legs (PHP 8.4 and 8.5 × `prefer-lowest`/`prefer-stable` × all and no extensions) and `phpstan` pass. `rector-check` and `pint-check` did not run, because their path filters skip a change to `composer.json` only. Their last runs, on `ea7f447`, failed at the path repository. Locally, Rector and Pint report no changes on `aa8025c`, and the suite passes on PHP 8.4 and 8.5 (70 tests each). `internal/release-notes-2.4.0.md` now pins `aa8025c`.
- Packagist lists only `dev-main` for the preset. Phase 12 needs the `2.4.0` tag, which the user makes.

### Pilot PRs (Phase 12)

- The user tagged the preset `v2.4.0`. Both `update-changelog` runs (builder `v1.0.0`, preset `v2.4.0`) first failed with "prepend-changelog.sh: Permission denied": `repo new` writes each stub with `file_put_contents()` (repo-new `src/Scaffolder/PackageScaffolder.php:307`, also `LaravelProjectScaffolder.php:346`), so the stub's executable bit (100755 in repo-init) is lost. Both repos now commit the script as 100755 (`4eb65e0`, `a23fdc2`), and the re-run wrote both CHANGELOG entries. The repo-new bug is a follow-up; repo-new has GitHub issues turned off.
- towerdefense, on the released versions: a scratch clone at GitHub `main` (`585aaa8`), branch `phpstan-preset`, signed commit `f979156`, not pushed. Step 1 bumped hihaho/phpstan-rules from 4.1.1 to 4.2.0 under the old config: 0 errors. The switch requires `sandermuller/phpstan-preset: ^2.4` and drops the six packages the preset brings (each pin was a caret floor at the installed version, so nothing moves). After `clear-result-cache`: 0 errors before and after, and the `dump-parameters` difference is the same as the dry run's: the generated include, `phpstan.php`, the two hihaho preset files, the preset's bootstrap file, the `arrayFilter.strict` and `staticMethod.dynamicCall` ignores, absolute `routeFiles` and manifest path, `TypeScriptTransformerServiceProvider` in `routeBindingProviders`, the de-duplicated `firstPartyNamespaces`, and `facadeSpyTestPaths: []` from the facade-spy preset. The written manifest is unchanged. Pint and Rector report no changes, and `composer validate` passes.
- towerdefense keeps `.gitattributes` as it is: `phpstan.php` would go inside the package-boost managed block, and export-ignore does nothing for an app.
- towerdefense PR: SanderMuller/towerdefense#1, pushed and opened with the user's go-ahead, risk Low (the user's rating), marked ready. All 10 checks pass.
- boost-core: the user chose to raise its PHP floor to 8.4. Scratch clone at GitHub `main` (`edb6631`), branch `phpstan-preset`, three signed commits, not pushed: `317fd94` requires PHP `^8.4` (the CI matrix becomes 8.4 `prefer-lowest` and `prefer-stable`, and `docs/packages/boost-core/install.md` says 8.4), `c9594c8` replaces two `@var` tags that `reportAnyTypeWideningInVarTag` reports (the same two as the dry run), and `f93b4b3` switches to the preset. The `~1.2.0` cognitive-complexity pin stays (Phase 8 finding). `phpstan.php` is export-ignored in `.gitattributes` and listed in `.lpv`.
- boost-core comparison: 0 errors before; after the switch, the 2 `varTag` errors, then 0 after `c9594c8`. The `dump-parameters` difference is the same as the dry run's: the five flags, `type_perfect.narrow_param`, `type_coverage.declare` gone, `path:` ignores now `paths:`, the preset's `method.internalClass` ignore, and the generated include. Pint, Rector (with `.cache/rectorContainer` created, as the workflow does) and lean-package-validator pass. The suite has 1477 passed and 2 failed, in `BoostAutoSyncUserScopeTest` (expects the slug `sandermuller-boost-core@1.15.2`). Both also fail on an unchanged `main` in the same clone, so they come from the local clone, not from this change.
- Not changed in boost-core: `docs/guide/installation.md` says "Every family package requires PHP 8.3 or later". That stays true for older boost-core releases; the family packages declare their own floors.
- boost-core PR: SanderMuller/boost-core#16, pushed and opened as a draft with the user's go-ahead, risk Medium (the user's rating, because of the PHP floor). It stays a draft until a human reviewer looks at it.
- Finding: no CI job could start in boost-core, on any branch. The repository requires actions pinned to a full-length commit SHA, and its 8 workflows used tags. At the user's choice, a separate PR, SanderMuller/boost-core#17 (`4fd4468`, risk Low, marked ready), pins every action to the commit its tag pointed to and turns zizmor's `unpinned-uses` rule back on. `ramsey/composer-install@v4` is a branch, so it pins the `4.0.0` release. All 14 checks on #17 pass, including the PHP 8.3 test legs of `main`. #16 merges cleanly with #17. After #17 merges, `main` goes into #16 so that its checks run.

### Rollout (Phase 13)

- The user asked to start the rollout. Each repo is migrated in a scratch clone of GitHub's default branch, on a branch `phpstan-preset`, with the §6.2 comparison. Two scripts port a NEON config: one turns `ignoreErrors` into `withIgnoredError()` calls with their comments, and one restores every other parameter the bare preset changed, except the expected differences.
- Batch 1, pushed with the user's go-ahead (risk Low, 0 errors before and after, expected differences only): rector-preset#35, laravel-go-bridge#3, laravel-rust-bridge#3, laravel-x402-mcp#14, laravel-x402#11, mercalli#29, package-boost-php#4, php-x402#7, richter#16 (all green and ready) and repo-new#11. repo-new had the same unpinned-action problem as boost-core; repo-new#12 pins them (green, ready). After #12 merges, `main` goes into #11.
- boost-core#17 is merged, and #16 now passes all 12 checks, including the two `BoostAutoSyncUserScopeTest` cases that fail only in a local clone.
- Batch 2a, committed and not pushed: dipcatch (public), collectiq (private), 123metpensioen (private). Each has a commit that raises hihaho/phpstan-rules to `^4.2` (4.3.0 installs; 0 errors with the old config), then the switch. 0 errors after. Carried over: 123metpensioen's level 6, its Larastan and strict-rules exceptions and `withoutRules([NoGlobalConstRule])`; collectiq's stricter cognitive limits, its hihaho baseline include and two `services` rules (`withConfig()`); dipcatch's own paths, bootstrap file, `allRules: false` and 55 ignores. dipcatch also moves from a tracked `phpstan.neon` to the `.dist` stub, and its workflow follows.
- Deviation: dipcatch keeps `reportAnyTypeWideningInVarTag: false`, with a comment. The flag reports 16 `@var` tags; fixing them is a follow-up.
- Batch 2b needs a tool bump before the comparison: catalog-tagging, macrocrumb, productaivideo and azzeria run PHPStan 2.2, rivalbyte 2.2.8 with hihaho 3.15, colorguide 2.3.7, and boost-pipeline pins `symplify/phpstan-rules: ~14.16.0` (the preset needs 14.19). catalog-tagging, macrocrumb, rivalbyte and boost-pipeline register none of the 11 symplify rules. productaivideo's `main` reports 5 errors with its own config.
- Out of the rollout: the forks (rector-src, phpstan-src, rector-laravel, phpstan-laravel, larastan-livewire); hihaho/phpstan-rules (§1.3); phpstan-php-config (the preset requires it); eblinqx-sso (Azure DevOps, PHP `^8.1`); colorguide-accounts, hihaho-changelog-3.41.5 and hihaho-phpstan-presets (other checkouts of colorguide and hihaho); household-ledger, lensmeadow and cbt-coach (no git remote). Not chosen by the user yet: the hihaho and blinqx work repos, and the 12 packages below PHP 8.4.
- Finding (preset): richter's own `phpstan-bootstrap.php` falls back to `InstalledVersions` when `Application` does not autoload, because the plain `class_exists()` check was intermittent there. The preset's bootstrap has no fallback. richter keeps its file next to the preset's.
- Finding (procedure): a fresh app clone needs an app key before Larastan can boot. The scratch clones copy `.env.example` to `.env` and set a random key. Two apps need a project `auth.json` for Flux Pro, which was copied from the user's checkout without being read.
- Batch 2a pushed with the user's go-ahead, risk Low, marked ready: SanderMuller/dipcatch#31 (14 checks pass), Collectiq/collectiq#526 (the repo runs no check on this change), 123metpensioen/123metpensioen#1572 (checks pass).
- Batch 2b stops at the tool bump. PHPStan 2.4.1 is out, and the preset's `~2.4.0` allows it. The bump is app maintenance, not a config change: catalog-tagging and macrocrumb need hihaho/phpstan-rules 3.18 raised to 4.x (a major) and symplify raised to 14.19; macrocrumb and rivalbyte cannot update PHPStan or Larastan without unlocking Laravel, Fortify and passkeys; colorguide and azzeria update PHPStan but not Larastan in one step. In the scratch clones these updates also moved unrelated packages, so none of them is committed.
- Batch 2b, at the user's choice "upgrade per app" (risk Medium, drafts): SanderMuller/boost-pipeline#14 (merged), Azzeria-Photography/azzeria#18, SanderMuller/colorguide#1 (merged), SanderMuller/productaivideo#2 (merged), SanderMuller/catalog-tagging#1. All checks pass. Each app first updates its PHPStan tools (catalog-tagging needed hihaho 4, which pulled Laravel 13.48; its 532 tests pass). The symplify rule sets end up off in apps whose config never set them (they were on by default, and symplify 14.22 reports 34 to 90 errors from them). New errors from the newer tools are baselined.
- Finding: the PHPStan update also needs Rector 2.9. Rector 2.6 with PHPStan 2.4.1 fails on every file ("Call to undefined method FuncCall::isPartialFunctionApplication()"), Rector 2.8.5 crashes on some files, Rector 2.9 removed rules that several configs skip (a skip for a missing rule stops Rector), and hihaho/rector-rules 0.22 crashes on Rector 2.9 (it calls a removed Skipper method; 1.8 works). Where Rector 2.9 replaced a skipped rule with a successor (ExplicitNullableObjectInstanceRector, FlipNegatedTernaryInstanceofRector), the successor is skipped too, so no code changes. productaivideo's Rector job also needed `.cache/phpstan` created in CI.
- macrocrumb, committed and not pushed: Composer refused the tool update, because its locked laravel/mcp 0.9 and livewire/livewire 4.4.4 have security advisories. At the user's choice, laravel/mcp moves to ^1.4 with a full update (Laravel 13.48, Livewire 4.4.13). Livewire 4.4.13 answers a ModelNotFoundException in an action with a 404, so two authorization tests now assert the 404 (one fails when the user scope is removed). The suite fails the same 37 tests as main (missing Vite manifest). PHPStan reports 0 errors, and Rector none after hihaho/rector-rules ^1.8.
- Correction: an earlier note here said that every sandermuller/richter release conflicts with laravel/mcp 0.10 and later. That came from a misread of truncated Composer output. richter 0.92.1 conflicts only with `<0.8.0 || >=0.10.0 <1.0.0 || >=2.0.0`, so it allows laravel/mcp 1.x.
- rivalbyte (at the user's request, bump richter and laravel/mcp): richter ^0.92, hihaho/rector-rules ^1.8 and a full update (laravel/mcp 1.4, Laravel 13.48, Livewire 4.4.13, Rector 2.9.4). One authorization test now asserts Livewire's 404. Rector 2.9 changes 42 files. With built assets, the suite fails the same 10 tests as main, before and after the Rector changes. Not committed: the signed commit failed twice with "1Password: failed to fill whole buffer". The changes wait in the scratch clone.
- Started, not migrated: the 12 SanderMuller packages below PHP 8.4 (cloned and installed), and hihaho and mijntp (the user's choice from the work repos). laravel-fluent-validation-phpstan's `main` already requires PHP ^8.4. Five of the packages require SHA-pinned actions and still use tags: Stopwatch, laravel-fluent-validation-phpstan, laravel-fluent-validation-rector, laravel-queue-insights and package-boost-laravel.
- Signing came back after the user fixed 1Password. rivalbyte is pushed as rivalbyte/rivalbyte#5 (draft): the dependency update, the Rector 2.9 changes and the switch (NoGlobalConstRule off: the old config never ran it and it reports 90 global constants; 71 errors baselined). CI fails the same retention tests as `main`.
- macrocrumb#1: CI fails 2 tests in PlanItemScalingTest. With built assets they fail on `main` the same way, so they do not come from this PR.
- Packages below PHP 8.4, pushed as drafts with the user's go-ahead: Stopwatch#25, json#5, laravel-fluent-validation-phpstan#22, laravel-fluent-validation-rector#13, laravel-queue-insights#21, laravel-solana-sdk#4, package-boost-laravel#4, project-boost-laravel#4, socialite-solana#6, solana-php-sdk#6 and solana-pubkey#8. Each has a `build!: require PHP 8.4` commit (composer.json, CI matrix, documented requirement; Stopwatch also its Composer platform PHP), then the switch, with 0 PHPStan errors and passing tests. laravel-fluent-validation-phpstan's `main` already required PHP 8.4. Five repos that require SHA-pinned actions have pin PRs: Stopwatch#26, laravel-fluent-validation-phpstan#23, laravel-fluent-validation-rector#14, laravel-queue-insights#22 and package-boost-laravel#5, all green except one Rector fixture test in laravel-fluent-validation-rector that fails on `main` too. After a pin PR merges, `main` goes into the preset PR.
- laravel-fluent-validation keeps PHP ^8.2, at the user's choice. Its test matrix already removes dev tools that need a newer PHP; it now removes the preset too, and PHPStan runs on 8.4. Two errors from the stricter flags go into the baseline by hand, because `--generate-baseline` would drop the baseline's comments. Committed, not pushed.
- hihaho (develop) and mijntp (development), the user's pick from the work repos: both used a tracked `phpstan.neon`, calebdw/phpstan-laravel and several baselines. The switch keeps their levels (9 and 8), paths, stubs, baselines, phpstan-laravel settings and every ignore, and ports their PHPStan extensions in `tests/PHPStan` with `withConfig(['services' => ...])`. hihaho: 0 errors. mijntp: 10 `@var` tags from reportAnyTypeWideningInVarTag go into the baseline. Workflows and docs that named `phpstan.neon` now name the stub or `phpstan.php`. Committed, not pushed.
- Finding (preset, calebdw): a nested list in `withParameters()` appends. Restoring phpstan-laravel's whole `staticMacroClasses` list doubled the defaults; only the missing classes belong in `phpstan.php`.
- Pushed as drafts with the user's go-ahead: SanderMuller/laravel-fluent-validation#41, hihaho/hihaho#12530 (base `develop`) and blinqx-vh/mijntp#7948 (base `development`, labelled "Volledig met AI gemaakt").
- Left out by the user's choice: the other hihaho and blinqx work repos (hihaho-saml-idp, hihaho-translation-manager, design-system, hihaho-php, hihaho/rector-rules, finconnect, blinqx-shared-services, blinqx-vh/connect, hihaho/laravel-js-store). Left out for the reasons above: the forks, hihaho/phpstan-rules, phpstan-php-config, eblinqx-sso, the extra checkouts and the repos without a remote.
- Every rollout PR is open or merged; the merges are the user's. Four preset PRs (Stopwatch#25, laravel-fluent-validation-phpstan#22, laravel-queue-insights#21, package-boost-laravel#4) run CI only after their pin PR merges and `main` is merged in.
- Resolved Question 6 applied to the rollout PRs: every `type_coverage.constant: 0` override goes where the PHP floor is 8.4 (boost-core#16, macrocrumb#1, json#5, laravel-fluent-validation-phpstan#22, laravel-fluent-validation-rector#13, laravel-queue-insights#21, laravel-solana-sdk#4, package-boost-laravel#4, project-boost-laravel#4, solana-php-sdk#6, and boost-pipeline, whose preset PR was already merged). Eight repos already typed every constant. boost-core typed 114 constants in 42 final classes, laravel-fluent-validation-phpstan 11 and laravel-fluent-validation-rector 13 (one trait), with a Rector run plus 3 by hand. PHPStan reports 0 errors in all of them. laravel-fluent-validation keeps the override for its `^8.2` floor. The Phase 8 note that boost-core keeps `constant: 0` no longer holds.
- Follow-ups on 2026-12-22: the five action-pin PRs are merged and `main` is merged into their preset PRs. laravel-fluent-validation-rector#14 needed a fixture change first, because Rector 2.9.7 leaves partially written names such as `Rule\Unique` as written. The user's format rule (arrays of `withPaths`, `withExcludePaths`, `withIncludes` and `withParameters` one item per line) is applied to every open preset PR, with the loaded configuration checked to be the same before and after. laravel-fluent-validation-rector#13 had lost its `^1.0 <1.3` pin on cognitive-complexity in the migration (the switch kept only `~` pins); it is back. macrocrumb#1 now freezes the date in two plan-limit tests that failed from October on. mijntp#7948 corrects eight setup-php version comments that the security audit flagged.

