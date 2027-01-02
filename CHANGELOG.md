# Changelog

All notable changes to `sandermuller/repo-init` will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

Pre-`1.0.0` releases (0.x.x — historical) introduced breaking changes in MINOR bumps; from 1.0.0 onward repo-init follows standard SemVer (breaking changes ship as MAJOR only). The pre-1.0 entries below remain for reference.

## [1.34.0](https://github.com/sandermuller/repo-init/compare/1.33.0...1.34.0) - 2027-01-02

### Added

- Added the audit finding `RECTOR9` for workflows that save the Rector cache only after a successful run (#40).
- Added a section about this to the [CI cost guide](https://github.com/SanderMuller/repo-init/blob/main/references/ci-costs.md#rector-cache-after-a-failed-run) (#40).

### Changed

- Changed the `rector-check.yml` stub to save the Rector cache after a failed run, except after a Rector warning (#40).

**Full changelog:** <https://github.com/SanderMuller/repo-init/compare/1.33.0...1.34.0>

## [1.33.0](https://github.com/sandermuller/repo-init/compare/1.32.0...1.33.0) - 2026-12-30

### Added

- Added a check of how a repo uses the `sandermuller/*` and `hihaho/*` packages it has (#37). See the [package setup reference](https://github.com/SanderMuller/repo-init/blob/main/references/package-setup.md).
- Added a check for apps that miss the Blade `@php` rule (#38).
- Added a [CI cost guide](https://github.com/SanderMuller/repo-init/blob/main/references/ci-costs.md) with optional measures for Laravel apps (#39).
- Added an audit finding for workflows that run twice per pull request (#33).
- Added upgrade steps for this release to [UPGRADING.md](https://github.com/SanderMuller/repo-init/blob/main/UPGRADING.md#132x--1330-package-setup-check-fewer-ci-runs).

### Changed

- Raised the `sandermuller/laravel-fluent-validation` floor to `^1.60.0` for `laravel-project` (#37). Before 1.60.0, a crafted key can skip a wildcard rule such as `items.*.price`. There is no advisory, so Dependabot does not report it.
- Changed the stub workflows to run once per pull request; a push now runs them only on `main` (#33).
- Changed the package test workflow to run one combination when only action versions change (#34).
  When branch protection requires jobs of the matrix, change the required checks first: an action update does not report those names, so the pull request cannot merge.
- Changed the `laravel-project` PHPStan stub to read `casts()` methods and check queue jobs (#37). This needs larastan 3.12 or later. With `calebdw/phpstan-laravel` the parameters have [other names](https://github.com/SanderMuller/repo-init/blob/main/references/package-setup.md#queue-rules).
- Changed the `npm` entry for Dependabot to group minor and patch updates (#39).
- Removed `type_perfect.narrow_param` from the PHPStan config and the audit (#37).

**Full changelog:** <https://github.com/SanderMuller/repo-init/compare/1.32.0...1.33.0>

## [1.32.0](https://github.com/sandermuller/repo-init/compare/1.31.1...1.32.0) - 2026-12-23

### Added

- Added a [Dependabot reference](https://github.com/SanderMuller/repo-init/blob/main/references/dependabot.md) with the setup, check commands and fixes for failed jobs (#32).
- Added an audit check for Dependabot settings that are off, failing jobs, old alerts and missing entries (#32).
- Added an `npm` entry to `dependabot.yml` in new Laravel projects (#32).
- Added the Nova registry to `dependabot.yml` in new Nova tools. It needs a `NOVA_PASSWORD` Dependabot secret.

### Changed

- Changed the upgrade to add missing entries to `dependabot.yml` instead of replacing the file (#32).
- Changed the bootstrap next steps to name the GitHub settings that security updates need (#32).

**Full changelog:** <https://github.com/SanderMuller/repo-init/compare/1.31.1...1.32.0>

## [1.31.1](https://github.com/sandermuller/repo-init/compare/1.31.0...1.31.1) - 2026-12-22

### Changed

- Raised the `rector/rector` floor of new Rector extensions from `^2` to `^2.6`. The audit flags a lower floor that CI does not test, and the upgrade offers the fix (#31).

### Fixed

- Fixed the `prefer-lowest` job of new Rector extensions, which installed Rector 2.9.2 instead of the lowest supported version (#31).
- Fixed the PHPStan preset and richter install steps, which failed when `-W` updated packages that conflict with locked ones. They now start without `-W` (#30).

**Full changelog:** <https://github.com/SanderMuller/repo-init/compare/1.31.0...1.31.1>

## [1.31.0](https://github.com/sandermuller/repo-init/compare/1.30.1...1.31.0) - 2026-12-22

### Added

- Added `sandermuller/richter` to `laravel-project`, with a config file, an MCP server and an optional CI workflow (#26).
- Added an upgrade step that moves an existing repo to the shared PHPStan preset. It asks first (#26).

### Changed

- Changed the PHPStan stubs to load `sandermuller/phpstan-preset` through a new `phpstan.php` (#26, #28). See [UPGRADING.md](https://github.com/SanderMuller/repo-init/blob/main/UPGRADING.md#130x--1310-phpstan-preset-richter).
- Removed the PHPStan packages that the preset brings from the stub dependency lists (#26, #28).
- Raised the `hihaho/phpstan-rules` floor to `^4.4` for `laravel-project` (#26).

**Full changelog:** <https://github.com/SanderMuller/repo-init/compare/1.30.1...1.31.0>

## [1.30.1](https://github.com/sandermuller/repo-init/compare/1.30.0...1.30.1) - 2026-12-22

### Changed

- Changed the package stubs to test PHP 8.4, 8.5 and 8.6.
- Changed the PHP floor rule: a new PHP release no longer raises the package floor. A `laravel-project` still moves to the newest PHP.

### Fixed

- Fixed new packages dropping PHP 8.4, which 1.30.0 caused. The package floor is `^8.4` again, `--php=` accepts `8.4` (default), `8.5` and `8.6`, and the audit no longer flags a `^8.4` package. See [UPGRADING.md](https://github.com/SanderMuller/repo-init/blob/main/UPGRADING.md#1300--1301-php-84-is-back-for-packages) for a package that 1.30.0 moved to `^8.5`.

**Full changelog:** <https://github.com/SanderMuller/repo-init/compare/1.30.0...1.30.1>

## [1.30.0](https://github.com/sandermuller/repo-init/compare/1.29.0...1.30.0) - 2026-12-22

### Added

- Added PHP 8.6 to the test matrix of the package stubs. A new package now tests its PHP floor and the newest PHP.
- Added `8.6` to the accepted `--php=` versions.

### Changed

- Raised the PHP floors by one minor, because PHP 8.6 is stable. `laravel-project` is now `^8.6` and every package and plugin category is `^8.5`. The audit flags an existing `^8.4` package. Keep `^8.4` where consumers still need it. See [UPGRADING.md](https://github.com/SanderMuller/repo-init/blob/main/UPGRADING.md#129x--1300-php-86).
- Raised the PHP version in the PHPStan, Pint and Rector workflow stubs to 8.5. A `laravel-project` uses 8.6.

### Removed

- Removed `8.4` from the accepted `--php=` versions.

### Fixed

- Fixed `references/phpstan-config.md` saying that PHPStan cannot analyse for PHP 8.6. PHPStan 2.4 can.

**Full changelog:** <https://github.com/SanderMuller/repo-init/compare/1.29.0...1.30.0>

## [1.29.0](https://github.com/sandermuller/repo-init/compare/1.28.2...1.29.0) - 2026-12-16

### Added

- Added an audit finding and an upgrade step for GitHub Actions that are not pinned to a full commit SHA. They cover every workflow in a repo, not only the stubs.

### Changed

- Pinned every action in the workflow stubs to a full commit SHA. They now pass with the repository setting "Require actions to be pinned to a full-length commit SHA". See [UPGRADING.md](https://github.com/SanderMuller/repo-init/blob/main/UPGRADING.md#128x--1290-actions-pinned-to-a-commit-sha).
- Changed the `.github/zizmor.yml` stub to stop turning the `unpinned-uses` rule off. The zizmor job fails on a tag, so pin every workflow in the same change.

**Full changelog:** <https://github.com/SanderMuller/repo-init/compare/1.28.2...1.29.0>

## [1.28.2](https://github.com/sandermuller/repo-init/compare/1.28.1...1.28.2) - 2026-12-16

### Fixed

- Fixed `prepend-changelog.sh` copying hidden HTML comments from the release notes into `CHANGELOG.md`. Re-run `upgrade` in a repo to get the fixed script. See [UPGRADING.md](https://github.com/SanderMuller/repo-init/blob/main/UPGRADING.md#1281--1282-changelog-script).

**Full changelog:** <https://github.com/SanderMuller/repo-init/compare/1.28.1...1.28.2>

## [1.28.1](https://github.com/sandermuller/repo-init/compare/1.28.0...1.28.1) - 2026-12-16

### Changed

- Raised the `hihaho/rector-rules` floor for `laravel-project` to `^1.7.3`. See [UPGRADING.md](https://github.com/SanderMuller/repo-init/blob/main/UPGRADING.md#1280--1281-rector-rules-173).
- Changed the move to the bundled rector-laravel to raise `hihaho/rector-rules` in the same step.

### Removed

- Removed `webmozart/assert` from the `laravel-project` dev dependencies. `hihaho/rector-rules` 1.7.3 requires it.

**Full changelog:** <https://github.com/SanderMuller/repo-init/compare/1.28.0...1.28.1>

## [1.28.0](https://github.com/sandermuller/repo-init/compare/1.27.0...1.28.0) - 2026-12-16

### Added

- Added an upgrade step that moves a Laravel repo from the standalone `driftingly/rector-laravel` to the copy that Rector bundles. It asks first. See [UPGRADING.md](https://github.com/SanderMuller/repo-init/blob/main/UPGRADING.md#127x--1280-bundled-rector-laravel-as-the-default).
- Added `webmozart/assert` to the `laravel-project` dev dependencies. `hihaho/rector-rules` 1.7.2 and older need it.

### Changed

- Changed bootstrap and the Laravel stubs to use the bundled rector-laravel, with `rector/rector: ^2.9.6`. The audit now flags the standalone package.
- Raised the `sandermuller/rector-preset` floor to `^2.9.1` in every category.
- Raised the `rector/rector` floor for Laravel-aware Rector extensions to `^2.9.6`.

### Fixed

- Fixed the documented move to the bundled rector-laravel dropping every Laravel rule when an older PHPStan is locked.

**Full changelog:** <https://github.com/SanderMuller/repo-init/compare/1.27.0...1.28.0>

## [1.27.0](https://github.com/sandermuller/repo-init/compare/1.26.1...1.27.0) - 2026-12-16

### Added

- Added support for Rector 2.9.5 and later, which bundles `driftingly/rector-laravel` and conflicts with the standalone package. See [UPGRADING.md](https://github.com/SanderMuller/repo-init/blob/main/UPGRADING.md#126x--1270-fluent-validation-rule_set-rector-295-phpstan-laravel).
- Added support for `calebdw/phpstan-laravel` in place of `larastan/larastan`.
- Added an audit finding and an upgrade step for Laravel Rector sets that `sandermuller/rector-preset` 2.9.0 drops.

### Changed

- Added `FluentValidationSetList::RULE_SET` to the `laravel-project` `rector.php`. It rewrites inline `Validator::make()` calls to `RuleSet::from()`.
- Raised the floors of `sandermuller/laravel-fluent-validation` to `^1.48.3` and `sandermuller/laravel-fluent-validation-rector` to `^1.21.1`.
- Changed new Laravel-aware Rector extensions to require `rector/rector: ^2.9.5` instead of `driftingly/rector-laravel`.

### Fixed

- Fixed the verification checklists rejecting every Laravel repo because of its transitive `phpstan/phpstan`.
- Fixed `prepend-changelog.sh` inserting release sections at the same heading level as the versions.

**Full changelog:** <https://github.com/SanderMuller/repo-init/compare/1.26.1...1.27.0>

## [1.26.1](https://github.com/sandermuller/repo-init/compare/1.26.0...1.26.1) - 2026-12-11

### Fixed

- The local Sentry receiver stays off by default in a local checkout with a real DSN. With 1.26.0, such a checkout sent each event to sentry.io and to the receiver, with the checkout name as `server_name`. Audit flags a `config/sentry.php` default that ignores the DSN. See [UPGRADING.md](https://github.com/SanderMuller/repo-init/blob/main/UPGRADING.md#1260--1261-local-sentry-receiver-fixes).
- Upgrade sets `SENTRY_SPOTLIGHT=false` in `phpunit.xml`, so a `.env` value cannot turn the receiver on in the test suite, and lists the keys in `.env.example` commented out.

**Full changelog:** <https://github.com/SanderMuller/repo-init/compare/1.26.0...1.26.1>

## [1.26.0](https://github.com/sandermuller/repo-init/compare/1.25.0...1.26.0) - 2026-12-11

### Added

- `laravel-project` apps that require `sentry/sentry-laravel` can send their Sentry events to a local receiver on `http://localhost:8979` in local development, instead of to sentry.io. repo-init does not add the package, bootstrap skips this, and sentry-php 5 is not covered. Audit and upgrade cover the `config/sentry.php` and `config/logging.php` edits, a `LocalSentryServiceProvider` that tags each event with the checkout and the agent, the `tools/verify/sentry-events.mjs` reader, and a `composer sentry` script that starts the receiver or shows its events. See [`references/laravel-local-sentry.md`](https://github.com/SanderMuller/repo-init/blob/main/references/laravel-local-sentry.md) and [UPGRADING.md](https://github.com/SanderMuller/repo-init/blob/main/UPGRADING.md#125x--1260-local-sentry-receiver).
- Upgrade adds the `sentry-local` tag to the boost config, which syncs the `local-sentry-events` skill from `sandermuller/boost-skills` 2.71.0 or later.
- Audit flags a `sentry` log channel that sends `debug` or `info` records to the local receiver, and an app that can report one exception twice.

**Full changelog:** <https://github.com/SanderMuller/repo-init/compare/1.25.0...1.26.0>

## [1.25.0](https://github.com/sandermuller/repo-init/compare/1.24.0...1.25.0) - 2026-12-06

### Changed

- Every stub and reference requires `sandermuller/rector-preset: ^2.9` instead of `~2.8.0`. Each preset release caps `rector/rector` at its own minor, so `composer update` moves the preset and Rector to a new minor together. See [UPGRADING.md](https://github.com/SanderMuller/repo-init/blob/main/UPGRADING.md#124x--1250-rector-preset-caret-constraint).
- Audit flags a `~X.Y.Z` constraint on `sandermuller/rector-preset`, or a caret below `^2.9`, as NON-CANONICAL. Upgrade asks, then changes it to `^X.Y` at the installed minor or `^2.9`, whichever is higher.

**Full changelog:** <https://github.com/SanderMuller/repo-init/compare/1.24.0...1.25.0>

## [1.24.0](https://github.com/sandermuller/repo-init/compare/1.23.2...1.24.0) - 2026-11-23

### Added

- `laravel-project` requires `sandermuller/laravel-fluent-validation: ^1.47`, and `sandermuller/laravel-fluent-validation-phpstan: ^0.5.1` and `sandermuller/laravel-fluent-validation-rector: ^1.16` in `require-dev`.
- The `laravel-project` stub `phpstan.neon.dist` sets the `hihaho/phpstan-rules` parameters and includes `named-argument-manifest.neon`, which writes `.config/named-arguments-manifest.json`.
- The `laravel-project` stub `rector.php` configures six `hihaho/rector-rules` rules, among them `NamedArgumentFromManifestRector`, and adds `FluentValidationSetList::SCHEMA` and `VALIDATED_INPUT`.
- Audit flags missing hihaho rule parameters, an unwired manifest, unconfigured hihaho Rector rules, the missing fluent-validation sets, and a `rector.php` that still binds `ManifestCacheMetaExtension`. Upgrade wires each one after it asks.

### Changed

- `hihaho/phpstan-rules: ^4.0.1` and `hihaho/rector-rules: ^1.7` are mandatory for `laravel-project`. The `with-hihaho-rules` opt-in is gone. See [UPGRADING.md](https://github.com/SanderMuller/repo-init/blob/main/UPGRADING.md#123x--1240-laravel-project-rule-packs).
- `rector-check.yml` keys its cache on `.config/named-arguments-manifest.json` and `routes/**/*.php`, and no longer restores a cache built from other inputs.

### Fixed

- The `laravel-project` stub `phpstan.neon.dist` ignores `method.alreadyNarrowedType` in `tests/`, so the Laravel 13 example test passes PHPStan.

**Full changelog:** [https://github.com/SanderMuller/repo-init/compare/1.23.2...1.24.0](https://github.com/SanderMuller/repo-init/compare/1.23.2...1.24.0)

## [1.23.2](https://github.com/sandermuller/repo-init/compare/1.23.1...1.23.2) - 2026-11-18

### Fixed

- Fixed the post-bootstrap checklist and Pest reference quoting an outdated Tia error for a repo with no commit.

**Full changelog:** [https://github.com/SanderMuller/repo-init/compare/1.23.1...1.23.2](https://github.com/SanderMuller/repo-init/compare/1.23.1...1.23.2)

## [1.23.1](https://github.com/sandermuller/repo-init/compare/1.23.0...1.23.1) - 2026-11-17

### Changed

- Audit flags an explicit `hihaho/phpstan-rules` include in `laravel-project`; upgrade offers to delete it.

### Fixed

- Fixed `composer-plugin` PHP stubs writing a namespace that does not parse.
- Fixed `composer-plugin` scaffolds shipping without `phpstan.neon.dist`.
- Fixed PHPStan not starting on `laravel-project` with `hihaho/phpstan-rules`: the stub no longer suggests a duplicate include.
- Fixed a fresh `laravel-project` failing the canonical PHPStan config: bootstrap now fixes five skeleton lines, then runs Rector and Pint.

**Full changelog:** [https://github.com/SanderMuller/repo-init/compare/1.23.0...1.23.1](https://github.com/SanderMuller/repo-init/compare/1.23.0...1.23.1)

## [1.23.0](https://github.com/sandermuller/repo-init/compare/1.22.0...1.23.0) - 2026-11-16

### Changed

- The `php-package`, `composer-plugin` and `skill-bundle` stubs now use `stolt/php-lean` instead of the abandoned `stolt/lean-package-validator`.
- Audit now flags `stolt/lean-package-validator` (MEDIUM); upgrade migrates it to `stolt/php-lean`. See [UPGRADING.md](https://github.com/SanderMuller/repo-init/blob/main/UPGRADING.md#122x--1230-php-lean).

### Fixed

- Fixed `validate-gitattributes` failing on a lean archive: stub `.lpv` lines no longer end in `/`.
- Fixed `.lpv` shipping in the archive of a scaffolded package.

**Full changelog:** [https://github.com/SanderMuller/repo-init/compare/1.22.0...1.23.0](https://github.com/SanderMuller/repo-init/compare/1.22.0...1.23.0)

## [1.22.0](https://github.com/sandermuller/repo-init/compare/1.21.0...1.22.0) - 2026-11-16

### Added

- Every stub `rector.php` now calls `sandermuller/rector-preset`: `Preset::package()`, or `Preset::app()` for `laravel-project`.
- Added `sandermuller/rector-preset: ~2.8.0` as a shared dev dependency. It requires PHP `^8.4`.
- Audit now flags a `rector.php` without the preset (MEDIUM); upgrade offers the migration. See [UPGRADING.md](https://github.com/SanderMuller/repo-init/blob/main/UPGRADING.md#121x--1220-shared-rector-preset).

### Changed

- New `laravel-project` scaffolds no longer scan `database/migrations` with Rector.
- `rector-check.yml` now fails when Rector prints a `[WARNING]`.
- Raised `sandermuller/boost-core` to `^1.14`.

**Full changelog:** [https://github.com/SanderMuller/repo-init/compare/1.21.0...1.22.0](https://github.com/SanderMuller/repo-init/compare/1.21.0...1.22.0)

## [1.21.0](https://github.com/sandermuller/repo-init/compare/1.20.0...1.21.0) - 2026-10-28

### Added

- New shared workflow `cache-prune.yml`. It runs each night and keeps the newest 3 PHPStan, Pint and Rector cache entries on `main`.
- Every stub `phpstan.neon.dist` turns on `checkTooWideReturnTypesInProtectedAndPublicMethods`, `checkTooWideParameterOutInProtectedAndPublicMethods`, `checkTooWideThrowTypesInProtectedAndPublicMethods`, `reportAlwaysTrueInLastCondition` and `reportAnyTypeWideningInVarTag`.
- `laravel-project` sets larastan's `checkConfigTypes: true`, so `config()` reads return the type in `config/*.php` instead of `mixed`.
- Audit flags a `rector.php` that lacks the `ExplicitNullableObjectInstanceRector` skip (HIGH) or the `TernaryToNullsafeCoalesceRector` skip (MEDIUM), skips a rule no Rector 2.8 set runs (LOW), or still uses `.cache/rectorContainer` (LOW).

### Changed

- The `symplify/phpstan-rules` floor is `^14.19`, and every stub turns off the `modern` and `collections` sets. 14.19 turns both on by default, so a repo on `^14.17` runs `ForbiddenTraitRule`, which fails every trait. See [UPGRADING.md](https://github.com/SanderMuller/repo-init/blob/main/UPGRADING.md#120x--1210-symplify-1419-stricter-phpstan-defaults-rector-28).
- The `rector/rector` floor is `^2.8`, and `driftingly/rector-laravel` is `^2.7.3` in the Laravel stubs.
- Every stub `rector.php` skips `ExplicitNullableObjectInstanceRector`, which together with the `deadCode` set removed reachable code on a nullable enum, and `TernaryToNullsafeCoalesceRector`, whose output fails PHPStan with `nullsafe.neverNull`.
- Rector's `containerCacheDirectory` is `./.cache/phpstan`, shared with PHPStan, instead of `./.cache/rectorContainer`.
- The stub skip lists drop `EncapsedStringsToSprintfRector`, `ExplicitBoolCompareRector` and `NullToStrictStringFuncCallArgRector`, which no Rector 2.8 set runs.
- `type_coverage.declare` is gone from every stub. type-coverage deprecates it, and Pint already enforces `declare(strict_types=1)`.

### Fixed

- The `phpstan.yml`, `pint-check.yml` and `rector-check.yml` caches no longer freeze at their first save. Each save uses a per-commit key, and only a push to `main` saves. The PHPStan and Rector caches leave out the compiled DI containers, which never match in CI.

**Full Changelog**: [https://github.com/SanderMuller/repo-init/compare/1.20.0...1.21.0](https://github.com/SanderMuller/repo-init/compare/1.20.0...1.21.0)

## [1.20.0](https://github.com/sandermuller/repo-init/compare/1.19.1...1.20.0) - 2026-10-23

### Added

- Every scaffolded repo declares Cloudflare's [`security-audit`](https://github.com/cloudflare/security-audit-skill) skill in `withRemoteSkills()`, pinned to a commit SHA. Audit flags a missing entry (MEDIUM) and upgrade adds it. Opt out with `withExcludedSkills()`. See `references/remote-skills.md`.
- `laravel-project` takes `sandermuller/project-boost-laravel` next to `laravel/boost`, with its own `.config/boost.php` stub. Upgrade asks before it adds the wrapper, runs `project-boost:reconcile` first, and keeps the existing agents, tags, and vendor skills. See [UPGRADING.md](https://github.com/SanderMuller/repo-init/blob/main/UPGRADING.md#119x--1200-canonical-remote-skills-project-boost-laravel).
- `laravel-project` takes `sandermuller/boost-skills` and the always-on `voice` tag. The skill-tag picker now applies to it.

### Fixed

- `stubs/laravel-project/boost.json` uses the current `laravel/boost` agent names (`copilot`, `codex`).

**Full Changelog**: [https://github.com/SanderMuller/repo-init/compare/1.19.1...1.20.0](https://github.com/SanderMuller/repo-init/compare/1.19.1...1.20.0)

## [1.19.1](https://github.com/sandermuller/repo-init/compare/1.19.0...1.19.1) - 2026-09-28

### Fixed

- The user-scope docs describe the boost-core 1.13 layout: skills land in `~/.{agent}/skills/repo-init-user/`, the next user-scope sync removes the copy of a removed package, and a sync overwrites an edited copy.
- The uninstall steps in the README and `checklists/self-removal.md` list the agent folders boost-core actually writes, and warn to check a pre-0.4 `repo-init/` folder before deleting it.

**Full Changelog**: [https://github.com/SanderMuller/repo-init/compare/1.19.0...1.19.1](https://github.com/SanderMuller/repo-init/compare/1.19.0...1.19.1)

## [1.19.0](https://github.com/sandermuller/repo-init/compare/1.18.0...1.19.0) - 2026-09-28

### Changed

- `laravel-project` is proprietary by default. Bootstrap sets `composer.json` `"license": "proprietary"` and no longer copies the MIT `LICENSE` stub. Package categories keep MIT. See [UPGRADING.md](https://github.com/SanderMuller/repo-init/blob/main/UPGRADING.md#118x--1190-proprietary-licence-for-applications).

### Added

- A `laravel-project` audit finding (MEDIUM) for a licence other than `proprietary`, or an open-source `LICENSE` file. The upgrade phase prompts to fix each one, and to update README text that calls the project open source.

**Full Changelog**: [https://github.com/SanderMuller/repo-init/compare/1.18.0...1.19.0](https://github.com/SanderMuller/repo-init/compare/1.18.0...1.19.0)

## [1.18.0](https://github.com/sandermuller/repo-init/compare/1.17.0...1.18.0) - 2026-09-27

### Added

- The skill uses the [`repo new`](https://github.com/SanderMuller/repo-new) CLI for a bootstrap when repo-new 1.2.0 or later is installed, the user gave a `name`, and the category is one the CLI supports (`filament-plugin` and `nova-tool` are not). It passes the collected knobs as flags, then runs the phase file as a verification pass. Without the CLI, or on an older version, the bootstrap stays manual.
- The README points to `repo new`.

### Fixed

- A `laravel-package` no longer tests Laravel majors it cannot install. With a `^13.0` range or with Pest 5, bootstrap removes the Laravel 12 / testbench 10 cells from `run-tests.yml`. Audit flags existing repos that still have them, and upgrade removes them.
- The skill's `test-framework` knob says `laravel-project` defaults to `phpunit`, matching its phase file.

**Full Changelog**: [https://github.com/SanderMuller/repo-init/compare/1.17.0...1.18.0](https://github.com/SanderMuller/repo-init/compare/1.17.0...1.18.0)

## [1.17.0](https://github.com/sandermuller/repo-init/compare/1.16.0...1.17.0) - 2026-09-27

### Changed

- The `symplify/phpstan-rules` floor is `^14.17`. From 14.17.0 the package turns on all its rule sets by default. Every stub `phpstan.neon.dist` now switches the eight sets off with `parameters.symplify`, so only the hand-picked rules run. Audit flags a config without the block, and upgrade adds it when it raises the floor. See [UPGRADING.md](https://github.com/SanderMuller/repo-init/blob/main/UPGRADING.md#116x--1170-symplify-1417-scaffold-fixes).
- On a `^8.5` floor, every `8.4` in `.github/workflows/` becomes `8.5`: the `run-tests.yml` cells and the `php-version` of `phpstan.yml`, `pint-check.yml` and `rector-check.yml`. `laravel-project` always takes `8.5`. Audit and upgrade accept these values.
- `.mcp.json` is in `shared-stub-skip` for `laravel-project`, `php-package`, `phpstan-extension`, `rector-extension` and `composer-plugin`, so a CLI scaffolder that reads `per-category-deps.yml` skips it too.
- The skill looks for its user-scope copy in `~/.{agent}/skills/repo-init-user/` (boost-core 1.13+) and still accepts `sandermuller__repo-init/`. The README, removal steps and checklists use the new path.
- The skill's `php` knob matches the floors: packages `8.4` (default) or `8.5`, `laravel-project` `8.5` only.

### Fixed

- `testbench.yaml` stubs no longer list `SanderMuller\PackageBoost\PackageBoostServiceProvider`, a class `sandermuller/package-boost-laravel` does not have. `vendor/bin/testbench` and Larastan failed to boot.
- Stub `rector.php` files create `.cache/rectorContainer/` before `RectorConfig::configure()`. Rector failed locally on a fresh clone.
- The `rector-extension` stub CI runs `vendor/bin/phpunit`, matching its PHPUnit-only stub. The Pest swap changes it to `vendor/bin/pest --ci`.

**Full Changelog**: [https://github.com/SanderMuller/repo-init/compare/1.16.0...1.17.0](https://github.com/SanderMuller/repo-init/compare/1.16.0...1.17.0)

## [1.16.0](https://github.com/sandermuller/repo-init/compare/1.15.0...1.16.0) - 2026-09-22

### Added

- `laravel-project` bans the inline `@php(...)` Blade directive. Blade PHP is a multi-line `@php ... @endphp` block. Pint does not format Blade, so a unit test enforces the rule.
- Two new `laravel-project` stubs: `.ai/rules/views.md`, a `laravel/boost` path-scoped rule for `resources/views/**/*.blade.php`, and `tests/Unit/Blade/InlinePhpDirectiveTest.php`, which fails on any `@php(` or `@php (` and lists each hit as `file:line`. Bootstrap adds the rule's row to `.ai/rules/index.md`.
- A new audit finding: an existing inline directive in `resources/views` is NON-CANONICAL (LOW). The upgrade phase rewrites each hit as a block, and prompts to update a `laravel/boost` below 2.5, which does not load `.ai/rules`.

**Full Changelog**: [https://github.com/SanderMuller/repo-init/compare/1.15.0...1.16.0](https://github.com/SanderMuller/repo-init/compare/1.15.0...1.16.0)

## [1.15.0](https://github.com/sandermuller/repo-init/compare/1.14.0...1.15.0) - 2026-09-21

Three canon changes: Rector brought up to Rector 2.6, a stricter PHPStan baseline, and a PHP floor per repo kind.

### Breaking

- PHP 8.3 is no longer supported. `laravel-project` floors at `^8.5`, every package and plugin category at `^8.4`. `--php=` accepts `8.5` for an application and `8.4` (optionally `8.5`) for a package.
- The floor is what removes the last two abandoned packages from the canon. `symplify/phpstan-extensions` and `rector/type-perfect` were carried only to serve `^8.3`; their successors, `symplify/phpstan-rules ^14.12` and `tomasvotruba/type-coverage ^2.3`, each require PHP `^8.4`. The PHP-floor conditional, the mandatory `tomasvotruba/type-coverage: >=2.2.0 <2.2.2` cap and every 8.3 CI cell are gone with it.

Raise the floor and drop both packages in one pass:

```bash
composer remove --dev rector/type-perfect symplify/phpstan-extensions --no-update
composer require --dev tomasvotruba/type-coverage:^2.3 symplify/phpstan-rules:^14.12
```

`UPGRADING.md` carries the full migration.

### Added

- The canonical `phpstan.neon.dist` registers `symplify/phpstan-rules`' opt-in rules. The package auto-loads only its services, ctor, mock and error-formatter configs, so `phpstan/extension-installer` reached none of its rules and every repo scaffolded so far ran zero of them.
- `rector.php` gains `withComposerBased()`, the only builder path that registers the composer-based sets. `phpunit: true` on a PHPUnit repo, `laravel: true` on `laravel-project`. A Pest package earns neither and gets no call.
- `LaravelSetList::LARAVEL_COLLECTION` — the canonical Laravel set list is five entries.
- Six new audit findings: a legacy closure-style `rector.php`, a `withPhp5xSets()` call (which silently applies no PHP set), the deprecated prepared-set flags, a missing `withComposerBased()` flag, an unregistered Symplify rule list and a declared `phpVersion:`.

### Changed

- `withPreparedSets()` no longer passes `instanceOf` or `earlyReturn`. Rector 2.6 deprecates both; `codeQuality` covers their rules.
- `type_coverage.constant` moves from `0` to `100`, and `type_perfect` gains `narrow_param`. `no_mixed` stays off: it rejects `mixed` that a framework or PSR interface forces on an implementer.
- `laravel-project` gains `noEnvCallsOutsideOfConfig`, `checkModelProperties`, `checkModelAppends`, `checkOctaneCompatibility: false` and `excludePaths`.
- No stub declares `phpVersion:`. PHPStan derives the analysed version range from `composer.json` `require.php`, so declaring it only adds a second source that can drift.

### Fixed

- `bootstrap-laravel-project` never raised `require.php`. `laravel new` writes `^8.3`, so the floor was prose only and every scaffolded application shipped below it. Raising the floor is now the first step, before any Composer command.
- The `check-rector-sync` CI gate encoded the deprecated prepared-set flags as required, and classified only two of the four PHPUnit-flavoured stubs correctly.

### Internal

- Measured against a live Laravel application: the new PHPStan config boots, the registered Symplify rules report no findings, and `narrow_param` accounts for five.

**Full Changelog**: [https://github.com/SanderMuller/repo-init/compare/1.14.0...1.15.0](https://github.com/SanderMuller/repo-init/compare/1.14.0...1.15.0)

## [1.14.0](https://github.com/sandermuller/repo-init/compare/1.13.0...1.14.0) - 2026-09-15

Two corrections to the `laravel-project` canon that 1.13.0 shipped.

## Fixed

### `roave/security-advisories` is dropped

The `--with-security-advisories` opt-in is gone from every prompt, phase, reference and CI gate. Composer ships the audit itself: `composer update` runs it by default (`--no-audit` skips it) and `composer install` runs it with `--audit`.

An existing app can keep the package or run `composer remove --dev roave/security-advisories`. The audit phase no longer asks for the opt-in and no longer flags the package as missing.

### The `laravel-project` auto-sync hook pointed at the wrong callback

1.13.0 gated `post-install-cmd` / `post-update-cmd` on `sandermuller/boost-core` and set them to `SanderMuller\BoostCore\Scripts\BoostAutoSync::run`. Both halves were wrong.

`sandermuller/project-boost-laravel` pulls boost-core transitively, so the detection fired on a wrapper scaffold. And the callback it named runs the bare `vendor/bin/boost sync`, which bypasses the wrapper's injection pipeline: the `laravel/boost` bundled skill set never reaches the agent directories, and the sync reports success against the smaller set.

Detection is now `sandermuller/project-boost-laravel` in `require-dev`, nothing else. The value is a dev-mode-guarded `@php -r` one-liner: it returns early when `COMPOSER_DEV_MODE` is `0`, and otherwise calls `passthru()` on `escapeshellarg(PHP_BINARY)` plus `artisan project-boost:sync`. Copy it verbatim from the `laravel-project` section of `references/composer-scripts.md` — the escaping is exact.

The guard is not optional. The wrapper is a dev dependency, so a bare `@php artisan project-boost:sync` aborts every `composer install --no-dev`: the hook fires, the command does not exist, and Composer fails the install. Verified against Composer 2.10.2.

The rule applies to the boost entry in each array, never the whole key. The Laravel skeleton ships its own `post-update-cmd` (`vendor:publish --tag=laravel-assets`), and writing the key wholesale drops it.

A vanilla `laravel/boost`-only app gets no boost entry in either array.

## Added

The audit gains two HIGH-severity `laravel-project` findings: the unguarded artisan shape, and `BoostAutoSync::run` as the auto-sync hook. Both fork on wrapper presence — replace with the guarded one-liner when the wrapper is present, remove the entry when it is not.

## Known limitation

Windows quoting for the one-liner is marked NEEDS-CONFIRMATION in the canon; it is verified on macOS only. `cmd.exe` nests quotes differently and `escapeshellarg()` emits double quotes there. A `Scripts\AutoSync::run` class callback in `sandermuller/project-boost-laravel`, the shape its three sibling wrappers already ship, would remove the workaround.

**Full Changelog**: [https://github.com/SanderMuller/repo-init/compare/1.13.0...1.14.0](https://github.com/SanderMuller/repo-init/compare/1.13.0...1.14.0)

## [1.13.0](https://github.com/sandermuller/repo-init/compare/1.12.0...1.13.0) - 2026-09-07

A `laravel-project` scaffolded by repo-init had no opinion about security configuration, so every bootstrapped app inherited the framework defaults. On Laravel 13 those are `encrypt` off, `partitioned` off, and `secure` with no default at all — an app that never sets `SESSION_SECURE_COOKIE` sends its session cookie over plain HTTP. This release makes the security configuration canon, drawn from the three production Laravel apps this playbook is derived from.

### Added

- **`references/laravel-security-canon.md`.** The canon: session-cookie flags, `same_site`, the cookie name, HSTS, the security-header set, `ApplicationIntegrityTest`, and the supporting `app` / `hashing` / `auth` / `cors` values. Where the three reference apps disagree, the doc records the disagreement and says which side is canon — it does not present them as unanimous.
- **Three `laravel-project` stubs**: `config/hsts.php`, `app/Http/Middleware/SecurityHeaders.php`, and `tests/Feature/ApplicationIntegrityTest.php`. The middleware sends `X-Frame-Options`, `X-XSS-Protection`, `Referrer-Policy` and `X-Content-Type-Options`; the test asserts that contract — and the CORS headers that must be **absent** — on a real request, so a reordered middleware stack or a package that strips a header fails the suite.
- **Eleven new audit findings** for `laravel-project`, each with a severity and a fix: an `env()`-driven session flag, `same_site => 'strict'`, a cookie name without an environment suffix, a dead `SESSION_ENCRYPT` key, HSTS drift, security middleware registered on the `web` group only, `mazedlx/feature-policy`, a CORS wildcard combined with credentials, an integrity test that asserts no absent header, an uncast `app.debug`, and a published `config/hashing.php` that lowers the bcrypt rounds.

### Changed

- **The session-cookie flags are literals, never `env()` calls.** `encrypt`, `secure`, `http_only` and `partitioned` are each the literal `true`. An `env()`-driven security flag fails open: a missing key or an un-updated `.env` downgrades the app with nothing to see. The cost is that `secure => true` drops the session cookie on plain `http://`, which makes local HTTPS a requirement rather than a bug to work around with a knob — the doc says so plainly instead of leaving it to be discovered during a broken local login.
- **`same_site` is `'lax'` by default.** `'none'` is the embedded case — an app framed on a third-party origin — and works only together with `secure => true`. Never `'strict'`, which breaks return-from-redirect login flows such as OAuth, SAML and payment providers.
- **The session cookie is named `session_<slug>_partitioned` with a non-production environment suffix.** The `_partitioned` marker retires the old un-partitioned cookie, since a browser keys a cookie by name and changing the flags on an existing name leaves the old one in place. The environment suffix stops environments on a shared parent domain overwriting each other's session cookie.
- **`zae/strict-transport-security` is a mandatory `require` dep** for `laravel-project` — the first runtime dependency repo-init mandates for the category. The package registers no service provider and publishes no config, so `config/hsts.php` is hand-written and nothing goes in `bootstrap/providers.php`. `spatie/security-advisories-health-check` follows conditionally, when the app carries `spatie/laravel-health`.
- **The security middleware registers with `$middleware->append([...])`, not `->web()`**, so API and webhook responses carry the headers too.

### Not in the canon, on purpose

- **`mazedlx/feature-policy`.** `Feature-Policy` is the deprecated predecessor of `Permissions-Policy` and no current browser reads it. New projects set `Permissions-Policy` as a header string instead.
- **A Content-Security-Policy, and no-cache on authenticated responses.** Both need a per-app source list or route carve-out, so they are documented as an optional tier rather than shipped in the floor.
- **Relaxing `X-Frame-Options` per allowed origin.** The stub sends `SAMEORIGIN` unconditionally. An app framed on purpose needs its own origin list, and the naive check — a bare suffix comparison — also matches a look-alike domain, so the canon documents the trap rather than shipping a stub that falls into it.

### Upgrading

Additive. Re-running `audit` on an already-scaffolded `laravel-project` surfaces the new findings; the upgrade phase prompts on each. Two of those prompts carry a warning the agent passes on before acting: renaming a session cookie logs every session out, and `preload => true` on the HSTS header is a commitment that takes months to undo. See [UPGRADING.md](https://github.com/SanderMuller/repo-init/blob/main/UPGRADING.md#112x--1130-laravel-security-canon).

```bash
composer global update sandermuller/repo-init
composer global exec -- boost sync --scope=user --all
```

**Full Changelog**: [https://github.com/SanderMuller/repo-init/compare/1.12.0...1.13.0](https://github.com/SanderMuller/repo-init/compare/1.12.0...1.13.0)

## [1.12.0](https://github.com/sandermuller/repo-init/compare/1.11.0...1.12.0) - 2026-09-07

`references/rector-config.md` described a Rector setup that did not match the stubs, and in three places described one that did not exist. An audit against the two production Laravel apps this playbook is drawn from found the documented `withSkip` list attributed to those apps contains no rule either of them skips, a `--with-hihaho-rules` class path that resolves to nothing, and a self-registration claim for `hihaho/rector-rules` that is not how the package works. Correcting the doc surfaced two gaps in the stubs behind it.

### Fixed

- **`containerCacheDirectory` on every `rector.php` stub.** Rector's default writes the container cache to the system temp directory, while the shipped `rector-check.yml` caches `.cache/rectorContainer/` — the workflow's cache step could never hit. Every stub now sets `containerCacheDirectory: './.cache/rectorContainer'`.
- **The `laravel-project` stub registers the Pest set.** Its bootstrap, audit and upgrade phases all required `pestphp/pest-plugin-rector`, but the stub used no Pest set — a Pest laravel-project installed the plugin and never ran it.
- **`stubs/composer-plugin/rector.php` now exists.** The composer-plugin audit and upgrade phases listed `rector.php` as an expected file and no stub tree shipped one, so a bootstrapped composer plugin was audited for a file it could not have had. The stub takes the framework-agnostic shape: `withPaths([src, tests])`, the Pest set, no Laravel sets.
- **The `--with-hihaho-rules` class path.** The documented `Hihaho\RectorRules\Sets` does not exist; the set list is `Hihaho\RectorRules\Set\HihahoSetList`. `references/composer-scripts.md` also claimed the rule pack auto-registers — Rector has no set discovery, the package's `extra.rector.includes` target is an empty closure, and the consuming `rector.php` has to wire the sets itself.
- **The documented `withSkip` list.** The former "Common `withSkip` defaults" section presented nine rules as what the reference apps skip by default. None of the nine appears in either app.

### Changed

- `references/rector-config.md` now separates repo-init's own stub defaults from a verified list of the 30 blanket skips both reference apps share, offered to a `laravel-project` target rather than shipped in every stub.
- The per-category table covers all nine categories that ship a `rector.php` (it listed five) and the four Laravel sets the stubs actually use (it named a version-pinned set no stub ships).
- The "Always" block matches the stubs again: `carbon`, `rectorPreset`, `phpunitCodeQuality`, and `withAttributesSets()`.
- `HihahoSetList::ALL` is documented as incomplete: `MiddlewareStringToClassRector`, `NamedArgumentFromManifestRector` and `TestFieldStringToConstantRector` belong to no set and need `withConfiguredRule()`.

### Added

- **`check-rector-sync` CI check.** A new job in `integrity.yml` asserts that `stubs/*/rector.php`, `references/rector-config.md` and the `phases/*-<category>.md` files agree — required builder calls and prepared-set flags, `withPaths` against the doc table, the stub skip list against the doc, every skipped class imported, Laravel sets only in Laravel categories, no superseded `mrpunyapal/rector-pest` set names, the Pest set wherever the phases require the plugin, and a `rector.php` for every category the model expects. Both defects fixed in this release fail it.

### Upgrading

Additive for repo-init itself. Re-running `audit` on an already-scaffolded repo surfaces the missing `containerCacheDirectory`, and — for a Pest laravel-project or a composer plugin — the missing Rector wiring. See [UPGRADING.md](https://github.com/SanderMuller/repo-init/blob/main/UPGRADING.md#111x--1120-rector-canon-corrected).

```bash
composer global update sandermuller/repo-init
composer global exec -- boost sync --scope=user --all
```

**Full Changelog**: [https://github.com/SanderMuller/repo-init/compare/1.11.0...1.12.0](https://github.com/SanderMuller/repo-init/compare/1.11.0...1.12.0)

## [1.11.0](https://github.com/sandermuller/repo-init/compare/1.10.0...1.11.0) - 2026-08-19

Pest 5 is the canonical test runner for scaffolded repos. It requires PHP `^8.4` and PHPUnit 13, so a Pest repo now has an `^8.4` floor — which also drops the two abandoned packages an `^8.3` floor carries. PHPUnit categories keep the `^8.3` floor unchanged. `stolt/lean-package-validator` 6.0.1 widened `sebastian/diff` to `^8||^9`, which is what allows PHPUnit 13 in the categories that carry the validator.

### Changed

- Pest floor raised to `^5.0`, with `pest-plugin-arch`, `pest-plugin-laravel`, `pest-plugin-rector`, `pest-plugin-phpstan`, and `pest-plugin-agent` all on `^5.0`.
- `pestphp/pest-plugin-rector` replaces `mrpunyapal/rector-pest`. `rector.php` now imports `Pest\Rector\Set\PestSetList` and uses the single set `PestSetList::CODING_STYLE`, which carries what `PEST_CODE_QUALITY`, `PEST_CHAIN`, and `PEST_LARAVEL` used to split.
- Pest scaffolds take a PHP `^8.4` floor and the PHP >= 8.4 dep set: `symplify/phpstan-rules: ^14.12`, `tomasvotruba/type-coverage: ^2.3`, and no `rector/type-perfect`. `--test-framework=pest` with `--php=8.3` is now rejected.
- `orchestra/testbench: ^11.0` for every Pest repo. Pest 5 needs `symfony/process: ^8.1` and testbench 10 pins `^7.2`, so the two cannot install together. Laravel packages keep `illuminate/*: ^12.0||^13.0` in `require` for consumers, but their suite and CI matrix run Laravel 13 only.
- `php-package` and `composer-plugin` stubs pin `stolt/lean-package-validator: ^6.0.1` — the first version that installs next to PHPUnit 13.
- Pest CI matrices moved to PHP 8.4 cells.

### Added

- The Tia engine (test impact analysis) in the shipped `tests/Pest.php`, through `pest()->tia()->locally()`. It re-runs only the tests a change touched, on developer machines. `locally()` switches Tia off for any run carrying `--ci`, which is what the stub workflow passes, so CI keeps the full suite. Tia needs a coverage driver (PCOV or Xdebug) for its first recording run, and at least one commit in the repository — run `vendor/bin/pest --no-tia` before the initial commit.
- A "Migrate Pest 4 → 5 (ATOMIC)" step in every upgrade phase. It bumps the PHP floor, the plugins, and the PHP >= 8.4 dep set in one resolution, and routes a Pest 3 target through the 3 → 4 pass (`vendor/bin/pest --init`) first.
- Audit findings for Pest below `^5.0`, `mrpunyapal/rector-pest` in `require-dev`, a `tests/Pest.php` without the Tia call, `orchestra/testbench: ^10.0||^11.0` on a Pest repo, and a `stolt/lean-package-validator` constraint below 6.0.1.

### Upgrading

Run the `upgrade` phase for the repo's category — it carries the atomic Pest 4 → 5 step. Pest 5 builds on PHPUnit 13, so a suite that uses removed PHPUnit APIs needs a hand pass. Note that PHPUnit 13 requires PHP `>= 8.4.1`, while a `^8.4` constraint also accepts 8.4.0. A package that must test against Laravel 12 stays on Pest 4 as a deliberate exception. See [UPGRADING.md](https://github.com/SanderMuller/repo-init/blob/main/UPGRADING.md#110x--1110-pest-5--tia-canonical).

```bash
composer global update sandermuller/repo-init
composer global exec -- boost sync --scope=user --all
```

**Full Changelog**: [https://github.com/SanderMuller/repo-init/compare/1.10.0...1.11.0](https://github.com/SanderMuller/repo-init/compare/1.10.0...1.11.0)

## [1.10.0](https://github.com/sandermuller/repo-init/compare/1.9.0...1.10.0) - 2026-08-15

### Added

#### The `voice` skill tag is always on

Scaffolded repos now carry the `voice` tag in `.config/boost.php`, so `sandermuller/boost-skills` syncs its writing-voice guideline into `AGENTS.md` / `CLAUDE.md`. The guideline decides which voice rule applies to which surface — chat replies, PR text, issues, commit messages, and end-user copy — and it applies to every repo in this setup, so it is structural rather than a per-repo choice.

The tag left the interactive skill-tag picker. The stub hard-codes it:

```php
->withTags(['voice'__SKILL_TAGS__])
```

`__SKILL_TAGS__` now renders each picked tag with a **leading** comma (`, 'php', 'jira'`), so both cases substitute exactly, with no cleanup step:

| Picked tags | Result |
|---|---|
| `php`, `jira` | `->withTags(['voice', 'php', 'jira'])` |
| none | `->withTags(['voice'])` |

Audit phases gained a MEDIUM-severity finding for a missing `voice` tag. It also covers a config with **no** `withTags(...)` call at all: `vendor/bin/boost install` rewrites the whole tag list from its picker and removes the call when nothing is selected, so an absent call is drift, not an opt-out. The scaffolded config's own comment now warns about that rewrite. Upgrade phases gained a matching section that adds the tag and re-syncs.

#### `sandermuller/boost-skills` floor raised to `^2.27.0`

2.27.0 is the version that ships `resources/boost/guidelines/voice.md` and its `voice` mapping in `.boost-tags.yaml`. Below it the tag resolves to nothing, so the tag and the floor move together: audit flags a constraint that can resolve below 2.27.0 on its own, even when the tag is already present, and the upgrade step raises only a constraint that allows an older version — a constraint whose floor is already 2.27.0 or later is left alone rather than downgraded.

#### Canonical `sandermuller/boost-core` floor raised to `^1.6`

boost-core 1.6.0 is additive over 1.1 — no API or config change. It makes `boost sync` delete only the files boost owns (the ownership manifest that fixes `laravel/boost` coexistence), adds coexistence output to `boost doctor`, and bundles the `boost-command-surfaces` skill. `skill-bundle` is the category that requires boost-core directly; the other categories keep receiving it through their `package-boost-*` umbrella.

### Fixed

#### Boost-family routing is stated where the scaffold happens

Which boost package a category installs was documented in `references/`, but the bootstrap phases named it only for `composer-plugin` and `skill-bundle`. Each bootstrap phase now states its own family member and the swaps that are wrong, so a phase read on its own cannot drift from the reference table.

Four documentation faults are corrected:

- `bootstrap-skill-bundle` told the agent not to strip a `config.allow-plugins` entry for boost-core. The stub has no such entry, and boost-core has been `type: library` since 0.6.0 — adding one was the actual error.
- The Laravel row of the boost-family table omitted `laravel-package-spatie`.
- The `laravel-package` mandatory dep list omitted `laravel/boost`, which `testbench.yaml` needs to boot.
- The `skill-bundle` dep list omitted `sandermuller/boost-skills`.

### Internal

- `UPGRADING.md` now states up front that every constraint in it is historical, and points at `references/` and `stubs/` for the live floors.
- Repo dev deps: `laravel/pint` `^1.30`, `sandermuller/boost-skills` `^2.27.0`, `sandermuller/boost-core` `^1.6`.

**Full Changelog**: [https://github.com/SanderMuller/repo-init/compare/1.9.0...1.10.0](https://github.com/SanderMuller/repo-init/compare/1.9.0...1.10.0)

## [1.9.0](https://github.com/sandermuller/repo-init/compare/1.8.0...1.9.0) - 2026-08-11

### Fixed

#### Scaffolds no longer pair `rector/type-perfect` with `tomasvotruba/type-coverage` 2.3

`tomasvotruba/type-coverage` 2.3.0 absorbed the abandoned `rector/type-perfect`. It autoloads `Rector\TypePerfect\` from its own `packages/type-perfect/src` and lists that package's `extension.neon` in `extra.phpstan.includes`. With both packages installed, `phpstan/extension-installer` includes that config twice and PHPStan aborts at boot on a duplicate `Rector\TypePerfect\Reflection\MethodNodeAnalyser` service — the tool does not start at all. Neither package declares a Composer `conflict`, so nothing upstream stops the pair from installing.

The scaffolded constraint was `"tomasvotruba/type-coverage": "^2.2"`. Composer resolves against the **runtime** PHP, not `require.php`, so that constraint pulled 2.2.1 on the PHP 8.3 CI cell and 2.3.0 on the 8.4 cell — green on one leg, dead on the other. Every repo scaffolded before this release is in that state.

Both 2.2.2 and 2.3.0 require PHP `^8.4`, while repo-init's hard floor is `^8.3`, so the pair is now PHP-floor-conditional — the same shape as the symplify formatter dep introduced in 1.7.0:

| `require.php` floor | Canonical deps |
|---|---|
| `^8.4` / `^8.5` | `tomasvotruba/type-coverage: ^2.3`, no `rector/type-perfect` |
| `^8.3` | `tomasvotruba/type-coverage: ">=2.2.0 <2.2.2"` plus `rector/type-perfect: ^2.1` |

The 8.3-floor cap is `<2.2.2`, not `<2.3`: 2.2.2 is already PHP 8.4-only, so an uncapped-to-2.2.x constraint lets a developer on 8.4 lock a version the 8.3 CI cell then cannot install. Bumping a repo's PHP floor to `^8.4` now sheds two abandoned packages — `rector/type-perfect` and `symplify/phpstan-extensions` — and lifts the cap.

Normative table: `references/shared-dev-deps.md` → "Type-perfect dep", mirrored in `references/per-category-deps.yml` `php-floor-conditional` and `SPEC.md` §5.1. All eight stub `composer.json` files carry the capped constraint.

Audit phases gained a HIGH-severity rule for the duplicate registration. Upgrade phases gained a migration section that runs **before** the missing-dev-deps step — that step raises `type-coverage` to its canonical constraint, which on a PHP ≥ 8.4 floor would otherwise *create* the broken pair — and performs the swap in a single resolution:

```bash
composer remove --dev rector/type-perfect --no-update
composer require --dev tomasvotruba/type-coverage:^2.3
```

`--no-update` keeps the removal a pure `composer.json` edit, so `vendor/` never holds both packages. Running a plain `composer remove` first resolves immediately and leaves `parameters.type_perfect:` in `phpstan.neon.dist` unregistered while `type-coverage` is still below 2.3 — PHPStan then fails boot the other way.

#### `phpstan/extension-installer` is allow-listed before any Composer command runs

`laravel new` ships a `config.allow-plugins` block with exactly two entries: `pestphp/pest-plugin` and `php-http/discovery`. Because `laravel-project` is the one category with no stub `composer.json`, requiring `phpstan/extension-installer` into that file installed a Composer plugin that was never allow-listed — an interactive prompt locally, a hard `blocked-plugin` failure in CI or any non-interactive run.

Every upgrade phase now allow-lists its plugin dev deps in a dedicated section placed **before any Composer command** in the phase. Composer loads plugins at command startup, so a safeguard sitting after the runtime-dep or migration step is already too late. `bootstrap-laravel-project` does the same ahead of its batched `composer require --dev`.

Two details the phases now spell out:

- The command is `composer config --no-plugins allow-plugins.<pkg> true`. Without `--no-plugins`, the config write itself can be refused by the very plugin state it is fixing.
- An existing value of `false` is an **explicit denial**, not a satisfied entry. Composer keeps the plugin disabled and stops prompting, so the symptom silently changes from "blocked" to "PHPStan runs with none of its extensions registered". The phases surface it and ask rather than flipping it.

`references/composer-failure-modes.md` → "Allow-plugins prompt / blocked plugin" was rewritten around both faces of the failure (prompt when interactive, abort when not) and now names which categories are exposed.

### Internal

- `actions/checkout`, `actions/setup-node`, and `actions/setup-python` pinned to `v7` across this repo's workflows and the shipped stub workflows.
- Stub dev-dependency constraints refreshed: `rector/rector` `^2.5`, `spaze/phpstan-disallowed-calls` `^4.13`, `stolt/lean-package-validator` `^6.0`, `tomasvotruba/cognitive-complexity` `^1.2`.

**Full Changelog**: [https://github.com/SanderMuller/repo-init/compare/1.8.0...1.9.0](https://github.com/SanderMuller/repo-init/compare/1.8.0...1.9.0)

## [1.8.0](https://github.com/sandermuller/repo-init/compare/1.7.1...1.8.0) - 2026-07-24

### Added

- `zizmor` GitHub Actions security scanning, added as a shared workflow (`zizmor.yml`) alongside `phpstan.yml` / `pint-check.yml` / `rector-check.yml` / `update-changelog.yml`, ships to every scaffolded category including `skill-bundle`.
- `.github/zizmor.yml` rule config shipped alongside the workflow — disables the `unpinned-uses` rule (this project's convention is tag-pinned, not SHA-pinned, Actions) and ignores `artipacked` for `update-changelog.yml`, which needs its checkout's persisted credential to push the CHANGELOG commit.

### Fixed

- Every `actions/checkout` step across this repo's own workflows and the shipped stubs now sets `persist-credentials: false`, and both `dependabot.yml` files carry a `cooldown.default-days: 7` — real findings from the first live zizmor run.

**Full Changelog**: [https://github.com/SanderMuller/repo-init/compare/1.7.1...1.8.0](https://github.com/SanderMuller/repo-init/compare/1.7.1...1.8.0)

## [1.7.1](https://github.com/sandermuller/repo-init/compare/1.7.0...1.7.1) - 2026-06-13

### Fixed

- **skill-bundle scaffolds now pass `lean-package-validator` and ship a skill-bundle README.** The
  generic shared `_gitattributes` carried PHP-toolchain export-ignore lines (`phpstan.neon.dist`,
  `rector.php`, `tests/`, …) that `lean-package-validator` rejects for a skill-bundle, and the shared
  `README.md` carried a PHP usage / `composer test` section that doesn't apply to a pure-Markdown
  catalog. Added `stubs/skill-bundle/_gitattributes` (lean) and `stubs/skill-bundle/README.md` (badges
  - boost install/sync), and skip the shared versions for the category via `shared-stub-skip`. The
    `bootstrap-skill-bundle` phase prose is updated to match.
  
**Full Changelog**: [https://github.com/SanderMuller/repo-init/compare/1.7.0...1.7.1](https://github.com/SanderMuller/repo-init/compare/1.7.0...1.7.1)

## [1.7.0](https://github.com/sandermuller/repo-init/compare/1.6.0...1.7.0) - 2026-06-10

`symplify/phpstan-extensions` was abandoned upstream at 12.0.2; its `symplify` error formatter (used by the canonical `phpstan-simplified` script) and return-type extensions were merged into `symplify/phpstan-rules` 14.11.0. The successor requires PHP ^8.4 — above the canonical `^8.3` default floor — so the canonical dep is now conditional on the target's `require.php` floor instead of a flat swap.

### Added

- **`php-floor-conditional` key in `references/per-category-deps.yml`** (additive — existing consumers are unaffected): structured form of the symplify substitution, so CLI consumers can resolve it from data instead of prose. PHP ≥ 8.4 floor → `symplify/phpstan-rules: ^14.11`; PHP 8.3 floor → `symplify/phpstan-extensions: ^12.0`.
- **"Symplify formatter dep is PHP-floor-conditional" section in `references/shared-dev-deps.md`** — the normative table plus the derived bootstrap/audit/upgrade rules. `--error-format symplify` works unchanged on the successor; no extra rules are enabled by default.

### Changed

- **Bootstrap phases** (all package categories): stubs keep shipping `symplify/phpstan-extensions: ^12.0` (installable on every accepted floor, matching the default `php=8.3`); when `php=8.4`/`8.5` is picked, the phase swaps it for `symplify/phpstan-rules: ^14.11` and aligns the `run-tests.yml` matrix with the chosen floor (dropping cells below it, adding cells the stub matrix lacks — e.g. an `8.5` cell).
- **Audit phases**: the formatter checklist line is now floor-aware — `symplify/phpstan-rules: ^14.11` on a ≥ 8.4 floor, `symplify/phpstan-extensions: ^12.0` on an 8.3 floor (with an ADVISORY to bump the floor and drop the abandoned package). `phpstan-extensions` on a ≥ 8.4 floor is NON-CANONICAL; a `phpstan-rules` constraint that can resolve below 14.11 does not count (no formatter before 14.11). A `run-tests.yml` matrix aligned to the repo's PHP floor is no longer flagged OUTDATED.
- **Upgrade phases**: repos on a ≥ 8.4 floor migrate via `composer remove --dev symplify/phpstan-extensions && composer require --dev symplify/phpstan-rules:^14.11` — no config changes needed.
- **`references/version-defaults.md`**: notes that a `^8.3` floor keeps the repo on the abandoned package, and that bumping to `^8.4` is the way off it.

**Full Changelog**: [https://github.com/SanderMuller/repo-init/compare/1.6.0...1.7.0](https://github.com/SanderMuller/repo-init/compare/1.6.0...1.7.0)

## [1.6.0](https://github.com/sandermuller/repo-init/compare/1.5.1...1.6.0) - 2026-06-09

The boost family reached its stable `1.x` line, and repo-init's scaffold, audit, and upgrade contract moves onto it. Additive — no breaking change to repo-init itself; a package on the previous `0.x` boost floors keeps working, and the new floors only constrain freshly scaffolded or upgraded repos.

### Changed

- **Canonical boost floors raised to the `1.x` line.** The scaffolded / recommended floors are now:
  
  - `sandermuller/boost-core: ^1.1` — skill-bundle's direct `require` and repo-init itself (`^1.1` picks up the `laravel/boost` coexistence advisories added in boost-core 1.1; `.config/boost.php` still needs ≥ 0.18, satisfied).
  - `sandermuller/package-boost-php: ^1.0` — the framework-agnostic categories (`php-package`, `phpstan-extension`, `rector-extension`, `composer-plugin`).
  - `sandermuller/package-boost-laravel: ^1.0` — the Laravel categories (`laravel-package` + `laravel-package-spatie`, `filament-plugin`, `nova-tool`).
  - `sandermuller/boost-skills: ^2.0.0` in the scaffolded stubs, aligning them with repo-init's own dev floor (they previously trailed at `^1.9.0`).
  
  The bump is mechanical: boost-core 1.0.0 is a drop-in over 0.23.3 (the SemVer freeze, no API change), package-boost-php 1.0.0 only narrows its boost-core requirement to `^1.0`, and package-boost-laravel 1.0.0 froze its surface (and dropped a dead, empty service provider — no impact for normal consumers). Re-auditing a pre-1.6.0 scaffold flags the old floors through the existing floor-coupling path (`audit-<category>` → `upgrade-<category>`).
  
- **`withTags()` array-form migration in the audit/upgrade contract.** boost-core 0.20 changed every `BoostConfig` builder method to take a single `array`; `withTags()` was the last variadic one. Because the `1.x` floor bump crosses 0.20, a config with a pre-0.20 variadic `->withTags(Tag::Php, Tag::Github)` now throws on load (a `TypeError` on boost-core 0.20–0.22, a catchable `InvalidBoostConfigException` with a migration hint on ≥ 0.23). The scaffolded `.config/boost.php` and the placeholder rules now emit the array form (`->withTags([__SKILL_TAGS__])`); a new ungated "Migrate the boost config API" step was added to all six upgrade phases, and a variadic-drift finding to all six audit phases. It is the one hand-edit the boost `1.x` adoption requires.
  
### Fixed

- **Dead `testbench package-boost:*` commands replaced with the `boost` bin.** The pre-boost-core-0.6 sync/install form `vendor/bin/testbench package-boost:sync` / `package-boost:install` no longer exists (boost-core 0.6 moved to the standalone `vendor/bin/boost` bin; package-boost-laravel 1.0 removed its service provider). The upgrade phases were updated long ago, but `bootstrap-php-package`, `bootstrap-laravel-package`, and two audit findings still carried the dead form. They now use `vendor/bin/boost sync` / `vendor/bin/boost install`, and the `.gitattributes` managed-block regeneration suggestion points at `vendor/bin/package-boost-php gitattributes` (boost sync does not write `.gitattributes` — that is a separate command). Drift-citation mentions of the legacy form are kept intact, since audit correctly flags them.
  
- **Directory skill-source layout enforced in the `skill-bundle` audit/upgrade.** Audit now flags a flat `resources/boost/skills/<name>.md` as LOW-severity drift (authoring uniformity, not correctness — boost-core's scanner accepts both shapes) and steers conversion to the canonical `resources/boost/skills/<name>/SKILL.md` directory form (`mkdir -p` + `git mv`, preserving frontmatter); guidelines correctly stay flat.
  
### Notes

`UPGRADING.md` gained a `1.5.1 → 1.6.0` section covering the floors and the `withTags()` hand-edit. `SPEC.md`'s example `composer.json` was refreshed to match the current floors and drop a stale `allow-plugins` block.

### What's Changed

- Enforce DIR skill-source layout in skill-bundle audit + upgrade by @SanderMuller in [https://github.com/SanderMuller/repo-init/pull/3](https://github.com/SanderMuller/repo-init/pull/3)

### New Contributors

- @SanderMuller made their first contribution in [https://github.com/SanderMuller/repo-init/pull/3](https://github.com/SanderMuller/repo-init/pull/3)

**Full Changelog**: [https://github.com/SanderMuller/repo-init/compare/1.5.1...1.6.0](https://github.com/SanderMuller/repo-init/compare/1.5.1...1.6.0)

## [1.5.1](https://github.com/sandermuller/repo-init/compare/1.5.0...1.5.1) - 2026-06-03

A guidance + floor refinement on top of 1.5.0's `.config/boost.php` work. Additive — a package on the previous floors keeps working, and `minimum-stability: stable` repos are unaffected.

### Changed

- **Firmer `minimum-stability` / `prefer-stable` audit guidance.** `stable` is now stated as the default expectation at every release. A looser `minimum-stability` (`dev` + `prefer-stable: true`) is treated as a *justified exception, not a free pass* — legitimate only while a package is actively co-developed against unreleased sibling packages. Being on `0.x` is not by itself a justification, and a package with downstream / production dependents should lean `stable` (the finding escalates to MEDIUM severity there). The audit's default recommendation is now to tighten to `stable`. Applied across all 7 audit phases, all 7 upgrade phases, and `references/version-defaults.md`.
- **Canonical boost floors raised.** Scaffolded and recommended floors moved to `sandermuller/boost-core: ^0.19.0` (the `skill-bundle` direct require + repo-init itself) and `sandermuller/package-boost-php: ^0.17.0` (the framework-agnostic categories' umbrella). `package-boost-php` 0.17 requires `boost-core ^0.18||^0.19`, so the `.config/` layout — which needs boost-core ≥ 0.18 — stays satisfied transitively. `package-boost-laravel` is unchanged (`^0.10.0`). Re-auditing a pre-1.5.1 scaffold flags the old floor; the matching `upgrade-<category>` bumps it.

### Internal

- Removed repo-init's own orphaned root `.lpv` (a leftover of the long-removed, structurally-incompatible lean-package-validator gate). No consumer-facing effect.

### Migration

See `UPGRADING.md` (`1.5.0 → 1.5.1`). Nothing breaking: the prior floors still resolve, and a `stable` baseline is already canonical.

**Full Changelog**: [https://github.com/SanderMuller/repo-init/compare/1.5.0...1.5.1](https://github.com/SanderMuller/repo-init/compare/1.5.0...1.5.1)

## [1.5.0](https://github.com/sandermuller/repo-init/compare/1.4.2...1.5.0) - 2026-06-02

`.config/boost.php` is now the canonical boost-core config layout for everything repo-init scaffolds, audits, and upgrades.

boost-core 0.17 introduced `.config/boost.php` as an alternative to a root `boost.php`, and 0.18 grouped the gitignored sync manifest under `.config/boost/`. From 1.5.0, repo-init treats the `.config/` layout as the default rather than the repo root — and dogfoods it in its own config.

### Added

- **Canonical `.config/boost.php` scaffolding.** New packages — every category except `laravel-project`, which uses `laravel/boost` — get their boost-core config at `.config/boost.php` instead of a root `boost.php`. Bootstrap skips the copy when either location already holds a config, so it never creates the two-config state boost-core rejects.
- **`.config/` drift detection in audit.** Audit flags a legacy root `boost.php` as drift (migrate to `.config/`), and flags the both-present case as an urgent hard error — `AmbiguousBoostConfigException`, where every `boost` command throws until one config is removed.
- **`.config/` migration in upgrade.** Each upgrade phase gained a step that moves a legacy root `boost.php` to `.config/boost.php` (move, never copy), ensures boost-core ≥ 0.18, and runs `boost sync` to migrate the manifest (`.boost/` → `.config/boost/`) and the managed `.gitignore` / `.gitattributes` blocks.
- **`minimum-stability` / `prefer-stable` audit check.** All audit phases now flag a `composer.json` that is missing `"minimum-stability": "stable"` / `"prefer-stable": true`, or has them set looser. The early-stage `minimum-stability: dev` + `prefer-stable: true` combination is treated as an allowed exception, not drift.

### Changed

- **boost-core floor raised to `^0.18.0`** where it is a direct dependency — repo-init itself and the `skill-bundle` stub. The other categories receive boost-core 0.18 transitively through their boost umbrella (`package-boost-php` ≥ 0.16.2 / `package-boost-laravel`).
- **Dist exclusion** in scaffolded `.gitattributes` and `.lpv` now uses a single whole-dir `.config/` entry covering both `.config/boost.php` and the gitignored `.config/boost/`.

### Migration

Existing packages keep working — a root `boost.php` is still valid boost-core config. Re-running `audit-<category>` on a pre-1.5.0 scaffold surfaces the root config as drift, and `upgrade-<category>` migrates it. See `UPGRADING.md` (`1.4.x → 1.5.0`) for the full migration, including the anchored-`.gitattributes` requirement and the both-present hard-error guard.

**Full Changelog**: [https://github.com/SanderMuller/repo-init/compare/1.4.2...1.5.0](https://github.com/SanderMuller/repo-init/compare/1.4.2...1.5.0)

## [1.4.2](https://github.com/sandermuller/repo-init/compare/1.4.1...1.4.2) - 2026-05-31

Documentation patch. No scaffold-output or behavior change.

### Changed

- `references/gitattributes-managed-block.md` now documents the package-boost
  gitattributes writer's guarantees, now that `package-boost-php`'s
  `ManagedBlockWriter` implements the foreign-line-preservation contract
  (previously tracked as open work):
  
  - **single-pass convergence** — one run produces the canonical block from any
    input, self-healing a malformed block (no need to run it twice);
  - **strict idempotency** — re-running on a synced file is a byte-for-byte no-op;
  - **exact-match foreign-line dedup**, whitespace-normalized matching of canonical
    entries, and dominant line-ending (LF/CRLF) preservation.
  
  The guarantees are version-gated (`package-boost-php` ≥ 0.16.2); the audit's
  managed-block check stays version-agnostic (it verifies the block is correct and
  never relies on self-heal as a precondition, since the scaffold floor is
  `^0.16.0`). The legacy two-block fallback is marked superseded.
  
**Full Changelog**: [https://github.com/SanderMuller/repo-init/compare/1.4.1...1.4.2](https://github.com/SanderMuller/repo-init/compare/1.4.1...1.4.2)

## [1.4.1](https://github.com/sandermuller/repo-init/compare/1.4.0...1.4.1) - 2026-05-31

Patch release. Fixes two composer-plugin scaffold gaps and a `.lpv`
validator-config defect, reconciles the `.gitattributes` reference, and adopts
the current boost-family dependency line.

### Fixed

- **`.lpv` stubs shipped in the wrong format.** `php-package` and `skill-bundle`
  shipped a `.lpv` using `.gitattributes` syntax (`<path> export-ignore` per line)
  instead of lean-package-validator's bare-glob format. The validator joins those
  lines into a glob containing spaces that matches no file, so a scaffolded
  package's `validate-gitattributes` passed *vacuously* — silently checking
  nothing. Now bare globs, one artifact per line.
- **composer-plugin scaffolds had no CI test run.** Every other code-bearing
  category ships its own `run-tests.yml`; composer-plugin shipped none, though its
  bootstrap and audit expected one. Added the stub (framework-agnostic, PHP-only
  matrix).
- **composer-plugin shipped no `.lpv`.** It runs `validate-gitattributes` but had
  no validator config, so the validator fell back to its default preset and
  skipped project-specific artifacts (`boost.php`, `.ai/`, `.claude/`). Added
  `composer-plugin/.lpv`.
- **`CHANGELOG.md` was listed in `.lpv` but not export-ignored**, so a fresh
  scaffold's `validate-gitattributes` would flag it. `CHANGELOG.md` and
  `.phpunit.cache` are now export-ignored in the shared `.gitattributes` managed
  block. The never-shipped `workbench/` entry was removed from `php-package/.lpv`.

### Changed

- Audit phases: a structured "MISSING composer.json scripts" section for the
  skill-bundle audit; an atomic callback↔floor-coupling reminder across all wrapper
  audits; a `phpunit.xml.dist` check for the composer-plugin audit. `UPGRADING.md`
  now documents the 1.4.0 façade migration.
- `references/gitattributes-managed-block.md` reconciled — removed a duplicate
  entry, separated laravel-only entries from the universal set, completed the
  `.lpv` per-category list, and documented the `.lpv` file format.

### Internal

- repo-init's own dependencies bumped to the current boost-family line:
  `boost-core ^0.16.0`, `boost-skills ^2.0.0`, `package-boost-php ^0.16.1`.

**Full Changelog**: [https://github.com/SanderMuller/repo-init/compare/1.4.0...1.4.1](https://github.com/SanderMuller/repo-init/compare/1.4.0...1.4.1)

## [1.4.0](https://github.com/sandermuller/repo-init/compare/1.3.1...1.4.0) - 2026-05-31

One-package install. Scaffolds, audits, and upgrades now wire the boost
auto-sync hook through each wrapper's own namespace façade instead of
boost-core's transitive `BoostAutoSync` class — so a scaffolded package
references only a class from its direct dependency, and consumers require one
boost package, not two.

Requires `package-boost-php` 0.16.0+ and `package-boost-laravel` 0.10.0+ (the
releases that introduced the façades), both live on Packagist.

### Changed

- The eight wrapper scaffolds now mint `post-install-cmd` / `post-update-cmd`
  as their wrapper façade rather than `SanderMuller\BoostCore\Scripts\BoostAutoSync::run`:
  
  - php-wrapper (`php-package`, `composer-plugin`, `rector-extension`,
    `phpstan-extension`) → `SanderMuller\PackageBoostPhp\Scripts\AutoSync::run`,
    floor `sandermuller/package-boost-php: ^0.16.0`.
  - laravel-wrapper (`laravel-package`, `laravel-package-spatie`,
    `filament-plugin`, `nova-tool`) → `SanderMuller\PackageBoostLaravel\Scripts\AutoSync::run`,
    floor `sandermuller/package-boost-laravel: ^0.10.0`.
  
  Callback swap and floor bump land as a single change per scaffold — a façade
  callback is never written without the floor that ships it.
  
- The audit and upgrade phases enforce the family-correct callback per
  category. `references/composer-scripts.md` is the source of truth: it now
  carries a per-family canonical table plus the floor that ships each façade,
  and the baseline scripts block forks the callback by wrapper family while
  keeping every other key shared.
  
### Added

- An atomic floor-coupling rule across the upgrade phases. Whenever an upgrade
  writes a façade callback — inserting a missing hook *or* replacing an old
  `BoostAutoSync::run` — it bumps the wrapper floor in the same patch. Without
  this, upgrading a repo still on a pre-façade floor would leave the hook
  pointing at a class that isn't autoloadable; Composer skip-warns past it via
  its `class_exists()` guard and auto-sync silently stops running. The rule
  closes both the swap and the partial-drift insert paths.

### Unchanged

- `skill-bundle` keeps `SanderMuller\BoostCore\Scripts\BoostAutoSync::run` — it
  depends on `boost-core` directly, so that callback is already a direct-dep
  class and the façade rule doesn't apply.
- `laravel-project` keeps its `@php artisan project-boost:sync` hook — an
  artisan command, never a class callback.

**Full Changelog**: [https://github.com/SanderMuller/repo-init/compare/1.3.1...1.4.0](https://github.com/SanderMuller/repo-init/compare/1.3.1...1.4.0)

## [1.3.1](https://github.com/sandermuller/repo-init/compare/1.3.0...1.3.1) - 2026-05-29

### 1.3.1

Tracks the same-day boost-family re-tag. `sandermuller/package-boost-php` 0.12.0 floor-bumped its `boost-core` requirement to `^0.10`, so repo-init's scaffold defaults and own dependencies move in lockstep.

#### Changed

- **`boost-core` floor raised to `^0.10.0`** — for repo-init's own runtime dependency and the `skill-bundle` scaffold (the category that requires `boost-core` directly). package-boost-php 0.12.0 requires `boost-core ^0.10`, so this bump is mandatory to keep the constraint chain resolvable.
- **`package-boost-php` floor raised to `^0.12.0`** — in repo-init's dev dependencies and the four framework-agnostic scaffolds (php-package, composer-plugin, phpstan-extension, rector-extension).

Laravel categories are unchanged: they pull `boost-core` transitively through `package-boost-laravel ^0.7.3`, which still targets the `boost-core ^0.9` line. Their floors follow once package-boost-laravel adopts boost-core 0.10.

Resolves to boost-core 0.10.0 / package-boost-php 0.12.0 / boost-skills 1.9.2; no advisories.

**Full Changelog**: [https://github.com/SanderMuller/repo-init/compare/1.3.0...1.3.1](https://github.com/SanderMuller/repo-init/compare/1.3.0...1.3.1)

## [1.3.0](https://github.com/sandermuller/repo-init/compare/1.2.0...1.3.0) - 2026-05-29

### Changed

- **Scaffold dependency floors bumped to the current boost-family line.** Newly bootstrapped packages now pin:
  
  - `sandermuller/boost-core ^0.9.3` — picks up the render-fail-then-write data-loss safety patch; `0.9.4+` ride along.
  - `sandermuller/boost-skills ^1.9.0` — skips the broken `1.8.0` mis-tag.
  - `sandermuller/package-boost-php ^0.10.1` — framework-agnostic categories (php-package, composer-plugin, phpstan-extension, rector-extension).
  - `sandermuller/package-boost-laravel ^0.7.3` — Laravel categories (laravel-package, laravel-package-spatie, filament-plugin, nova-tool).
  
  Applied across all nine stub `composer.json` files and repo-init's own dependencies.
  
### Fixed

- **Audit phases now apply the PHPUnit-cache rules to Pest repositories.** The PHPUnit-cache audit block was gated on `test-framework=phpunit`, so Pest repos skipped it — but Pest reuses PHPUnit's `phpunit.xml` and the same cache mechanism, so the rules apply equally. The gate now keys on the presence of a `phpunit.xml`, catching non-canonical `cacheDirectory` values and stray `.phpunit.cache/` directories that were previously missed on Pest repos. Affects the laravel-package, php-package, composer-plugin, rector-extension, and laravel-project audit phases.

### Internal

- Removed repo-init's own `validate-gitattributes` quality gate (and the direct `stolt/lean-package-validator` dev dependency). repo-init ships `stubs/` trees whose filenames collide with root dev files, so its own `.gitattributes` must use root-anchored `export-ignore` patterns — which the validator's format check rejects. The gate was a false positive whose prescribed fix would re-corrupt the published archive. The validator and its `validate-gitattributes` script remain part of what repo-init scaffolds for consumer packages, which are unaffected.

**Full Changelog**: [https://github.com/SanderMuller/repo-init/compare/1.2.0...1.3.0](https://github.com/SanderMuller/repo-init/compare/1.2.0...1.3.0)

## [1.2.0](https://github.com/sandermuller/repo-init/compare/1.1.0...1.2.0) - 2026-05-26

Aligns repo-init with the latest boost family. **`sandermuller/package-boost-php` 0.9.0** dropped its Composer plugin status (subcommands moved to the standalone `vendor/bin/package-boost-php` binary, matching what `sandermuller/boost-core` did in 0.6.0). That cascades into the audit/upgrade contract: scaffolded `composer.json` files no longer need a `sandermuller/*` entry in `config.allow-plugins`.

### Why

Every prior repo-init release flagged a MISSING `sandermuller/package-boost-php: true` allow-plugins entry as **HIGH severity** — because the package was `type: composer-plugin`, the entry was required for non-interactive `composer install`. As of 0.9.0, the entry is a **no-op**: Composer ignores it. Existing scaffolds that carry it are not broken, just stale; new scaffolds don't need it at all.

The audit/upgrade rules invert accordingly. Carrying the entry is now **MEDIUM-stale**, suggested for removal. The audit no longer flags MISSING (the historic flag), because under 0.9.0 there is no missing requirement to flag.

### What 1.2.0 ships

#### Root toolchain bump

- `sandermuller/boost-core` constraint widened to `^0.7.0` (was `^0.6.0`). Pulls in boost-core 0.7.0 — see [boost-core 0.7.0 release notes](https://github.com/SanderMuller/boost-core/releases/tag/0.7.0). Additive: `withRemoteSkills(...)`, `SkillRenderer` plugin contract, `boost where` command. No migration required.
- `sandermuller/package-boost-php` dev-constraint widened to `^0.9.0` (was `^0.7.0`). Pulls in package-boost-php 0.9.0 — see [package-boost-php 0.9.0 release notes](https://github.com/SanderMuller/package-boost-php/releases/tag/0.9.0). BREAKING upstream (plugin dropped); repo-init absorbs that into the audit/upgrade contract below.
- Dropped `sandermuller/package-boost-php: true` from repo-init's own `config.allow-plugins` (now empty under `config`, just `sort-packages: true`).

#### Stub modernization (9 stubs)

| Stub                       | Change                                                                                                |
|----------------------------|-------------------------------------------------------------------------------------------------------|
| `skill-bundle`             | `boost-core` `^0.6.0` → `^0.7.0`; `boost-skills` `^0.1.0` → `^1.0`                                    |
| `php-package`              | `package-boost-php` `^0.7.0` → `^0.9.0`; `boost-skills` `^0.1.0` → `^1.0`; allow-plugins entry removed |
| `composer-plugin`          | same as php-package                                                                                   |
| `phpstan-extension`        | same as php-package                                                                                   |
| `rector-extension`         | same as php-package                                                                                   |
| `laravel-package`          | `boost-skills` `^0.1.0` → `^1.0`; allow-plugins entry removed (`package-boost-php` pulled transitively via `package-boost-laravel`) |
| `laravel-package-spatie`   | same as `laravel-package`                                                                             |
| `filament-plugin`          | same as `laravel-package`                                                                             |
| `nova-tool`                | same as `laravel-package`                                                                             |

All 9 stubs JSON-valid post-edit; new scaffolds floor on boost-core 0.7, package-boost-php 0.9, boost-skills 1.x.

#### Audit-phase rule inversion (5 phases)

`phases/audit-{laravel-package,php-package,composer-plugin,phpstan-extension,rector-extension}.md` — inverted the NON-CANONICAL `sandermuller/package-boost-php` allow-plugins rule:

| Was                                                                          | Now                                                                                                                              |
|------------------------------------------------------------------------------|----------------------------------------------------------------------------------------------------------------------------------|
| MISSING `sandermuller/package-boost-php: true` in `config.allow-plugins` = **HIGH severity** | PRESENT `sandermuller/package-boost-php: true` in `config.allow-plugins` = **MEDIUM-stale** (post-0.9.0; suggest removal) |

#### Upgrade-phase rewrite with version-guarded ordering (5 phases)

`phases/upgrade-{laravel-package,php-package,composer-plugin,phpstan-extension,rector-extension}.md` — `config.allow-plugins` merge-keys section rewritten. Order matters: removing the entry while the installed `package-boost-php` is still `< 0.9.0` would block the next non-interactive `composer install` with a `blocked-plugin` error (pre-0.9 versions are still `type: composer-plugin`).

The new contract:

1. Verify installed version: `composer show sandermuller/package-boost-php`.
2. If `< 0.9.0`: bump the constraint to `^0.9.0` and run `composer update sandermuller/package-boost-php` FIRST.
3. Only THEN remove the allow-plugins entry.

`sandermuller/boost-core: true` removal is unconditional (boost-core ≥ 0.6.0 has been `type: library` for releases now).

#### Reference + checklist alignment

- `references/per-category-deps.md` — prose updated to reflect both boost-core and package-boost-php being `type: library`. The "boost-family umbrella" section now states scaffolds need NO `sandermuller/*` allow-plugins entries.
- `references/boost-core-user-scope.md` — constraint citation bumped to `^0.7.0`.
- `checklists/post-upgrade-verification.md` — skill-bundle check inverted: `config.allow-plugins` should NOT list `sandermuller/boost-core: true`.
- `phases/bootstrap-skill-bundle.md` — "Common issues" section rewritten: the stub ships with empty `config.allow-plugins`; pre-0.6 `boost-core: true` re-additions flagged as stale.

### Migration

```bash
composer global update sandermuller/repo-init
composer global exec -- boost sync --scope=user --all
```

For existing scaffolded packages, the next audit walk will surface the `sandermuller/package-boost-php: true` entry as MEDIUM-stale. The upgrade phase handles removal correctly — bump first, then drop the entry.

**Full Changelog**: [https://github.com/SanderMuller/repo-init/compare/1.1.0...1.2.0](https://github.com/SanderMuller/repo-init/compare/1.1.0...1.2.0)

## [1.1.0](https://github.com/sandermuller/repo-init/compare/1.0.0...1.1.0) - 2026-05-25

Additive release: a new **MISMATCH-aware** audit protocol for the `composer.json` `scripts` block, applied to every code-bearing audit + upgrade phase plus a central source-of-truth in `references/composer-scripts.md`. No stub churn, no migration steps — agents running prior phase versions still work; this is strict-superset rigor.

### Why

A real-world upgrade run against a downstream `laravel-package` ended with a POSIX-shell `post-install-cmd` (Windows-broken — predates boost-core 0.6's PHP callback) left in place AND no `post-update-cmd` at all. The audit + upgrade phase docs steered the agent through every dev-dep but offered only a one-line pointer at the `scripts` block, so the agent auto-completed the canonical block from training data instead of diffing against `references/composer-scripts.md`. Surfaced by consumer usage feedback.

Root cause is structural: the prior `phases/audit-<category>.md` had a MISSING-only checklist for `composer.json` keys. A `post-install-cmd` that is PRESENT but value-broken survived the audit, because "present" was the only counter-state. **Value drift needs its own verdict.**

### What 1.1.0 ships

#### New protocol — `references/composer-scripts.md`

A `## Audit verification protocol (MANDATORY)` section at top, mirroring the dev-deps one in `shared-dev-deps.md`. Introduces a three-verdict protocol per script key:

- **PRESENT** — key exists, value matches canonical
- **MISSING** — key absent
- **MISMATCH** — key exists, value differs from canonical (quote both sides)

MISMATCH is the load-bearing addition. Audit and upgrade phases now treat MISMATCH at the same severity as MISSING, prompting before overwrite. The common drift class — a `post-install-cmd` whose value is a POSIX-shell conditional referencing `vendor/bin/boost sync` — is now caught explicitly.

#### Per-category audit checklists

New `## Per-category audit checklists` section in the reference doc, listing the exact expected key set per detected category — used as the input to the protocol above. Counts per category (after merging baseline + category-specific blocks):

| Category             | Keys                                  |
|----------------------|---------------------------------------|
| `laravel-package`    | 16 (baseline 11 + workbench 5)        |
| `php-package`        | 12 (baseline 11 + validate-gitattrs)  |
| `composer-plugin`    | 11 (baseline minus sync-ai + validate-gitattrs) |
| `phpstan-extension`  | 11 (baseline)                         |
| `rector-extension`   | 11 (baseline; qa includes @test)      |
| `laravel-project`    | 8 unconditional + 2 scaffold-conditional (BoostAutoSync hooks gated on boost-core in scaffold) |
| `skill-bundle`       | 6 (lean subset; already had its own check)      |

The reference doc is the source of truth — per-key checklists embedded in each audit phase mirror these lists verbatim so the protocol can enforce a per-key verdict without indirection.

#### Per-phase additions

Every code-bearing audit phase gains a `## MISSING composer.json scripts` section with an explicit per-key checklist + a HIGH-severity **POSIX-shell `post-install-cmd` / `post-update-cmd`** NON-CANONICAL finding. Every upgrade phase's `scripts` merge-keys bullet is rewritten to open with `Read references/composer-scripts.md IN FULL before patching. Do NOT infer the canonical block from memory.` MISMATCH is called out as the load-bearing case requiring a prompt before overwrite.

Touched phases:

- `phases/audit-laravel-package.md` + `phases/upgrade-laravel-package.md`
- `phases/audit-php-package.md` + `phases/upgrade-php-package.md`
- `phases/audit-composer-plugin.md` + `phases/upgrade-composer-plugin.md`
- `phases/audit-phpstan-extension.md` + `phases/upgrade-phpstan-extension.md`
- `phases/audit-rector-extension.md` + `phases/upgrade-rector-extension.md`
- `phases/audit-laravel-project.md` + `phases/upgrade-laravel-project.md`

`skill-bundle` already had this check (`audit-skill-bundle.md:63` since pre-1.0); untouched.

#### `laravel-project` nuance

A vanilla `laravel-project` ships `laravel/boost`, not `sandermuller/boost-core`. The canonical `BoostAutoSync::run` callback is therefore not autoloadable there. The `post-install-cmd` / `post-update-cmd` rows in the `laravel-project` audit checklist are **scaffold-conditional** — included only when boost-core is in the dependency tree. If a stale POSIX-shell `post-install-cmd` is present in a boost-core-less `laravel-project`, the canonical fix is REMOVAL of the script, not replacement.

Full changelog at [CHANGELOG.md](https://github.com/SanderMuller/repo-init/blob/1.1.0/CHANGELOG.md).

## [1.0.0](https://github.com/sandermuller/repo-init/compare/0.8.1...1.0.0) - 2026-05-23

**1.0.0 is a stability declaration**, not a feature release. No breaking changes, no scaffold or phase or stub content churn. From this version on `sandermuller/repo-init` follows standard SemVer — breaking changes ship as MAJOR (2.0.0+) only, additive as MINOR, fixes as PATCH. The pre-1.0 cadence (breaking-MINOR allowed, surfaced in `UPGRADING.md` per version pair) is closed; the prior 0.x entries remain in `CHANGELOG.md` + `UPGRADING.md` as history.

### What 1.0.0 ships

Doc reconciliation only — the published archive content is identical to 0.8.1:

- **`README.md`** — Dependencies section restructured into runtime (`require`, just `sandermuller/boost-core`) vs maintenance (`require-dev`, repo-init's own dev tooling explicitly noted as NOT propagated to consumers since 0.8.0 moved `sandermuller/package-boost-php` out of `require`). Uninstall command extended from 3 to all 9 boost-core agent dirs via brace expansion.
- **`UPGRADING.md`** — preamble clarifies the pre-1.0 cadence is historical; 1.0+ follows standard SemVer. New `0.8.x → 1.0.0` section (this one).
- **`RELEASING.md`** — `**Post-1.0** (future)` → `**1.0+**` current state; the breaking-change list clarifies the pre-1.0-vs-post-1.0 severity shift.
- **`CHANGELOG.md`** preamble — same pre-1.0-historical clarification.

### Migration

```bash
composer global update sandermuller/repo-init
composer global exec -- boost sync --scope=user --all
```

No further steps. Scaffold output, the `repo-init` skill, audit/upgrade phases, stubs — all identical to 0.8.1.

### Versioning from here

- **MAJOR** (2.0.0+) — breaking changes: stub-shape changes that require consumers to re-run `audit` + `upgrade`, phase-file step-ordering shifts that could trip an in-flight agent, `references/per-category-deps.yml` schema changes, category removals.
- **MINOR** — additive only: new category, new shared dep added without disturbing existing ones, new audit/upgrade rule that's a strict-superset of prior behaviour.
- **PATCH** — fixes: doc reconciliations, lint cleanups, stub typos, phase-prose corrections, dep-constraint bumps within the umbrella SemVer compatible ranges.

**Full Changelog**: [https://github.com/SanderMuller/repo-init/compare/0.8.1...1.0.0](https://github.com/SanderMuller/repo-init/compare/0.8.1...1.0.0)

## [0.8.1](https://github.com/sandermuller/repo-init/compare/0.8.0...0.8.1) - 2026-05-23

### Fixed

#### `.gitattributes` export-ignore patterns no longer sweep up stub files

repo-init 0.8.0's `.gitattributes` (introduced by the 0.8.0 self-baseline upgrade) used **unanchored** export-ignore patterns: `.editorconfig`, `.github/`, `boost.php`, `pint.json`, `tests/`, `CHANGELOG.md`, `SECURITY.md`, `.lpv`, and so on. Git matches those at **any depth**, not just at repo root — so every identically-named file under `stubs/` was also excluded from `git archive`, and therefore from the Composer archive Packagist serves.

Consumers installing 0.8.0 got an incomplete stub tree:

- `stubs/shared/` shipped **6 of 18** files. Missing from the archive: `.editorconfig`, `.gitignore`, `.github/dependabot.yml`, `.github/workflows/{phpstan,pint-check,rector-check,update-changelog}.yml`, `boost.php`, `CHANGELOG.md`, `SECURITY.md`, `pint.json`, `tests/Feature/.gitkeep`.
- `stubs/php-package/` shipped **5 of 7**. Missing: `.lpv`, `.github/workflows/run-tests.yml`.
- The same pattern affected every stub category with dotfile / workflow / tests sub-content (laravel-package, laravel-package-spatie, filament-plugin, nova-tool, phpstan-extension, rector-extension, composer-plugin, skill-bundle).

A `composer global require sandermuller/repo-init` on 0.8.0 produces an incomplete stub tree; downstream scaffolders (e.g. `sandermuller/repo-new`) break with missing canonical files. Surfaced by repo-new's smoke tests against 0.8.0.

**Fix:** every managed-block pattern in `.gitattributes` now carries a leading `/` so it only matches at repo root, leaving identically-named files under `stubs/` in the archive. Verified — `git archive --worktree-attributes HEAD stubs/` ships **100 of 100** stub files (was 72); root-level exclusions still apply unchanged.

### Upgrading

If you installed 0.8.0:

```bash
composer global update sandermuller/repo-init
composer global exec -- boost sync --scope=user --all
```

The Composer archive for 0.8.1 contains the full stub tree; downstream scaffolders that broke on 0.8.0 work again.

### CI note

`integrity.yml` and `lint-markdown.yml` are path-filtered. This release touches `.gitattributes` only — no path matches — so neither workflow ran on the push. Verified locally instead: full integrity gauntlet (10 scripts) + `check-dep-sync.py` + `markdownlint` (60 files) + `composer validate` all green; `git archive --worktree-attributes HEAD` shows the full 100-file stub tree.

Full changelog at [CHANGELOG.md](https://github.com/SanderMuller/repo-init/blob/0.8.1/CHANGELOG.md).

## [0.8.0](https://github.com/sandermuller/repo-init/compare/0.7.0...0.8.0) - 2026-05-22

0.8.0 aligns repo-init's scaffold + audit/upgrade phases + its own toolchain with the `sandermuller/boost-core` 0.6.0 family migration (boost-core dropped its Composer plugin and is now `type: library`; the umbrella packages bumped with it). Breaking for **new scaffolds** — existing repos surface the drift through `audit-<category>.md` and apply it through `upgrade-<category>.md`.

### Install / update flow changes

`composer global require sandermuller/repo-init` no longer auto-syncs the `repo-init` skill on its own — boost-core 0.6.0 removed the install-time plugin (Pattern C). The sync is now a one-line manual command after every install/update:

```bash
composer global require sandermuller/repo-init
composer global exec -- boost sync --scope=user --all
```

The `composer global exec --` form runs `boost` from Composer's global `vendor/bin/` regardless of the user's current directory; the literal `--` stops Composer from interpreting boost's flags as its own. `--scope=user --all` publishes every globally-installed package's `resources/boost/skills/` into `~/.{agent}/skills/<vendor>__<package>/`. See `references/boost-core-user-scope.md` for the full contract.

### Added

#### `sandermuller/boost-skills ^1.0` for repo-init's own dev workflow

repo-init now uses the shared `sandermuller/boost-skills` library (code-review, bug-fixing, write-spec, evaluate, pre-release, …) as its own dev tooling instead of hand-maintained `.ai/skills/` copies. boost-core syncs the 11 generic skills from the vendor package; the 12 stale local copies are deleted (`.ai/skills/{ai-guidelines,autoresearch,backend-quality,bug-fixing,code-review,codex-review,evaluate,implement-spec,pr-review-feedback,pre-release,write-spec,profile-app}`). `boost.php` gains `->withTags('php', 'github')` so the 4 tagged boost-skills skills (autoresearch, backend-quality, pr-review-feedback, pre-release) sync.

#### `update-changelog.yml` workflow

`CHANGELOG.md` is now auto-maintained: on release publish, `stefanzweifel/changelog-updater-action` prepends the GitHub release body under a new `## [X.Y.Z]` section and updates the compare links. Do not hand-edit `CHANGELOG.md` — drop the entries you want into the release body and the workflow handles the rest. Cut a release with the drafted notes file, not `--generate-notes`:

```bash
gh release create X.Y.Z --notes-file internal/release-notes-X.Y.Z.md
```

repo-init already shipped this workflow as a stub for scaffolded packages (`stubs/shared/.github/workflows/update-changelog.yml`); it now also runs on repo-init itself. `CONTRIBUTING.md` + `RELEASING.md` updated to match.

### Changed (breaking for new scaffolds)

#### Scaffolded composer.json — boost-core 0.6.0 family pins

All 9 scaffold categories now pin against the new family. Tier table:

| Tier | Categories | Old pin | New pin |
|---|---|---|---|
| `skill-bundle` | `skill-bundle` (direct boost-core dep) | `boost-core ^0.5.0` | `boost-core ^0.6.0` |
| package-boost-php | `php-package` / `phpstan-extension` / `rector-extension` / `composer-plugin` | `package-boost-php ^0.5.0` | `package-boost-php ^0.7.0` |
| package-boost-laravel | `laravel-package` / `laravel-package-spatie` / `filament-plugin` / `nova-tool` | `package-boost-laravel ^0.5.0` | `package-boost-laravel ^0.7.0` |

`laravel-project` is unaffected — it uses `laravel/boost`, not `sandermuller/boost-core`.

#### Scaffolded `config.allow-plugins` — drop `sandermuller/boost-core`

boost-core 0.6.0 is `type: library`, no longer a composer-plugin. Every scaffolded `config.allow-plugins` block drops the `sandermuller/boost-core: true` entry. `sandermuller/package-boost-php: true` STAYS — it remains `type: composer-plugin` through 0.7.0+ (it ships its own `package-boost-php:lean` / `:gitattributes` Composer commands). `sandermuller/package-boost-laravel` has always been `type: library` and was never correctly listed in allow-plugins.

The audit phases' allow-plugins rule flipped:

- *Was*: missing `sandermuller/boost-core` in `config.allow-plugins` = HIGH-severity NON-CANONICAL.
- *Now*: present `sandermuller/boost-core` in `config.allow-plugins` = MEDIUM-severity stale entry (Composer ignores it, harmless but unnecessary); missing `sandermuller/package-boost-php` (only) = HIGH-severity.

#### Scaffolded `post-install-cmd` / `post-update-cmd` → `BoostAutoSync::run`

Auto-firing hooks should be silent-on-no-op. boost-core's docblock is explicit: `run()` is for auto-firing hooks (`post-install/update-cmd`); `runWithSummary()` is for user-invoked scripts (`composer sync-ai`) where silence would read as a no-op. Every scaffolded `composer.json` now wires `::run` (not `::runWithSummary`) into the two auto-firing hooks. From boost-core 0.6.0, `run()` prints the one-line sync summary only when `wrote>0` — silent on routine no-op installs, visible on real syncs. Existing repos: `audit-<category>.md` flags a stale `::runWithSummary` in those hooks; `upgrade-<category>.md` replaces with `::run`.

#### `BaseCommandAdapter` citation dropped from composer-plugin phase docs

boost-core 0.6.0 removed its `BaseCommandAdapter` class. `phases/{audit,bootstrap,upgrade}-composer-plugin.md` previously cited it as a reference pattern for plugins shipping Composer commands. That citation is gone — the native pattern stands alone: plugins extend `Composer\Command\BaseCommand` directly. The adapter idiom solved boost-core's standalone-bin + plugin dual-surface problem specifically; it is not a general fix path.

#### `composer boost:*` plugin commands → `vendor/bin/boost <cmd>`

The `composer boost:install` / `composer boost:sync` plugin commands are gone with boost-core 0.6.0. Use the standalone bin:

```bash
# In a project (cwd is the package, vendor/ present):
vendor/bin/boost install        # was: composer boost:install
vendor/bin/boost sync           # was: composer boost:sync

# After `composer global require` (any cwd):
composer global exec -- boost sync --scope=user --all   # new: global skill refresh
```

`stubs/shared/boost.php` + repo-init's own `boost.php` docblocks updated accordingly.

#### repo-init aligned to its own `skill-bundle` baseline

repo-init's own repo now matches the canonical baseline it scaffolds for `skill-bundle` packages: `boost-core` directly in `require` (`^0.6.0`), `package-boost-php` / `pint` / `lean-package-validator` / `boost-skills` in `require-dev`, `.editorconfig` + `.gitattributes` + `.lpv` + `pint.json` + `.github/dependabot.yml` + `.github/workflows/pint-check.yml` added. `orchestra/testbench` dropped from `require` — superseded by the v7 global-install model (SPEC §538). `composer.lock` continues to be gitignored (`type: library`).

#### SPEC.md reconciled with the v7 global-install architecture

§2 composer.json example, §204 prose, §5.4 scripts block, and RQ11 / RQ12 / RQ28 / RQ35 carry "Superseded (v7)" notes alongside the original decisions — history preserved, current state explicit.

### Fixed

#### Documentation: post-global-install sync command path

The new install/update flow originally documented `vendor/bin/boost sync --scope=user --all` immediately after `composer global require/update`. After a global require the shell stays in the user's current cwd — not the Composer global vendor dir — so `vendor/bin/boost` resolves to no file there. Switched every post-global-install invocation to `composer global exec -- boost sync --scope=user --all` (README, UPGRADING, SPEC, `references/boost-core-user-scope.md`). Project-local `vendor/bin/boost install` / `sync` references kept where the cwd genuinely is a Composer package.

#### `laravel-project` scaffold AI-tooling section

(0.7.0 follow-up — `stubs/laravel-project/README.append.md` already corrected to `laravel/boost` in 0.7.0; called out here for completeness — see 0.7.0 changelog.)

### Migration notes

Upgrade repo-init itself:

```bash
composer global update sandermuller/repo-init
composer global exec -- boost sync --scope=user --all
```

For an existing scaffolded repo:

1. `audit-<category>.md` surfaces the family drift: stale `boost-core` in `allow-plugins`, `::runWithSummary` in `post-install/update-cmd`, old boost-family constraints, stale `BaseCommandAdapter` citations (composer-plugin only).
2. `upgrade-<category>.md` applies the fix on confirmation.

`composer install` for a freshly-scaffolded repo on the new family floor requires `--no-plugins` for the *transition update* if the lockfile still pins pre-0.6.0 boost-core (which is a plugin needing allow-listing that the new composer.json no longer grants). After the update, allow-plugins is correctly empty for boost-core and normal `composer install` works.

`laravel-project` is unaffected — it uses `laravel/boost`, not `sandermuller/boost-core`.

**Full Changelog**: [https://github.com/SanderMuller/repo-init/compare/0.7.0...0.8.0](https://github.com/SanderMuller/repo-init/compare/0.7.0...0.8.0)

## [0.7.0](https://github.com/sandermuller/repo-init/compare/0.6.0...0.7.0) - 2026-05-21

### Added

- **`sandermuller/boost-skills` scaffolded by default + an interactive
  skill-tag picker.** Every newly bootstrapped package now ships
  `sandermuller/boost-skills` (the shared dev-workflow skill library —
  code-review, bug-fixing, write-spec, evaluate, …) as a `require-dev`
  dependency and a `withAllowedVendors()` entry in the generated `boost.php`.
  Bootstrap gained an interactive step: the user is walked through which
  `boost-skills` tags to activate — `php`, `frontend`, `github`, `jira` —
  written into `boost.php` as `->withTags(...)`. Picking none still yields the
  universal boost-skills skills; each tag adds its capability-specific set
  (`php` → backend-quality / pre-release, `jira` → the jira-* skills, …). A new
  `__SKILL_TAGS__` placeholder carries the chosen tags into the stub. Wired
  through `stubs/shared/boost.php`, the 9 stub `composer.json` files,
  `references/{placeholder-rules,per-category-deps.md,per-category-deps.yml,shared-dev-deps}.md`,
  the `repo-init` skill's knob list, the audit phases, and `check-placeholders.sh`.
  `laravel-project` is excluded — it uses `laravel/boost`, not
  `sandermuller/boost-core`, so boost-skills would not sync there.
- **`shared-stub-skip` key in `per-category-deps.yml`.** A per-category
  denylist of `stubs/shared/` files a category does not plain-copy when it
  overlays the shared stub tree — the machine-readable parallel of the skip
  prose already in the bootstrap phases. Lets a CLI scaffolder honour the
  skips from one source of truth instead of re-deriving them. Entries are
  stub-relative and PRE-rename (`_gitattributes`, not `.gitattributes`); a
  trailing `/` marks a directory. Populated for `laravel-project` (Laravel
  ships its own equivalents; `boost.php` is boost-core-only) and
  `skill-bundle` (no PHP toolchain). Documented in
  `references/per-category-deps.md`.

### Changed

- **Scaffold stubs bumped to the boost 0.5.0 family.** The 9 stub
  `composer.json` files move `sandermuller/package-boost-php` /
  `sandermuller/package-boost-laravel` `^0.4.0 → ^0.5.0` (umbrella categories)
  and `sandermuller/boost-core` `^0.4.0 → ^0.5.0` (`skill-bundle`, direct dep).
  boost-core 0.5.0 is the floor for the `withTags()` API the skill-tag picker
  emits.

### Fixed

- **`stubs/laravel-project/README.append.md` AI-tooling section.** It still
  described the boost-core toolchain (`package-boost-php`, `vendor/bin/boost sync`,
  `boost.php` auto-sync) — stale since the 0.5.0 boost-family remap moved
  `laravel-project` onto `laravel/boost`. Rewritten to describe `laravel/boost`:
  `php artisan boost:install` / `boost:update`, `boost.json`, composer.json-detected
  skills.

## [0.6.0](https://github.com/sandermuller/repo-init/compare/0.5.0...0.6.0) - 2026-05-20

### Added

- **`boost.php` scaffolded by default.** Every newly bootstrapped package now
  ships a `boost.php` — boost-core's configuration file — pinning the AI agent
  set to Claude Code, Copilot, and Codex (`Agent::CLAUDE_CODE`, `Agent::COPILOT`,
  `Agent::CODEX`). Without it boost-core's agent selection is implicit; the
  pinned config makes a fresh scaffold's `composer boost:sync` deterministic.
  Ships as `stubs/shared/boost.php` (no placeholders — category-agnostic) and is
  copied by every package category. `laravel-project` is the one exclusion — it
  uses `laravel/boost`, not `sandermuller/boost-core`, so a `boost.php` there
  would be inert. `boost.php` is `export-ignore`d (dev config — kept out of the
  published Composer archive): entry added to `stubs/shared/_gitattributes`, the
  4 Laravel-family `_gitattributes` overrides, the `php-package` + `skill-bundle`
  `.lpv` files, and `references/gitattributes-managed-block.md`. All six
  package-category audit phases now flag a missing `boost.php` — the line was
  added to four; `phpstan-extension` / `rector-extension` inherit it via their
  "same list as audit-laravel-package.md" reference. Upgrade phases copy it via
  the generic MISSING-file path.

## [0.5.0](https://github.com/sandermuller/repo-init/compare/0.4.0...0.5.0) - 2026-05-20

### Fixed

- **BLOCKING — scaffolded packages failed their first non-interactive
  `composer install`.** All 7 stub `composer.json` files that carry a
  boost-family dependency (`filament-plugin`, `laravel-package`,
  `laravel-package-spatie`, `nova-tool`, `php-package`, `phpstan-extension`,
  `rector-extension`) were missing `sandermuller/boost-core` from
  `config.allow-plugins`. `boost-core` is a `composer-plugin` pulled in
  transitively by the boost umbrella, so `composer install --no-interaction`
  aborted with "blocked by your allow-plugins config". All 8 stubs
  (incl. `composer-plugin`) now allow-list both `sandermuller/boost-core`
  and `sandermuller/package-boost-php`. Surfaced by a real-world scaffold of
  `sandermuller/boost-skills`. Matching HIGH-severity audit rule added to the
  5 package-category audit phases; matching upgrade-phase fix.
- **POSIX-shell `post-install-cmd` in all 7 stubs.** The old
  `if [ "$COMPOSER_DEV_MODE" = "1" ]; then vendor/bin/boost sync ...; fi`
  form is Windows-broken and predates boost-core's PHP script callback.
  Replaced across all 8 stubs (+ `composer-plugin`, which had none) and
  `references/composer-scripts.md` with
  `SanderMuller\BoostCore\Scripts\BoostAutoSync::runWithSummary` for both
  `post-install-cmd` and `post-update-cmd` (the latter was missing entirely).

### Added

- **`skill-bundle` is now a first-class category** (7th full category — own
  bootstrap / audit / upgrade phases). Covers distributable Composer packages
  whose product is AI agent skills: `type: library`, `sandermuller/boost-core`
  in runtime `require` (consumers need it to discover the shipped skills),
  ships `resources/boost/skills/`, no `src/` PHP. Detected by `boost-core` in
  `require` — the discriminator from `php-package`. Ships:
  - `stubs/skill-bundle/` — lean `composer.json` (boost-core in `require`;
    `laravel/pint` + `stolt/lean-package-validator` in `require-dev`; no PHP
    toolchain, no test runner — it ships pure-markdown skills) + `.lpv`.
  - `phases/{bootstrap,audit,upgrade}-skill-bundle.md`.
  - `references/detection-rules.md` row 6; `references/per-category-deps.{yml,md}`
    section; `resources/boost/skills/repo-init/SKILL.md` 6→7 category table.
  - CI: `check-layout.sh`, `check-phase-coverage.sh`, `check-stub-composer-validity.sh`
    updated for the new category.
  
### Changed

- **BREAKING — boost-family dependency remapped per category.** The boost
  umbrella was previously `sandermuller/package-boost-php` in the shared
  dev-dep list for every category. It is now assigned by category:
  
  - `php-package`, `phpstan-extension`, `rector-extension`, `composer-plugin`
    → `sandermuller/package-boost-php`
  - `laravel-package` (+ `filament-plugin`, `nova-tool`) →
    `sandermuller/package-boost-laravel`
  - `laravel-project` → `laravel/boost` only (Laravel's own AI tooling —
    handles application-level skill sync via `php artisan boost:install` /
    `boost:update`; the `bootstrap-` / `upgrade-laravel-project` sync steps
    were rewritten off boost-core's `vendor/bin/boost`).
    Applied across the 7 stub `composer.json` files, `per-category-deps.{yml,md}`,
    `shared-dev-deps.md`, and all 6 audit + 6 upgrade phases.
  
- **`composer-plugin` now gets `sandermuller/package-boost-php`.** The 0.3.0
  `shared-exclusions` entry that dropped it was removed — `composer-plugin` is
  a framework-agnostic Composer package and takes the umbrella like the other
  agnostic categories.
  
- Stub `package-boost-php` constraint bumped `^0.3.0` → `^0.4.0`; the
  Laravel-category stubs now pin `sandermuller/package-boost-laravel: ^0.4.0`.
  
## [0.4.0](https://github.com/sandermuller/repo-init/compare/0.3.1...0.4.0) - 2026-05-20

### Changed

- **Bumped `sandermuller/package-boost-php` from `^0.3.1` to `^0.4.0`** in
  repo-init's own `composer.json`. `composer.lock` now resolves
  `package-boost-php 0.4.0` + `boost-core 0.4.0` (transitive); `laravel/prompts`
  moved `v0.3.17 → v0.3.18` in the same update. Verified end-to-end:
  `composer update` clean, `BoostAutoSync` post-update callback runs without
  error. The 7 stub `composer.json` files still pin `package-boost-php ^0.3.0`
  — a separate scaffold-stub bump is tracked independently.
- **BREAKING (user-scope skill path): `~/.{agent}/skills/repo-init/` →
  `~/.{agent}/skills/sandermuller__repo-init/`.** boost-core 0.4.0 namespaces
  user-scope skill dirs by the full `vendor__package` slug (`/` replaced by
  `__`, a sequence the Composer name spec forbids — so distinct packages can
  no longer collide on a shared basename). boost-core's `UserScopeMigrator`
  runs a one-time, ownership-checked rename of the legacy dir on the first
  `composer global update` after upgrade. Project-scope `.claude/skills/<skill>/`
  paths are **unaffected** — the `__` namespacing is user-scope (`$HOME`) only.
  Migration steps in `UPGRADING.md` "0.3.x → 0.4.0".
- **User-scope path doc sweep.** Migrated every hard-coded
  `~/.{agent}/skills/repo-init/` reference to the namespaced form across
  `README.md`, `RELEASING.md`, `SECURITY.md`, `UPGRADING.md`, the `repo-init`
  skill (`resources/boost/skills/repo-init/SKILL.md`),
  `references/boost-core-user-scope.md`,
  `checklists/{self-removal,post-bootstrap-verification}.md`,
  `tests/self-removal-contract.md`, and the `bootstrap-php-package` /
  `bootstrap-laravel-package` phases. Project-scope `.claude/skills/repo-init/`
  references left untouched (those are skill-name paths, not package slugs).
- New `UPGRADING.md` "0.3.x → 0.4.0" section documenting the breaking path
  change and the auto-migration.

### Fixed

- **Stale `sandermuller/package-boost` (no `-php` suffix) refs in
  `RELEASING.md`.** Pre-release checklist + the "Coordinated bump" section now
  name `package-boost-php` and spell out the
  `composer update --with-all-dependencies` lockfile step.
- **Stale `vendor/bin/testbench package-boost:sync` in
  `checklists/self-removal.md`** project-local removal step → `vendor/bin/boost sync`
  (the artisan command was the testbench-based predecessor; `package-boost-php`
  registers no artisan command).
- **CHANGELOG hygiene.** The `[Unreleased]` block holding already-tagged 0.3.1
  content is now correctly labelled `[0.3.1]`; the version-compare link
  references at the bottom (stale since 0.2.3) are complete through 0.4.0.

## [0.3.1](https://github.com/sandermuller/repo-init/compare/0.3.0...0.3.1) - 2026-05-18

### Changed

- **README staleness sweep**: corrected post-0.3.0 counts and references.
  Phase count `15 → 20`, reference count `14 → 18`, stub-tree count `8 → 12`
  (now lists all 9 categories + shared + 2 test-framework variants).
  Skill entry-point path `.ai/skills/repo-init/SKILL.md` → canonical
  `resources/boost/skills/repo-init/SKILL.md`. Install/Update sections
  describe boost-core's global-context auto-sync (active since 0.2.0)
  instead of the removed `post-install-cmd` shell-out. `.mcp.json` flagged
  Laravel-only (composer-plugin / rector-extension / phpstan-extension
  skip it). Dropped the "v3 → v4 → v5 → v6 codex review rounds" internal
  process note from the Design section.

### Fixed

- **Stale `php artisan package-boost:sync` refs scrubbed across active docs.**
  `phases/bootstrap-laravel-project.md` step 9, `phases/upgrade-laravel-project.md`
  composer-scripts merge + post-upgrade "Run sync" section, `references/composer-scripts.md`
  `sync-ai` recipe, `checklists/post-upgrade-verification.md` smoke check —
  all swapped to `vendor/bin/boost sync`. The artisan command was from the
  predecessor `sandermuller/package-boost` (Laravel service provider);
  `package-boost-php` is framework-agnostic and registers no artisan command.
  Surfaced by real-world bootstrap dogfood. SPEC.md still references the
  old command in historical context — preserved as a planning record.
- **Audit ↔ bootstrap drift on `.mcp.json` for framework-agnostic
  categories** (composer-plugin, php-package, phpstan-extension,
  rector-extension). The shared `.mcp.json` stub ships a Laravel/testbench
  MCP server config (`vendor/bin/testbench boost:mcp`) with no equivalent
  for non-Laravel code. Fix in both directions: bootstrap phases for
  these four categories now skip `.mcp.json` when copying from
  `stubs/shared/`, and audit phases declare matching per-category
  exclusions in their MISSING-files sections. Surfaced by real-world
  audit against a tagged composer-plugin package post-0.3.0; bootstrap
  side caught by codex review during self-evaluation (without it the
  audit-only fix would have silently drifted from what bootstrap
  actually produces).
- **`boost.php` vs `boost.json` confusion in laravel-project sync docs**
  (caught by codex review). The doc claimed boost-core auto-sync fires
  on `composer install/update` "when `boost.php` is at the project root"
  — but `laravel new --boost` generates `boost.json` (for the unrelated
  `laravel/boost` package), NOT `boost.php`. `bootstrap-laravel-project.md`
  step 9 + `upgrade-laravel-project.md` "Run boost-core sync" section now
  clarify the distinction and point to `composer boost:install --no-interaction`
  as the one-time setup if auto-sync is desired.
- **`@php` prefix consistency** in `references/composer-scripts.md` +
  `phases/upgrade-laravel-project.md`: `sync-ai` script now matches the
  shipped stubs (`vendor/bin/boost sync`, no `@php` prefix). `vendor/bin/boost`
  has its own PHP shebang; `@php` is redundant.

## [0.3.0](https://github.com/sandermuller/repo-init/compare/0.2.14...0.3.0) - 2026-05-18

### Removed

- **Dropped Laravel 11 support from default constraints** (BREAKING for new
  bootstraps of Laravel-aware categories — existing repos untouched).
  Root cause: `laravel/pao 1.0.5+` declares `conflict: laravel/framework <12.0.0`,
  which broke the `prefer-lowest` CI matrix leg with `laravel: '11.*'`. Caught
  by package-boost-laravel peer on first push of a downstream Laravel package.
  Changes:
  - 4 Laravel-aware run-tests.yml stubs: `prefer-lowest` matrix leg moved from
    `{ laravel: '11.*', testbench: '9.*' }` to `{ laravel: '12.*', testbench: '10.*' }`.
  - 7 stub composer.json + repo-init own composer.json:
    `orchestra/testbench: ^9.0||^10.0||^11.0` → `^10.0||^11.0`.
  - Default `illuminate/*` constraint: `^11.0||^12.0||^13.0` → `^12.0||^13.0`.
    Updated in `references/{version-defaults,per-category-deps,canonical-repos}.md`,
    `phases/{bootstrap-laravel-package,bootstrap-filament-plugin,bootstrap-nova-tool,audit-laravel-package}.md`,
    and `resources/boost/skills/repo-init/SKILL.md`.
  - `references/version-defaults.md` PHPUnit floor: `^11.0||^12.0` → `^12.0` (matches Laravel 12's shipped phpunit).
  - Existing Laravel 11 repos audited by repo-init are NOT flagged — audit
    doesn't second-guess the range (per per-category-deps.md). Only NEW
    bootstraps get the bumped default.
  
### Fixed

- **`.gitattributes` managed block stubs missing `.ai/ export-ignore`** (codex
  review surface via package-boost-laravel peer): added `.ai/ export-ignore`
  to `stubs/{shared,laravel-package,laravel-package-spatie,filament-plugin,nova-tool}/_gitattributes`
  inside the `# >>> package-boost (managed) >>>` block, right after
  `.agents/ export-ignore` (alphabetical). Without this, `boost sync`-populated
  dev skills under `.ai/` leak into the published Composer archive
  (per `references/gitattributes-managed-block.md` line 11, the reference
  already documented `.ai/` as part of the canonical block — stubs had drifted).
  Matching audit rule added across all 5 audit phases; upgrade fix added
  to all 5 upgrade phases (insert `.ai/ export-ignore` after `.agents/` line).
- **CI workflow stub path-filter gaps** (codex review surface):
  - `stubs/shared/.github/workflows/phpstan.yml`: added `composer.json` +
    `composer.lock` to `push.paths` and `pull_request.paths`. Dep bumps
    (PHPStan extension updates, framework version changes, autoloaded files)
    no longer slip past static analysis without triggering a run.
  - `stubs/{laravel-package,laravel-package-spatie,filament-plugin,nova-tool}/.github/workflows/run-tests.yml`:
    added `testbench.yaml` + `workbench/**` to both path blocks. A typo in
    testbench.yaml can no longer merge silently without a test run.
    `laravel-project` left as-is (apps don't ship testbench.yaml/workbench).
  
### Added

- **`composer-plugin` is now a first-class category** (6 total). Previously
  flagged out-of-scope per `references/detection-rules.md` with a "run
  audit-php-package.md manually" workaround. Now ships:
  
  - Decision-table row in `references/detection-rules.md`: `type: composer-plugin` → `composer-plugin`.
  - Sub-flags: `command-provider` (plugin implements `Capable` + `CommandProvider`),
    `event-subscriber` (`EventSubscriberInterface`), `boost-skill-provider`
    (`resources/boost/skills/` present), `runtime-api`
    (`composer-runtime-api` in require).
  - `stubs/composer-plugin/`: composer.json (type: composer-plugin,
    composer-plugin-api ^2.6 in require, composer/composer ^2.6 in
    require-dev, extra.class, self-allow in config.allow-plugins) + four
    `src/Plugin.{none,command-provider,event-subscriber,both}.php`
    variants resolved per `plugin-shape` knob + `src/CommandProvider.php`
    (copied only for command-provider/both shapes). Deterministic file
    selection (no post-copy patching). Coordinated with `sandermuller/repo-new`'s
    wizard implementation.
  - `phases/bootstrap-composer-plugin.md`: greenfield wizard with
    `plugin-shape` knob (command-provider / event-subscriber / both / none).
  - `phases/audit-composer-plugin.md`: read-only category audit. Flags
    missing `composer-plugin-api`, missing `extra.class`, `extra.class`
    pointing at nonexistent class, `composer/composer` in `require`
    instead of `require-dev`, command-provider commands extending wrong
    parent (Symfony Command instead of Composer BaseCommand — the
    BaseCommandAdapter pattern from `sandermuller/boost-core` is cited
    as reference), self-allow missing from `config.allow-plugins`.
  - `phases/upgrade-composer-plugin.md`: matching fixes.
  - `references/per-category-deps.{md,yml}`: composer-plugin section with
    shared-exclusions (drops `orchestra/testbench` and
    `sandermuller/package-boost`).
  - `resources/boost/skills/repo-init/SKILL.md`: 5→6 category table +
    composer-plugin sub-flag notes.
  - `references/detection-rules.md`: removed `composer-plugin` from
    "Out-of-scope `type:` values".
  
- **Audit verification protocol** for the MISSING dev-deps check.
  `references/shared-dev-deps.md` gains a MANDATORY protocol section
  requiring every bullet to get an explicit PRESENT/MISSING verdict
  (not a skim). Real audits had missed `laravel/pao` because the agent
  read the structure and assumed compliance. Each `## MISSING dev deps`
  section in all 6 audit phases now cites the protocol upfront.
  
- **CI path-filter audit/upgrade rule** across audit/upgrade phases.
  Audit flags `phpstan.yml` missing `composer.json`/`composer.lock` in path
  filters (all 5 categories). Audit also flags `run-tests.yml` missing
  `testbench.yaml`/`workbench/**` (laravel-package only — covers the
  spatie/filament/nova fall-through too). Upgrade fixes insert the missing
  lines under matching indentation.
  
- **PHPUnit cache audit/upgrade rule** across all 5 categories (`php-package`,
  `laravel-package`, `laravel-project`, `phpstan-extension`, `rector-extension`).
  New `references/phpunit-config.md` defines the canonical `phpunit.xml`
  cache shape: `cacheDirectory=".cache/phpunit"` (so all tool caches live
  under `.cache/`, single `.gitignore` entry). Audit flags `.phpunit.cache/`
  at repo root, missing/wrong `cacheDirectory` attribute, and committed
  `.phpunit.cache`. Upgrade fixes `cacheDirectory`, removes the leaked dir,
  and `git rm -r --cached` if previously committed.
  
### Changed

- **Bumped `sandermuller/package-boost-php` from `^0.2.0` to `^0.3.0`**
  in repo-init's own composer.json + all 7 stub composer.jsons. Pulls
  `sandermuller/boost-core: ^0.3.1` transitively, which ships
  `SanderMuller\BoostCore\Scripts\BoostAutoSync::run` — the Composer
  script callback that replaces shell-out invocations in
  `post-install-cmd` / `post-update-cmd`. Verified end-to-end:
  `composer update` clean, script callback runs without error,
  boost-core 0.3.1 + package-boost-php 0.3.0 both installed.
- **Stubs migrated from `sandermuller/package-boost: ^0.15` to
  `sandermuller/package-boost-php: ^0.3.0`** (rolled up the prior
  `^0.2.0` migration into the same bump). All 7 stub composer.json files
  (`php-package`, `laravel-package`, `laravel-package-spatie`, `filament-plugin`,
  `nova-tool`, `rector-extension`, `phpstan-extension`) plus `references/shared-dev-deps.md`,
  `references/per-category-deps.yml`, and all 6 audit + 4 upgrade phase bullets
  renamed. `package-boost` (no -php suffix) was the testbench-based predecessor;
  `package-boost-php` is the new umbrella that depends on boost-core and ships
  the standalone `vendor/bin/boost` binary. **Without this**, scaffolded
  targets would NOT have boost-core in their tree, and downstream tooling
  (e.g. `sandermuller/repo-new`'s wizard) couldn't swap from
  `vendor/bin/testbench package-boost:sync` to `vendor/bin/boost sync` —
  the new bin didn't exist in fresh scaffolds. Caught by repo-new peer
  during composer-plugin integration coordination. Bug was present in
  repo-init 0.2.0+ stubs; only repo-init's own composer.json got the
  migration earlier this session.
- **Stubs composer scripts swap `vendor/bin/testbench package-boost:sync` →
  `vendor/bin/boost sync`** for both `post-install-cmd` and `sync-ai`
  entries across all 7 stub composer.json files. Other testbench commands
  (`testbench package:purge-skeleton`, `package:discover`, `serve`,
  `workbench:build`) are unchanged — those are legit testbench-runtime
  invocations, not AI sync.
- **Switched from direct `sandermuller/boost-core` require to transitive via
  `sandermuller/package-boost-php: ^0.2.0`.** boost-core 0.2.0 ships
  global-context auto-sync (POST_AUTOLOAD_DUMP under `composer global` writes
  to `~/.{agent}/skills/{package}/`), `BOOST_SKIP_GITIGNORE=1` env opt-out,
  and `BaseCommandAdapter` restoring the `composer boost:*` plugin path.
  Removed repo-init's own `post-install-cmd` / `post-update-cmd` scripts —
  end-user propagation is handled by boost-core's plugin; dogfooders run
  `vendor/bin/boost sync --scope=user` manually.
- **Skill moved to canonical package location**: `.ai/skills/repo-init/SKILL.md`
  → `resources/boost/skills/repo-init/SKILL.md`. `resources/boost/skills/`
  is what boost-core's `VendorScanner` reads; `.ai/skills/` is for
  repo-local dev convention skills only.
- **SKILL.md pre-flight step 3** updated: boost-core 0.2.0 auto-syncs on
  `composer global require` / `composer global update`. The manual
  `vendor/bin/boost sync --scope=user` is now a fallback, not the primary
  path. "Updating repo-init" section updated similarly.

## [0.2.14](https://github.com/sandermuller/repo-init/compare/0.2.13...0.2.14) - 2026-05-17

### Changed

- **`--scope=user` shipped — repo-init now uses boost-core's binary.**
  The deferred feature (was Open Question #3) landed in
  [`sandermuller/boost-core` commit `bebd046b`](https://github.com/SanderMuller/boost-core/commit/bebd046bbcc14d8ca3f7184b911d467b04bc27bb)
  as `vendor/bin/boost sync --scope=user`. New
  `references/boost-core-user-scope.md` documents how repo-init uses it
  (replaces the old `package-boost-user-scope.md` contract file).
  `bin/post-install-sync.php` now invokes `vendor/bin/boost sync --scope=user`
  instead of the never-shipped `vendor/bin/testbench package-boost:sync --scope=user`.
- Bulk updates across `README.md`, `SPEC.md`, `tests/self-removal-contract.md`,
  and `.ai/skills/repo-init/SKILL.md` reflect the boost-core attribution.

### Added

- **README badge audit rule** in all 4 audit phase files (HIGH severity).
  Surfaced via a 20-repo survey: 9/20 SanderMuller PHP repos ship a bare
  README with no badges at all. Canonical set required: Packagist version,
  run-tests CI status, Total Downloads, License (each on its own line,
  shields.io with `?style=flat-square`). Extra badges (PHPStan, Codecov,
  Laravel Compatibility) are EXTRA-info — never flagged.
- **phpstan-extension / rector-extension audit phases** get a LOW-severity
  bullet recommending a `phpstan.yml` workflow badge alongside `run-tests.yml`.

## [0.2.13](https://github.com/sandermuller/repo-init/compare/0.2.12...0.2.13) - 2026-05-17

### Fixed

- **`stubs/php-package/.lpv`**: line 13 was a duplicate of line 12
  (`phpunit.xml export-ignore` listed twice). Surfaced via php-x402 upgrade
  dogfood where the sub-agent had to hand-write `.lpv` instead of copying
  the stub. Lean-package-validator would warn on the duplicate.

## [0.2.12](https://github.com/sandermuller/repo-init/compare/0.2.11...0.2.12) - 2026-05-17

Surfaced via an audit pass over 9 SanderMuller PHP repos against the
canonical baseline. Two spec bugs + three audit gaps fixed; the same
audit now flags every drift correctly.

### Fixed

- **audit-laravel-package.md L114** + **audit-php-package.md L81**:
  phpunit.xml/.dist wording was self-contradictory (text said "prefer
  phpunit.xml" while flagging `phpunit.xml`). After 0.2.4 the canonical
  baseline ships `phpunit.xml` (no `.dist`); the rule now correctly flags
  `phpunit.xml.dist`-committed targets and suggests rename. Mirror fix
  in audit-phpstan-extension.md + audit-rector-extension.md.

### Added

- **audit-laravel-package.md category-mandatory list**: `laravel/boost`
  added (was added to per-category-deps.yml in 0.2.5 but audit doc never
  updated). Recurs in 6/6 audited laravel-packages.
- **`.gitattributes` package-boost managed block** is now a HIGH-severity
  NON-CANONICAL flag across all 4 audit phases (was soft mention). 5 of
  9 audited repos missing entirely; without the block, `composer archive`
  ships `.cache/`, `.claude/`, workbench/, AGENTS.md into the published
  tarball.
- **`.lpv` ↔ `validate-gitattributes` cross-script check** in
  audit-laravel-package.md: if `.lpv` is present, composer scripts must
  include `validate-gitattributes`. Caught by laravel-x402 in the audit.
- **detection-rules.md out-of-scope section**: documents `composer-plugin`
  (boost-core in the audit), `metapackage`, `drupal-*`/`wordpress-*`/
  `magento-*` `type:` values. Audit now stops cleanly with "category out
  of scope" instead of trying to fit them into the five-category model.

## [0.2.11](https://github.com/sandermuller/repo-init/compare/0.2.10...0.2.11) - 2026-05-17

### Fixed

- **sander-variant ServiceProvider stub missing `#[Override]`**: same N2c
  miss as 0.2.10's spatie + workbench fix.
  `stubs/laravel-package/src/__PACKAGE_STUDLY__ServiceProvider.php`
  `register()` now ships with `use Override; #[Override]` so
  `rector --dry-run` exits 0 on fresh `--variant=sander` scaffolds. nova-tool
  and filament-plugin SP stubs intentionally unchanged: their `boot()` /
  custom-signature `register()` aren't overrides of the parent ServiceProvider.

## [0.2.10](https://github.com/sandermuller/repo-init/compare/0.2.9...0.2.10) - 2026-05-17

### Fixed

Three follow-ups from peer's strict-verify dogfood of 0.2.9:

- **N1 import order in laravel-flavor rector.php**: 0.2.9 inserted
  `use RectorPest\Set\PestSetList;` BEFORE `use RectorLaravel\Set\LaravelSetList;`.
  Pint's `ordered_imports` requires alphabetical (`RectorLaravel` before
  `RectorPest`). Swapped in 4 laravel-flavor stubs.
- **N2b spatie ServiceProvider `#[\Override]` FQN form**: 0.2.9 added the
  attribute as inline FQN. Rector's `AddOverrideAttributeToOverriddenMethodsRector`
  rewrites this to `use Override; #[Override]`. Updated stub to ship the
  imported form directly.
- **N2c workbench WorkbenchServiceProvider missing `#[Override]`**: same
  rector rule fires on `register()`. Added `use Override; #[Override]` to
  4 workbench SP stubs. `boot()` does NOT get the attribute (parent
  `Illuminate\Support\ServiceProvider::boot()` doesn't exist; `#[Override]`
  on a non-overriding method is a compile error).

Strategy going forward: always import, never inline FQN. `pint --test` +
`rector --dry-run` now exit 0 on a fresh scaffold.

## [0.2.9](https://github.com/sandermuller/repo-init/compare/0.2.8...0.2.9) - 2026-05-17

### Fixed

- **N1**: rector.php stubs (7 categories) now `use RectorPest\Set\PestSetList;`
  plus short-form refs (`PestSetList::class`, `PestSetList::PEST_CODE_QUALITY`)
  instead of inline FQN. Pint's `fully_qualified_strict_types` was rewriting
  the FQN to the import on every run, so `pint --test` flagged the stub
  state as dirty out of the box. Class autoload still gated by
  `class_exists(PestSetList::class) ? [...] : []` — the array only
  evaluates when class is present.
- **N2**: `stubs/laravel-package-spatie/src/__PACKAGE_STUDLY__ServiceProvider.php`
  now declares `#[\Override]` on `configurePackage()`. Without it,
  `rector --dry-run` flagged `AddOverrideAttributeToOverriddenMethodsRector`
  on a fresh scaffold (1 file would change).
- **N3**: `checklists/post-bootstrap-verification.md` no longer requires
  `.ai/` and `.codex/` directories in target — `package-boost:sync`
  doesn't generate either. Correct expected set is
  `.claude/.agents/.cursor/.junie/.kiro/` + `AGENTS.md/CLAUDE.md/GEMINI.md`.

### Added

- `qa-check` composer script in 7 stubs — no-mutate verification gate
  for CI / pre-PR. Runs `rector process --dry-run`, `pint --test`,
  `@phpstan-simplified`, `@test`. Complements existing `qa` which is
  mutating (`rector process` + `pint`) and meant for local fix-up.

## [0.2.8](https://github.com/sandermuller/repo-init/compare/0.2.7...0.2.8) - 2026-05-17

### Changed

- **Phase 5 precondition gaps closed.** `phases/bootstrap-laravel-package.md`
  step 5 now checks that pest deps are absent from `composer.json` when
  test-framework=phpunit (and vice versa); that `config.allow-plugins`
  doesn't carry stale `pestphp/pest-plugin` on phpunit scaffolds; that
  test files don't use pest syntax (`grep -rE '^(test|it)\(|^expect\('`)
  on phpunit scaffolds. Without these, scaffolder bugs could produce a
  "phase 5 no-op" verdict on a broken target.
- **Phase 9 precondition tightened.** Now requires both the repo-init
  skill check AND `.claude/`/`AGENTS.md` presence in target (from
  `package-boost:sync`). When only the skill check passes, `sync` is
  mandatory regardless of repo-init install scope. Fixes the case where
  `composer install --no-scripts` left target without AI tooling.

### Audit nudge for users with pre-0.2.5 scaffolds

If your scaffold was produced before 0.2.5, it may be missing
`laravel/boost` in `require-dev` and have stale pest/phpunit drift.
Run `phases/audit-laravel-package.md` against the target to detect.
Symptoms: `package-boost:sync` fatals with
`Class "Laravel\Boost\BoostServiceProvider" not found`; both pest+phpunit
deps installed; `tests/Pest.php` present despite `--test-framework=phpunit`.

## [0.2.7](https://github.com/sandermuller/repo-init/compare/0.2.6...0.2.7) - 2026-05-17

### Fixed

- `stubs/{laravel-package, laravel-package-spatie, filament-plugin, nova-tool}/rector.php` — `withSets([...])` block mixed `LaravelSetList`
  and `PestSetList` entries; earlier conditional-wrap missed this 7-entry
  variant. Now: `array_merge([laravel-sets], class_exists(PestSetList) ? [pest-sets] : [])` so phpunit-only scaffolds don't fatal on
  `Class "PestSetList" not found`.

## [0.2.6](https://github.com/sandermuller/repo-init/compare/0.2.5...0.2.6) - 2026-05-17

### Fixed

- `__TEST_RUNNER__` + `__TEST_COVERAGE_FLAG__` placeholders added to 5
  stub `composer.json` scripts (`laravel-package`,
  `laravel-package-spatie`, `filament-plugin`, `nova-tool`, `php-package`).
  Previously hardcoded `vendor/bin/pest` or `vendor/bin/phpunit`, so the
  chosen `--test-framework` was only half-applied. `phpstan-extension` +
  `rector-extension` remain phpunit-hardcoded by spec.

## [0.2.5](https://github.com/sandermuller/repo-init/compare/0.2.4...0.2.5) - 2026-05-17

### Fixed

- **Add `laravel/boost` to laravel-package + laravel-package-spatie +
  filament-plugin + nova-tool require-dev**. All four categories' stub
  `testbench.yaml` lists `Laravel\Boost\BoostServiceProvider` as a provider,
  so `package-boost:sync` (which boots testbench) fatals with
  `Class "Laravel\Boost\BoostServiceProvider" not found` if Boost isn't in
  require-dev. Discovered when a real user scaffolded a laravel-package
  interactively and hit the fatal at sync time. Updated both
  `per-category-deps.yml` and the per-category stub `composer.json` so
  fresh scaffolds + audits both surface it.

## [0.2.4](https://github.com/sandermuller/repo-init/compare/0.2.3...0.2.4) - 2026-05-17

Critical packaging fix plus the round-3/4 dogfood-surfaced parity fixes.

### Fixed

- **Source archive stripped its own stubs**: `stubs/*/.gitattributes` files
  are templates for SCAFFOLDED projects, but git also honored them when
  building the Packagist tarball — removing every dotfile and managed-block
  entry they listed (`.editorconfig`, `.gitignore`, `.mcp.json`,
  `.github/workflows/*`, `rector.php`, `phpstan.neon.dist`, `phpunit.xml`,
  `testbench.yaml`, `workbench/`, etc.). Renamed all 5 stub `.gitattributes`
  → `_gitattributes`; companion `repo-new` 0.2+ release renames back to
  `.gitattributes` on scaffold-time copy.
- **PSR-4 double-trailing-backslash** in 7 stub `composer.json` (`\\\\` → `\\`).
- **`phpunit.xml.dist` → `phpunit.xml`** (file rename + 30 ref updates across
  workflows, gitattributes, .lpv, docs).
- **Test-framework conditional stubs**: `tests/Pest.php` moved to new
  `stubs/test-framework-pest/`; phpunit-only packages no longer ship the
  Pest bootstrap. Added `stubs/test-framework-{pest,phpunit}/tests/Unit/ExampleTest.php`
  so `composer test` passes on fresh scaffold.
- **rector.php in 8 stubs**: dropped `containerCacheDirectory` (path doesn't
  exist pre-run); `PestSetList` now wrapped in `class_exists()` so
  phpunit-only categories don't crash.
- **phpstan.neon.dist in 8 stubs**: ignore `method.internalClass` in
  `tests/*` with `reportUnmatched: false` (Pest's `expect()` API is
  `@internal` but the intended public surface for tests).
- **rector-extension stub**: stripped pest deps + allow-plugin; added
  `phpunit/phpunit ^11.0||^12.0`; switched test scripts to `vendor/bin/phpunit`.

### Added

- `stubs/shared/{README,LICENSE,CHANGELOG,SECURITY}.md` baseline meta files
  with placeholder substitution.
- `stubs/laravel-project/.github/workflows/run-tests.yml` (PHP-only matrix).

## [0.2.3](https://github.com/sandermuller/repo-init/compare/0.2.2...0.2.3) - 2026-05-17

Dogfooded via `sandermuller/repo-new` CLI scaffolding both a fictional `php-package` AND `laravel-project`. Two real data bugs surfaced in `per-category-deps.yml`:

### Fixed

- **`pestphp/pest-plugin-laravel` constraint** bumped to `^4.1` (only ^4.1+ supports Laravel 13). Previously unconstrained → resolved to old versions incompatible with Laravel 13's `^13.x` framework.
- **`laravel-project` mandatory `require-dev` documentation** explicitly notes that CLI implementations MUST filter or move packages Laravel already shipped. Laravel 13+ ships `laravel/tinker` in `require` historically (was `require-dev`); a blanket `composer require --dev` errors with "currently present in the require key". The fix is two-step: `composer remove --no-update <pkg>` then `composer require --dev <list>` so packages end up in the right scope. Documented inline in per-category-deps.yml.

## [0.2.2](https://github.com/sandermuller/repo-init/compare/0.2.1...0.2.2) - 2026-05-17

### Fixed

- **`run-tests.yml` watches the right PHPUnit config file.** All 7 category stubs (`stubs/<cat>/.github/workflows/run-tests.yml`) had path filter watching `phpunit.xml`, but scaffold ships `phpunit.xml`. Result: PHPUnit config changes in generated repos wouldn't trigger CI. Fixed across `php-package`, `laravel-package`, `laravel-package-spatie`, `phpstan-extension`, `rector-extension`, `filament-plugin`, `nova-tool`. Surfaced by codex post-fix review of 0.2.1.

## [0.2.1](https://github.com/sandermuller/repo-init/compare/0.2.0...0.2.1) - 2026-05-17

Dogfood-surfaced bug fixes from scaffolding sandermuller/repo-new via the agent path.

### Fixed

- **`stubs/shared/.gitattributes` slimmed to validator-passing set.** The previous shipped file listed entries for files that don't always exist post-scaffold (e.g. `.ai/`, `.cursorrules`, `.windsurfrules`, `testbench.yaml`, `workbench/`, `phpunit.xml`, `CHANGELOG.md`). `stolt/lean-package-validator` inspects the working tree and flagged the mismatch as invalid. Slimmed to the validator-approved set: only files that always exist after scaffold + `package-boost:sync`. Category-specific extras (`testbench.yaml`, `workbench/`) moved to per-category `.gitattributes` overrides for `laravel-package`, `laravel-package-spatie`, `filament-plugin`, `nova-tool`.
- **Idempotency precondition wording for renamed-on-substitution stubs.** `bootstrap-php-package.md` step 3 + `bootstrap-laravel-package.md` step 4 now explicitly tell the agent to derive the SUBSTITUTED target filename FIRST (e.g. `src/RepoNew.php`) before checking existence, not check the literal stub filename (e.g. `src/__PACKAGE_STUDLY__.php`). Without this clarification, re-runs would re-copy + re-substitute renamed stubs incorrectly.

### Why these bugs existed

Both surfaced during the dogfood scaffold of `sandermuller/repo-new` (a future package whose CLI is designed in `specs/repo-new-cli.md`). The validator bug existed because the shipped `.gitattributes` was max-everything (covering all categories' file sets). The idempotency wording bug was a subtle slip in the v0.2 rework — the spec was correct in intent but the implementation hint was missing.

## [0.2.0](https://github.com/sandermuller/repo-init/compare/0.1.0...0.2.0) - 2026-05-17

Bootstrap phase idempotency rework. Enables forthcoming `sandermuller/repo-new` CLI to do mechanical scaffolding without conflicting with the agent path.

### Added

- **RQ41 in SPEC.md** documenting the bootstrap-phase idempotency contract.
- `**Idempotent.**` header banner on every `phases/bootstrap-<category>.md`.
- `**Skip if:** <precondition>` block on each mutating step (steps 3-9 in laravel-package, equivalent in other categories). Read-only steps (pre-flight, verification, print) always run.
- `## Idempotency invariants (RQ41 contract)` section at the bottom of every bootstrap phase file documenting the per-step skip preconditions for review.
- `check-bootstrap-idempotency.sh` CI script asserting every phase file has the required structure.

### Changed

- **All 5 `bootstrap-<category>.md` phase files** rewritten with idempotency guards. Functional behaviour unchanged for first-time runs; second-runs (and CLI-then-agent runs) are now no-ops.
- Open Q #1 (`--ai` flag on `laravel new`) resolved to use `--boost` (the actual Laravel installer flag). `bootstrap-laravel-project.md` + related docs updated.

### Why

`sandermuller/repo-new` CLI (separate package, in design at `specs/repo-new-cli.md`) does mechanical scaffolding for new repos — composer init, stub copy, composer require, etc. After CLI scaffolding, the user asks the agent to "finish" the bootstrap. Without idempotency, the agent re-reading the bootstrap phase file would re-do work the CLI already did — double-installs, redundant stub copies, lockfile thrash. Idempotency makes the agent path a no-op when CLI ran first, AND makes manual mid-run aborts safe to retry.

### Compatibility

- Phase file structure is backwards-compatible: a fresh repo run (no prior state) follows the same step list as before. Skip preconditions just add up-front guards that NEVER fire on fresh runs.
- repo-init `^0.1` consumers can upgrade to `0.2` with no migration. Their existing repos are unaffected (audit/upgrade phase files unchanged).

## [0.1.0](https://github.com/sandermuller/repo-init/releases/tag/0.1.0) - 2026-05-17

Initial release. Global-install model (`composer global require sandermuller/repo-init`).

### Added

- **Skill** — `.ai/skills/repo-init/SKILL.md` single entry point. Routes the agent through 3 steps: decide intent (bootstrap/audit/upgrade), decide category (5 options), open the matching phase file.
- **5 categories supported**: `laravel-project`, `laravel-package` (sander-style + spatie-style variants), `php-package`, `phpstan-extension`, `rector-extension`.
- **15 phase playbooks** under `phases/` — one per (category × mode), each self-contained.
- **14 reference docs** under `references/` covering detection rules, dep lists (md + machine-readable yml parallel), composer scripts, phpstan/rector configs, canonical reference repos, version defaults, pest-vs-phpunit, gitattributes managed-block contract, upgrade merge modes, composer failure modes, placeholder transforms.
- **5 checklists** under `checklists/` — preflight, per-category-never-touch, post-bootstrap-verification, post-upgrade-verification, self-removal.
- **6 stub trees** under `stubs/` — shared + 5 categories. Stubs use literal `__PLACEHOLDER__` strings the agent finds-and-replaces per `references/placeholder-rules.md`.
- **Composer scripts** in package's own composer.json: `post-install-cmd` and `post-update-cmd` auto-sync the skill into `~/.claude/skills/` via `package-boost:sync --scope=user`.

### Architecture decisions

- **Zero PHP code in the package.** No `src/`, no artisan, no Symfony Console. The agent does the work; the package is the playbook.
- **Global install by default** (matches `composer global require laravel/installer`). Project-local install kept as escape hatch.
- **Stays-installed-until-done** — no per-target install or self-removal. Repo-init lives globally; targets stay clean.
- **No state files written to targets.** Findings are conversation-scoped.

### Dependencies

- Requires `sandermuller/package-boost: ^0.15` (for skill propagation).
- Requires `orchestra/testbench: ^9.0||^10.0||^11.0` (to invoke `package-boost:sync` outside a Laravel app).

### Known blockers (resolved before release)

- `sandermuller/package-boost` must ship the `--scope=user` sync feature (Open Question #3 in SPEC.md). Tracking this as a pre-release dependency.

### Spec

- 40 Resolved Questions documenting every architectural decision + rationale.
- 4 Open Questions remaining: `--ai` flag verification on Laravel installer; package-boost user-scope sync feature; skill-copy-not-symlink behavior verification.
- Independently reviewed via codex in 3 rounds (v3 → v4 → v5 → v6). All findings addressed.
