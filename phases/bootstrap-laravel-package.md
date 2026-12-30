# Bootstrap: laravel-package

Greenfield setup of a Laravel package (a library that adds functionality to Laravel apps via a ServiceProvider).

**Idempotent.** Each mutating step has a precondition check. If the post-condition is already met (e.g. CLI scaffolding ran first, or this phase was run before and aborted mid-way), the step is a no-op. See SPEC.md RQ41 for the contract.

## Pre-flight

Run `$REPO_INIT_HOME/checklists/preflight.md`. Stop if anything is red. Verify category-fit per `$REPO_INIT_HOME/references/detection-rules.md`. Placeholder transforms (already cited under `$REPO_INIT_HOME/references/placeholder-rules.md` in step 4) apply to every stub substitution.

## Inputs to collect

Ask the user up-front for any value not already known. Skill (`SKILL.md` "Knobs to collect") may have collected most.

- `vendor` (e.g. `sandermuller`, `hihaho`, custom) — required.
- `name` (kebab-case) — optional per target-dir rule.
- `description` — required, one-line summary.
- `php` — default `8.4`. Accepted: `8.4`, `8.5`, `8.6`. Reject `8.3` and below. See `$REPO_INIT_HOME/references/version-defaults.md` "PHP" — packages keep a wider PHP range than an application.
- `laravel` — default `^12.0||^13.0`. Other options: `^13.0`. (Laravel 11 support dropped in repo-init 0.3.0 because `laravel/pao` 1.x conflicts with Laravel <12.) With `^13.0`, step 5 removes the `laravel: '12.*'` cells from `run-tests.yml`.
- `test-framework` — default `pest` for `sandermuller`, `phpunit` for `hihaho`.
- `author-name` / `author-email` — defaults from `git config user.name` / `git config user.email`.
- `variant` — `sander` (default) or `spatie`. Auto-set to `spatie` if vendor is `hihaho`. If `spatie`, the stub source is `$REPO_INIT_HOME/stubs/laravel-package-spatie/` instead of `$REPO_INIT_HOME/stubs/laravel-package/`.

Confirm the derived `__NAMESPACE__` with the user once (per `$REPO_INIT_HOME/references/placeholder-rules.md` — e.g. `sandermuller/queue-insights` derives `Sandermuller\QueueInsights` by default; user may override to `SanderMuller\QueueInsights`).

## Steps

### 1. Apply target-dir rule

Lookup-only; no idempotency guard needed (cd is naturally idempotent).

- If user passed positional `name`: `mkdir -p <name> && cd <name>`. Tolerate dir already existing (idempotency); fail only if dir exists AND is non-empty AND doesn't look like a partial scaffold of this category.
- Otherwise: target IS cwd. Verify cwd is empty modulo `.git/` OR looks like a partial scaffold of `laravel-package`. If neither, stop and ask the user for a `name`.

### 2. Pick stub source dir

Lookup-only; no mutation.

Set `STUB_CATEGORY_DIR` based on the `variant`:

- `sander` → `$REPO_INIT_HOME/stubs/laravel-package/`
- `spatie` → `$REPO_INIT_HOME/stubs/laravel-package-spatie/`

The two variants differ in `composer.json` (spatie has `spatie/laravel-package-tools` in `require`, uses PHPUnit by default) and `src/__PACKAGE_STUDLY__ServiceProvider.php` (spatie extends `PackageServiceProvider`). The `laravel-package` stub is Pest-flavoured and ships the canonical dep set: `pestphp/*: ^5.0`, `symplify/phpstan-rules: ^14.19`, `sandermuller/phpstan-preset: ^2.4.3` (it brings PHPStan and its other extensions), and NO `rector/type-perfect` (the preset conflicts with it). The PHPStan set is the same on every accepted floor. If `php` is above `8.4`, raise every lower PHP version in `.github/workflows/` to it and remove each matrix cell that is then a duplicate (see `$REPO_INIT_HOME/references/version-defaults.md` "PHP version in CI workflows"). For a Laravel package, `require-dev` takes `orchestra/testbench: ^11.0` and the CI matrix runs Laravel 13 cells only — Pest 5 needs `symfony/process: ^8.1` and testbench 10 pins `^7.2`. The runtime `illuminate/*` range stays `^12.0||^13.0` for consumers. The `laravel-package-spatie` stub is PHPUnit-flavoured and ships the same PHPStan dep set — only the test-framework deps differ. See `references/shared-dev-deps.md` "Symplify formatter dep" and "Type-perfect dep".

### 3. Copy shared stubs

**Precondition check:** for every file under `$REPO_INIT_HOME/stubs/shared/`, the equivalent file exists at the corresponding path in cwd AND contains no literal `__VENDOR__` / `__PACKAGE__` / `__NAMESPACE__` / `__AUTHOR_*` / `__PHP_VERSION__` / `__LARAVEL_VERSIONS__` placeholder strings (which would mean stub was copied but substitution was skipped).

