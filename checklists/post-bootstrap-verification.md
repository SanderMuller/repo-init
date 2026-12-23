# Post-bootstrap verification

Run after every bootstrap phase. If anything is red, stop and report to the user before printing the "next steps" prompt.

## Category note — `skill-bundle`

`skill-bundle` ships pure-markdown skills and no PHP source, so several checks below — written for code-bearing categories — do NOT apply and would false-fail. For a `skill-bundle` target, **skip**:

- **File presence**: `.mcp.json`, `phpstan-baseline.neon`, `phpstan.neon.dist`, `phpstan.php`, `rector.php`, `phpunit.xml` / `tests/Pest.php`, `run-tests.yml`, and the `phpstan.yml` / `rector-check.yml` workflows are NOT expected (only `pint-check.yml` + `zizmor.yml` + `update-changelog.yml` ship).
- **Tooling smoke tests**: only `vendor/bin/pint --test` applies — there is no phpstan / rector / pest.
- **Larastan vs phpstan**: neither is installed — skip the section entirely.

Still applies to `skill-bundle`: Composer integrity (it is a library — lockfile gitignored), the lean meta files (`README.md`, `LICENSE`, `CHANGELOG.md`, `SECURITY.md`, `.editorconfig`, `.gitattributes`, `.gitignore`, `pint.json`, `.github/dependabot.yml`), placeholder substitution, the `resources/boost/skills/` tree, AI tooling sync, and Git state.

## Composer integrity

- [ ] `composer validate` returns 0.
- [ ] `composer install` ran cleanly (vendor/ populated, composer.lock generated).
- [ ] `composer.lock` exists. For `php-package`, `phpstan-extension`, `rector-extension`, `laravel-package`, `composer-plugin`, `skill-bundle` — composer.lock should NOT be committed (the .gitignore excludes it). Verify:

  ```bash
  git check-ignore composer.lock && echo "OK: gitignored" || echo "FAIL: lockfile not ignored"
  ```

  For `laravel-project`: composer.lock IS committed (Laravel convention). Skip this check.

## File presence

- [ ] All shared stubs present: `.editorconfig`, `.gitattributes`, `.gitignore`, `.config/boost.php` (`laravel-project` gets its own stub, read by `sandermuller/project-boost-laravel`; the shared one is for the other categories), `.mcp.json` (`laravel-package` and `laravel-project` only), `pint.json`, `phpstan-baseline.neon`, `phpunit.xml` OR `tests/Pest.php` (per test-framework).
  - Boost config layout: a greenfield bootstrap produces `.config/boost.php` (canonical). If the target already had a **legacy root `boost.php`**, bootstrap deliberately left it in place (it does not copy a second config — two configs is a hard error). That is NOT a bootstrap failure — it's drift: do NOT add `.config/boost.php` alongside it. Route the user to `upgrade-<category>.md` to MIGRATE (move, not copy). Never both present.
- [ ] The boost config (`.config/boost.php`, or a kept legacy root `boost.php`) declares the canonical remote skills (`$REPO_INIT_HOME/references/remote-skills.md`), and the first sync wrote `.claude/skills/security-audit/SKILL.md` — unless `withExcludedSkills()` opts out of it.
- [ ] Baseline OSS meta files present: `README.md`, `LICENSE`, `CHANGELOG.md`, `SECURITY.md`. Missing any of these is a stop condition, except `LICENSE` on a `laravel-project`: an application needs no `LICENSE`, and its `composer.json` `license` must be `"proprietary"` instead. A proprietary licence file is allowed there; an open-source one (MIT, for example) is not. README content follows the `readme` skill from `sandermuller/package-boost`; `CHANGELOG.md` uses Keep a Changelog format with an `## [Unreleased]` section seeded but otherwise empty.
- [ ] `.github/dependabot.yml`, `.github/zizmor.yml` (rule config), and all 5 shared workflows (`phpstan.yml`, `pint-check.yml`, `rector-check.yml`, `zizmor.yml`, `update-changelog.yml`) present, with `.github/scripts/prepend-changelog.sh`.
- [ ] Category-specific `.github/workflows/run-tests.yml` present.
- [ ] Every action is pinned to a full commit SHA: the command in `$REPO_INIT_HOME/references/version-defaults.md` "GitHub Actions pins" prints nothing.
- [ ] `.github/dependabot.yml` has an entry with `cooldown.default-days: 7` for every ecosystem the repo uses: Composer, GitHub Actions, and `npm` for each directory with a `package.json` that has dependencies (`$REPO_INIT_HOME/references/dependabot.md`).
- [ ] Every package source in `composer.json` or `package.json` other than Packagist or npm has a `registries` entry in `.github/dependabot.yml` (for `nova-tool`: `nova`).
- [ ] When the repo is already on GitHub: Dependabot alerts and security updates are on. Otherwise the "next steps" prompt names them.
- [ ] `composer.json` present with substituted placeholders (no `__VENDOR__` / `__PACKAGE__` strings left).
- [ ] `phpstan.neon.dist` + `phpstan.php` + `rector.php` present.
- [ ] `laravel-project` only: `config/richter.php` present, and `.mcp.json` has a `richter` server.