**If precondition met:** skip — shared stubs already copied + substituted.

**Otherwise:** for each file under `$REPO_INIT_HOME/stubs/shared/`, copy to the same relative path in cwd. Substitute placeholders per `$REPO_INIT_HOME/references/placeholder-rules.md`. **Boost config:** the shared boost stub lives at `.config/boost.php` (canonical) — skip it if EITHER `.config/boost.php` OR a legacy root `boost.php` already exists; never create both (boost-core ≥ 0.17 errors on two configs). See `placeholder-rules.md` (Boost config location). When an existing config is kept, apply the upgrade step in `$REPO_INIT_HOME/references/remote-skills.md` to it.

Special handling for `tests/`: copy `tests/Pest.php` only when `test-framework=pest`; skip when `phpunit`.

### 4. Copy category stubs

**Precondition check:** for every file under `$STUB_CATEGORY_DIR/`, the equivalent file at the SUBSTITUTED target path exists AND contains no literal placeholders. **CRITICAL:** derive the target filename FIRST by substituting `__PACKAGE_STUDLY__` / `__VENDOR_STUDLY__` / `__PACKAGE__` in the path, THEN check existence. Example: stub `src/__PACKAGE_STUDLY__ServiceProvider.php` for `sandermuller/queue-insights` → check `src/QueueInsightsServiceProvider.php` exists, NOT `src/__PACKAGE_STUDLY__ServiceProvider.php`. The literal placeholder path will always miss because the file was renamed during substitution. (Dogfood-discovered bug from 2026-05-17.)

**If precondition met:** skip — category stubs already copied + substituted.

**Otherwise:** for each file under `$STUB_CATEGORY_DIR/`, copy to cwd. Substitute placeholders, including file-path placeholders.

### 5. Compose the test-framework variant

**Precondition check (all must pass):**

- `composer.json` `scripts.test` matches expected binary (`vendor/bin/pest` for pest, `vendor/bin/phpunit` for phpunit)
- `.github/workflows/run-tests.yml` last step `run:` matches the same binary
- (pest) `tests/Pest.php` exists / (phpunit) `tests/Pest.php` does NOT exist
- (phpunit) `composer.json` `require-dev` contains NO `pestphp/*` packages; `config.allow-plugins` has no `pestphp/pest-plugin` entry
- (pest) `composer.json` `require-dev` contains NO `phpunit/phpunit` (Pest pulls it transitively at the right version; explicit entry can pin a conflicting version)
- (phpunit) `tests/**/*.php` contain NO pest syntax: `grep -rE '^(test|it)\(|^expect\(' tests/` returns no hits; (pest) inverse check optional
- (pest) `composer.json` `config.allow-plugins."pestphp/pest-plugin"` is `true`
- (phpunit) `.config/boost.php` sets `backend_framework` to `phpunit`
- (pest, or `laravel=^13.0`) `.github/workflows/run-tests.yml` has no `laravel: '12.*'` cells

**If precondition met:** skip — variant already composed.

**Otherwise:** the stubs ship a default test-framework per variant: `laravel-package` (sander) defaults to **Pest**, `laravel-package-spatie` (hihaho) defaults to **PHPUnit**. If the user picked the OTHER framework, edit:

**(a) `composer.json`**:

- Swap `"test"` script: `vendor/bin/pest` ↔ `vendor/bin/phpunit`
- Swap `"test-coverage"` script: `vendor/bin/pest --coverage` ↔ `vendor/bin/phpunit --coverage-html=coverage`
- Swap dev deps: ADD `pestphp/pest: ^5.0`, `pestphp/pest-plugin-arch: ^5.0`, `pestphp/pest-plugin-laravel: ^5.0`, `pestphp/pest-plugin-rector: ^5.0`, `pestphp/pest-plugin-phpstan: ^5.0`, `pestphp/pest-plugin-agent: ^5.0` OR ADD `phpunit/phpunit`; REMOVE the other set. The PHPStan dep set is the same either way — only the test-framework deps swap. A swap to PHPUnit MUST also widen `orchestra/testbench` back to `^10.0||^11.0` and add the Laravel 12 / testbench 10 matrix cells whenever the package keeps Laravel 12 in `require` — testbench 11 resolves against Laravel 13 only, so a `^12.0||^13.0` package tested with testbench 11 alone leaves Laravel 12 untested and `composer update --with illuminate/support:12.*` cannot resolve. Only Pest 5 blocks testbench 10; PHPUnit has no such limit.
- Swap `config.allow-plugins`: ADD `pestphp/pest-plugin: true` for pest; REMOVE for phpunit.

**(b) `.github/workflows/run-tests.yml`**:

- Change the last step's `run:` from `vendor/bin/pest --ci` (pest default) to `vendor/bin/phpunit` (phpunit) — or vice versa. **Without this edit, CI fails immediately because the workflow runs the wrong test binary.**
- Pest, or `laravel=^13.0`: remove the `laravel: '12.*'` / `testbench: '10.*'` cells (only the `laravel-package-spatie` stub ships them). Apply this even when the framework is the stub's default, so a spatie + PHPUnit + `^13.0` target runs only this edit. See `$REPO_INIT_HOME/references/version-defaults.md` "Laravel majors in the CI matrix".

**(c) `rector.php`** — no edit. `Preset::package()` turns on the PHPUnit composer-based set when `phpunit/phpunit` is installed and `pestphp/pest` is not. The set rewrites `TestCase` subclasses, which only a PHPUnit suite has. See `references/rector-config.md`.

**(d) Test bootstrap file**:

- Pest: keep `tests/Pest.php` (copied from shared in step 3).
- PHPUnit: delete `tests/Pest.php` (if present); rely on `phpunit.xml` (also from shared).

**(e) `.config/boost.php`** — PHPUnit only, also when it is the stub's default: add `'testing' => ['backend_framework' => 'phpunit']` to `withConventions()`. The synced skills assume Pest.

Pick exactly one of these per the user's choice; never both.

### 6. Run `composer install`

Only when the user asks for `calebdw/phpstan-laravel`: replace the `larastan/larastan` line in `composer.json` `require-dev` with `"calebdw/phpstan-laravel": "^1.14"` before the check below, and read `larastan/larastan` in step 7 as that package. With both installed, PHPStan does not start. See `$REPO_INIT_HOME/references/phpstan-config.md` "`calebdw/phpstan-laravel` in place of larastan".

**Precondition check:** `vendor/` directory exists AND `composer.lock` exists AND `composer validate --check-lock --no-check-publish --no-check-version` returns 0.

**If precondition met:** skip — deps already installed cleanly.

**Otherwise:**

```bash
composer install
```

On failure, consult `$REPO_INIT_HOME/references/composer-failure-modes.md`.

### 7. Run `composer require --dev` with the per-category dep list

**Precondition check:** for every dep in the list below, `composer show --installed <dep>` returns 0 (i.e. the dep is installed) AND the dep is in target's `composer.json` `require-dev` (per `composer show --installed --no-dev | grep <dep>` returning empty — confirming it's dev not prod).

**If precondition met:** skip — all dev deps already present.

**Otherwise:** build the list:

- Shared `require-dev` from `$REPO_INIT_HOME/references/shared-dev-deps.md` (universal list), minus any per-category exclusions (`laravel-package` has none).
- Category-mandatory `require-dev` from `$REPO_INIT_HOME/references/per-category-deps.md#laravel-package`: `larastan/larastan`, `laravel/boost`. Do NOT add `driftingly/rector-laravel`: Rector 2.9.5 and later bundle it and conflict with it. (`laravel/boost` is mandatory: `testbench.yaml` lists `Laravel\Boost\BoostServiceProvider`, so a missing dep fatals every testbench-based command.)
- Conditional opt-ins:
  - `variant=spatie`: `spatie/laravel-package-tools` is in `require` (already in the spatie stub composer.json), not `require-dev`.

**Boost-family member:** `sandermuller/package-boost-laravel` — the Laravel-flavoured umbrella (it pulls `sandermuller/boost-core` and `sandermuller/package-boost-php` transitively), already in the stub `composer.json` `require-dev`. It is the only correct family member for `laravel-package` and its variants (`laravel-package-spatie`, `filament-plugin`, `nova-tool`). Never leave the bare `sandermuller/package-boost-php` here (framework-agnostic categories only) and never require `sandermuller/boost-core` directly (`skill-bundle` only); keep the `post-install-cmd` / `post-update-cmd` callback on the matching `PackageBoostLaravel` façade. See `$REPO_INIT_HOME/references/per-category-deps.md` (boost-family umbrella) and `$REPO_INIT_HOME/references/composer-scripts.md`.

Run as a single batched `composer require --dev <pkg1> <pkg2> ...` call FOR THE MISSING ones only. Respect the larastan-vs-phpstan exclusivity (use `larastan/larastan`; never also `phpstan/phpstan`).

On failure, consult `$REPO_INIT_HOME/references/composer-failure-modes.md`.

### 8. Run `composer require` for runtime deps if not already pulled

**Precondition check:** `composer show --installed --no-dev` lists `illuminate/contracts` AND `illuminate/support` (AND, when `variant=spatie`, `spatie/laravel-package-tools`).

**If precondition met:** skip — runtime deps already in target's `require`.