## Placeholder substitution

Grep for unsubstituted placeholders:

```bash
grep -r '__VENDOR__\|__PACKAGE__\|__NAMESPACE__\|__AUTHOR_\|__PHP_VERSION\|__LARAVEL_VERSIONS__\|__DESCRIPTION__\|__SKILL_TAGS__' . --include='*.json' --include='*.php' --include='*.md' --include='*.neon' --include='*.yml' 2>/dev/null
```

- [ ] No hits. If hits, the agent missed a substitution; revisit step 3 of the bootstrap phase.

## Tooling smoke tests

- [ ] `vendor/bin/pint --test` runs (may report formatting drift on the stubs — that's fine for first run, just confirms pint is callable).
- [ ] `vendor/bin/phpstan analyse --no-progress --memory-limit=2G` runs (may have errors on empty src/; that's fine, we just confirm phpstan is callable).
- [ ] `vendor/bin/rector process --dry-run` runs (may report 0 changes on empty src/; confirms rector is callable).
- [ ] For `test-framework=pest`: `vendor/bin/pest --version` returns a Pest 5 version, and `composer.json` `require.php` is `^8.4` or higher.
- [ ] For `test-framework=pest`: `tests/Pest.php` contains `pest()->tia()->locally();`, and no composer script or CI step passes `--tia`.
- [ ] For `test-framework=pest`: run the suite AFTER the initial commit. Tia needs a git repository with at least one commit; in a repo with none, `vendor/bin/pest` aborts with `Tia mode requires at least one commit.` (verified against Pest 5.3.7). Use `vendor/bin/pest --no-tia` if the suite must run before the first commit.
- [ ] For `test-framework=pest`: `require-dev` has `pestphp/pest-plugin-rector`, `pestphp/pest-plugin-phpstan`, and `pestphp/pest-plugin-agent` — and NO `mrpunyapal/rector-pest`.
- [ ] `rector.php` returns `Preset::package()` (`Preset::app()` for `laravel-project`) and imports no set list. The exception is `laravel-project`: it imports `FluentValidationSetList` for `RULE_SET`, `SCHEMA` and `VALIDATED_INPUT`. With `test-framework=pest`, the preset adds `PestSetList::CODING_STYLE` because `pestphp/pest-plugin-rector` is installed.
- [ ] For `test-framework=phpunit`: `vendor/bin/phpunit --version` returns a PHPUnit 11+ version.

## AI tooling sync

- [ ] `vendor/bin/testbench package-boost:sync` ran cleanly (post-autoload-dump hook fires automatically OR run manually if scaffolder used `--no-scripts`).
- [ ] Sync output present in repo root: `.claude/`, `.agents/`, `.cursor/`, `.junie/`, `.kiro/` directories AND meta files `AGENTS.md`, `CLAUDE.md`, `GEMINI.md`. (`.ai/` and `.codex/` are NOT generated by current `package-boost:sync` — don't expect them.) Missing the listed five + three → sync didn't run.
- [ ] If repo-init is project-local (escape hatch, rare): `.claude/skills/repo-init/SKILL.md` exists in cwd. Otherwise verify `~/.claude/skills/repo-init-user/SKILL.md` (boost-core 1.13+) or `~/.claude/skills/sandermuller__repo-init/SKILL.md` (older boost-core) exists (global).

## Larastan vs phpstan exclusivity

```bash
composer show --direct | grep -E '^(larastan/larastan|calebdw/phpstan-laravel|phpstan/phpstan) '
```

- [ ] Laravel categories: only `larastan/larastan` or `calebdw/phpstan-laravel` listed, not both (and NOT bare `phpstan/phpstan`).
- [ ] Framework-agnostic categories: none of the three listed, because `sandermuller/phpstan-preset` brings `phpstan/phpstan`. `phpstan-extension` lists `phpstan/phpstan` (in `require`). A Laravel-aware `phpstan-extension` lists `phpstan/phpstan` (in `require`) and one of the two Laravel packages.
- [ ] Any other combination: violation of `references/phpstan-config.md` §exclusivity. Remove the wrong one: `composer remove --dev <wrong-one>`.

## Git state

- [ ] `git status` reports a working tree of fresh untracked files (expected — they're not yet committed).
- [ ] No errors during the bootstrap that left files in inconsistent state.
- [ ] (Optional) Suggest the user run `git add . && git commit -m 'Initial commit: scaffolded via sandermuller/repo-init'`.

## Stop conditions

Stop and report to the user if ANY of:

- `composer install` failed.
- `composer require --dev` partially succeeded (some packages installed, others rejected).
- Placeholder substitution left literal `__FOO__` strings in any file.
- Both `larastan` and bare `phpstan/phpstan` are installed.
- A never-touch path (per `checklists/per-category-never-touch.md`) was written to.

In any of these cases, do NOT print the "Bootstrap done" message — present the failure to the user with the offending file/dep list.