**Otherwise:** `illuminate/contracts` + `illuminate/support` are already in the stub `composer.json` `require` block at the chosen `__LARAVEL_VERSIONS__`. `composer install` in step 6 should have pulled them. If somehow missing, `composer require illuminate/contracts:__LARAVEL_VERSIONS__ illuminate/support:__LARAVEL_VERSIONS__`. For `variant=spatie`, ensure `spatie/laravel-package-tools` is also in `require` (re-add if missing).

### 9. Install + sync target-local AI assets

**Precondition check (BOTH must pass):**

- Target has the AI agent directories materialized from `package-boost:sync`: at least one of `.claude/`, `.agents/`, `.cursor/`, `.junie/`, `.kiro/` exists in target cwd, AND `AGENTS.md`/`CLAUDE.md` exist at the target root. (`package-boost:sync` is the only step that generates these; missing means sync never ran.)
- Repo-init's own skill is reachable: EITHER `.claude/skills/repo-init/SKILL.md` in target cwd (project-local install case) OR `~/.claude/skills/repo-init-user/SKILL.md` / `~/.claude/skills/sandermuller__repo-init/SKILL.md` (global install case; boost-core 1.13+ uses the first, older boost-core the second).

**If precondition met:** skip — AI assets already available.

**If only the skill check passes** but `.claude/`/`AGENTS.md`/etc. are missing in target: the boost autosync hook never ran (likely because composer install used `--no-scripts`). Run `vendor/bin/boost sync` regardless of repo-init install scope — the target's own AI tooling is independent of repo-init's skill location.

**Otherwise:** for project-local repo-init users (escape hatch per SPEC §3.4), or when the user explicitly wants this package to have its OWN target-local skill copy:

```bash
vendor/bin/boost install   # interactively picks agents + vendor allowlist
vendor/bin/boost sync
```

For the default global-install case, the user-level `~/.claude/skills/` already has repo-init's skill via the global `composer global require sandermuller/repo-init` post-install hook. This new package doesn't need its own copy — skip step 9 unless the user is creating a package that will itself ship AI skills (i.e. the new package's own `.ai/skills/` dir).

If skipping, instead just sync the `.ai/skills/`/`.ai/guidelines/` that ship with this package's own stub (currently empty — bootstrap creates the dir but no skills inside):

```bash
mkdir -p .ai/skills .ai/guidelines
vendor/bin/boost sync
```

This wires up the project-local sync so adding a skill later is one command away.

### 10. Run post-bootstrap verification

Always run (read-only). No idempotency guard needed.

Open `$REPO_INIT_HOME/checklists/post-bootstrap-verification.md` and confirm every item.

### 11. Print next steps

Always run (informational).

```
✓ Bootstrap done for {vendor}/{name} (laravel-package, {variant} variant).

Next:
- Write your first test in tests/Feature/ or tests/Unit/.
- Implement your ServiceProvider's register() and boot() methods in src/{__PACKAGE_STUDLY__}ServiceProvider.php.
- (Optional) Configure {__PACKAGE__} in config/{__PACKAGE__}.php.
- Set up the GitHub remote: `gh repo create {vendor}/{name} --public --source=. --remote=origin --push`.
- After the push, turn on Dependabot alerts and security updates (`references/dependabot.md` "Repository settings"). Then check that its first jobs succeed ("Check that it works"). Without this, a security fix does not arrive on time.
- Run `composer qa` to confirm baseline passes.

Want to run an audit next (`phases/audit-laravel-package.md`), or are you done with repo-init for now?
```

## What's next

- User wants to keep working: open `$REPO_INIT_HOME/phases/audit-laravel-package.md`.
- User is done: nothing to remove (repo-init lives globally, not in this target). Just stop.

## Common issues

- **`spatie/laravel-package-tools` not installed but ServiceProvider extends `PackageServiceProvider`**: check `composer require` output; on failure consult composer-failure-modes.md.
- **`vendor/bin/testbench` missing after `composer install`**: `orchestra/testbench` should be in `require-dev` from the shared list. If missing, `composer require --dev orchestra/testbench` separately.
- **PHPStan red on first run with `vendor/bin/phpstan`**: expected — the stub `phpstan-baseline.neon` is empty. Generate one with `vendor/bin/phpstan analyse --generate-baseline`, then commit it as a known-debt baseline.

## Idempotency invariants (RQ41 contract)

Re-running this phase against a target where all steps' post-conditions are already met must be a no-op. Specifically:

1. No file writes (every stub copy step's precondition guard skips when content already correct).
2. No `composer install` / `composer require` invocations (preconditions verify deps already installed in correct scope).
3. No `package-boost:sync` invocation (precondition verifies skill already synced).
4. Verification + print-next-steps still run (they're read-only).

This contract lets `sandermuller/repo-new` do mechanical scaffolding via CLI, then the agent runs this phase end-to-end and detects "nothing to do" automatically — no mid-phase resume contract needed.

Tested in CI via `check-bootstrap-idempotency.sh`.
