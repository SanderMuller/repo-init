# Upgrade: composer-plugin

Apply audit findings to an existing framework-agnostic Composer plugin.

## Pre-flight

Run `$REPO_INIT_HOME/checklists/preflight.md` AND re-run audit: open `$REPO_INIT_HOME/phases/audit-composer-plugin.md`.

## Safety rails

Same as `upgrade-laravel-package.md` §Honor the safety rails. Honour `$REPO_INIT_HOME/checklists/per-category-never-touch.md` (no Laravel-specific never-touch; `.env*` and `.git/` apply universally) and the git-dirty rule before every write. Verify category-fit one more time via `$REPO_INIT_HOME/references/detection-rules.md`; dep expectations come from `$REPO_INIT_HOME/references/per-category-deps.md#composer-plugin`.

## Allow-list Composer plugins (BEFORE any composer command in this phase)

Runs first — before the runtime-dep step, the type-perfect migration, and the dev-dep step, all of which invoke Composer. This phase targets an EXISTING repo whose `composer.json` may predate the current stub, and the `config.allow-plugins` merge-keys patch happens much further down. Composer loads plugins at command startup, so a plugin that is installed-but-not-allow-listed can abort a later command before the safeguard is ever reached — and requiring one that isn't allow-listed prompts interactively and hard-fails with `blocked-plugin` non-interactively.

```bash
composer config --no-plugins allow-plugins.phpstan/extension-installer true
# pest only:
composer config --no-plugins allow-plugins.pestphp/pest-plugin true
# self-allow, when the plugin is in its own require-dev for dogfooding:
composer config --no-plugins allow-plugins.<vendor>/<package> true
```

`--no-plugins` is what makes this safe to run first: it keeps the config write itself from being blocked by the very plugin state it is fixing.

Per key, read the current `config.allow-plugins` value first:

- **`true`** — already satisfied, skip.
- **absent** — write it (command above).
- **`false`** — an *explicit denial*, not a satisfied entry: Composer keeps the plugin disabled and suppresses the prompt, so `phpstan/extension-installer` never registers the PHPStan extensions (and `rector/extension-installer` never auto-discovers Rector extensions). Do NOT silently flip it — surface the explicit `false` to the user and ask before changing it.

The merge-keys step later is then a no-op for these keys. See `$REPO_INIT_HOME/references/composer-failure-modes.md` → "Allow-plugins prompt / blocked plugin".

## Apply MISSING files

Skip `phpstan.php` and `phpstan.neon.dist` here: "Migrate the PHPStan config to the preset" below writes both.

For each MISSING file:

1. Read stub from `$REPO_INIT_HOME/stubs/<shared|composer-plugin>/<path>`.
2. Substitute placeholders.
3. Write — prompt on conflict per `replace` mode.

If `extra.class` is missing from composer.json: insert `"extra": { "class": "<derived-FQCN>\\Plugin" }` block, where the FQCN is derived from the PSR-4 mapping in `autoload`.

If `src/Plugin.php` is missing: copy from `$REPO_INIT_HOME/stubs/composer-plugin/src/Plugin.{shape}.php` as `src/Plugin.php`, substitute `__NAMESPACE__` (not `__NAMESPACE_ESCAPED__`, which is for JSON only).

## Apply MISSING runtime deps

Single `composer require` for runtime deps:

- `composer-plugin-api: ^2.6` (mandatory). If user is targeting older Composer API, they own the deviation — flag and skip.
- `composer-runtime-api: ^2.2` (only if sub-flag `runtime-api=y`).

## Migrate Pest 4 → 5 (ATOMIC)

Trigger: the target uses Pest and `pestphp/pest` can resolve below `5.0`. Skip the whole section for a PHPUnit target.

**Pest 3 targets take the 3 → 4 step first.** Raise `pestphp/pest` to `^4.0`, run `composer update`, then `vendor/bin/pest --init` to migrate the 3 → 4 syntax, and only then run the steps below. A direct 3 → 5 jump leaves Pest 3 syntax in the suite and the final test run fails.

**Runs BEFORE the `type-coverage` / `type-perfect` migration below** — Pest 5 needs a PHP `^8.4` floor, which that migration's successors need too. Doing it in the other order applies the PHP 8.3 branch and then invalidates it.

Why it matters: Pest 5 requires PHP `^8.4` and PHPUnit 13. So the PHP floor bump, the plugin bumps, and the PHP >= 8.4 dep set are one change — a partial move leaves `composer update` unresolvable.

1. Raise `require.php` to `^8.4` (or higher) in `composer.json`.
2. Raise `pestphp/pest` and every `pestphp/*` plugin to `^5.0`.
3. Replace `mrpunyapal/rector-pest` with `pestphp/pest-plugin-rector: ^5.0`, and add `pestphp/pest-plugin-phpstan: ^5.0` + `pestphp/pest-plugin-agent: ^5.0`.
4. If the target carries `stolt/lean-package-validator`, replace it with `stolt/php-lean: ^0.9.3` in this `composer.json` pass, so step 7 does not resolve the old validator next to PHPUnit 13. "Migrate to `stolt/php-lean`" below finishes the change.
5. Apply the PHP >= 8.4 dep set in the same `composer.json` pass: remove `rector/type-perfect`, set `tomasvotruba/type-coverage: ^2.3`, and replace `symplify/phpstan-extensions: ^12.0` with `symplify/phpstan-rules: ^14.19`. In the same pass, add the `parameters.symplify` block from `$REPO_INIT_HOME/references/phpstan-config.md` "Hand-written config" (all ten sets `false`) when `phpstan.neon.dist` does not use the preset; 14.19 turns every set on without it. A block that lacks only `modern` and `collections` gets those two keys. A repo that already has `symplify/phpstan-rules: ^14.17` and no `phpstan-extensions` still takes the symplify part of this step: raise the constraint to `^14.19` and add the two keys, because 14.19 already resolves and runs `ForbiddenTraitRule` on every trait. See `$REPO_INIT_HOME/references/phpstan-config.md` "Symplify rules".
6. If the target carries `orchestra/testbench`, change the constraint to `^11.0`; for a Laravel package category also drop every Laravel 12 / testbench 10 cell from `run-tests.yml` — Pest 5 needs `symfony/process: ^8.1` and testbench 10 pins `^7.2`. Leave the runtime `illuminate/*` range alone.
7. Run one resolution: `composer update`.

Then fix the files the bump touches. Skip both `rector.php` items when `rector.php` already returns `Preset::package(...)`: the preset registers the Pest set and the composer-based sets itself.

- `rector.php` — `use Pest\Rector\Set\PestSetList;` and the single set `PestSetList::CODING_STYLE` (replaces `PEST_CODE_QUALITY` / `PEST_CHAIN` / `PEST_LARAVEL`).
- `rector.php` — drop `instanceOf:`, `if:` and `earlyReturn:` from `withPreparedSets()` (Rector 2.6 deprecates all three; `codeQuality: true` covers them). Add `->withComposerBased(...)` after that block ONLY with a flag the repo qualifies for: `phpunit: true` on a PHPUnit repo, `laravel: true` on `laravel-project`. A Pest package qualifies for neither and gets no call.
- `tests/Pest.php` — add `pest()->tia()->locally();` for the Tia engine. Never add `--tia` to a composer script or a CI step.
- `.github/workflows/run-tests.yml` — drop every matrix cell below the repo's floor.

Verify before moving on:

```bash
composer show --direct | grep -E 'pestphp|type-coverage|type-perfect'
vendor/bin/pest --ci
```

Pest 5 carries PHPUnit 13's breaking changes. A suite that uses removed or deprecated PHPUnit APIs needs a hand pass — report what failed instead of downgrading Pest.

Steps 1 and 5 make the type-perfect section below take its PHP >= 8.4 branch. If the user refuses the PHP floor bump, stop the Pest migration here, keep Pest 4, and record it as a deliberate exception.

## Migrate the `type-coverage` / `type-perfect` pair (ATOMIC)

**Runs BEFORE "Apply MISSING dev deps" below** — that step bumps `tomasvotruba/type-coverage` to its canonical constraint, which on a PHP >= 8.4 floor is `^2.3`; doing that while `rector/type-perfect` is still in `require-dev` *creates* the broken pair this section exists to prevent.

Trigger: `rector/type-perfect` is in the target's `require-dev`, on ANY floor and regardless of the current `tomasvotruba/type-coverage` constraint. Do NOT gate this on the audit's duplicate-registration finding — that finding only fires for a constraint already able to resolve `>= 2.3`, and an older target sitting on e.g. `^2.1` is equally broken the moment the dep step raises it. Normative table: `$REPO_INIT_HOME/references/shared-dev-deps.md` → "Type-perfect dep".

Why it matters: `tomasvotruba/type-coverage` 2.3.0 absorbed `rector/type-perfect` — it autoloads `Rector\TypePerfect\` from its own `packages/type-perfect/src` and lists that package's `extension.neon` in `extra.phpstan.includes`. With both installed, `phpstan/extension-installer` includes that config twice and PHPStan aborts at boot on a duplicate `Rector\TypePerfect\Reflection\MethodNodeAnalyser` service. Neither package declares a Composer `conflict`, so nothing stops the pair from installing. Composer resolves against the **runtime** PHP, not `require.php` — so an uncapped constraint keeps the repo green on a PHP 8.3 CI cell and dead on the 8.4 one.

Branch on the target's `require.php` floor:

**PHP >= 8.4 floor** — drop the abandoned package in a SINGLE resolution:

```bash
composer remove --dev rector/type-perfect --no-update
composer require --dev tomasvotruba/type-coverage:^2.3
```

`--no-update` makes the first command a pure `composer.json` edit — nothing is installed or removed until the `require` runs, so `vendor/` never holds both packages at once. Equivalently: hand-edit both `require-dev` lines, then one `composer update rector/type-perfect tomasvotruba/type-coverage`. **Never** run a plain `composer remove --dev rector/type-perfect` first: that resolves immediately, and with `tomasvotruba/type-coverage` still `< 2.3` it leaves `parameters.type_perfect:` in `phpstan.neon.dist` unregistered — PHPStan then fails boot the other way (`Unexpected item 'parameters › type_perfect'`).

In a hand-written config, leave the `parameters.type_perfect:` block alone — `tomasvotruba/type-coverage: ^2.3` registers those params.

A repo below the `^8.4` floor cannot take this migration: both successors require PHP `^8.4`. Bump `require.php` in the same pass — see `$REPO_INIT_HOME/references/version-defaults.md` "PHP".

Verify before moving on:

```bash
composer show --direct | grep -E 'type-coverage|type-perfect'
vendor/bin/phpstan analyse --memory-limit=2G
```

Expect exactly one line: `tomasvotruba/type-coverage` at `2.3.x`, and no `rector/type-perfect`. PHPStan must reach analysis — a boot-time duplicate-service error is the failure this step exists to remove.

## Migrate to `stolt/php-lean` (ATOMIC)

**Skip if:** `composer.json` does not require `stolt/lean-package-validator`, no composer script calls `lean-package-validator`, no `.lpv` line ends in `/`, AND `.lpv` lists itself.

`stolt/lean-package-validator` is abandoned. Its successor is `stolt/php-lean`, which has no `validate` command: `lint` runs the same check.

1. If `composer.json` does not require `stolt/php-lean`, run `composer require --dev stolt/php-lean:^0.9.3`. Run `composer remove --dev stolt/lean-package-validator` first when the target still requires it.
2. Set the `validate-gitattributes` script to `vendor/bin/php-lean lint`. Keep the script name, because `qa` and `qa-check` call it.
3. In `.lpv`, remove the trailing `/` from every line, and add a `.lpv` line.
4. Add `.lpv export-ignore` to the `# >>> package-boost (managed) >>>` block in `.gitattributes`.
5. Run `composer validate-gitattributes`. It must report `"valid": true`. If it asks for export-ignore lines inside a folder (for example `tests/Unit/`), a `.lpv` line still ends in `/`. See `$REPO_INIT_HOME/references/gitattributes-managed-block.md` "`.lpv` file format".

## Apply MISSING dev deps

**Not in this batch:** `sandermuller/phpstan-preset` and the packages it brings. "Migrate the PHPStan config to the preset" below adds them. Ask that question now. When the user accepts, run steps 1 and 2 of its procedure before this batch, because a raised rule package can add findings.

Single batched `composer require --dev <list>`. Shared (minus exclusions) + category-mandatory:

- Mandatory: `composer/composer: ^2.6`, `sandermuller/package-boost-php` (the framework-agnostic boost umbrella; pulls `sandermuller/boost-core` transitively — composer-plugin is a framework-agnostic Composer package, so it gets it like the other agnostic categories).
- Shared list from `references/shared-dev-deps.md`, MINUS: `orchestra/testbench`.
- Plus `stolt/php-lean`. NEVER `larastan/larastan` — framework-agnostic.
- Test-framework: `pestphp/pest: ^5.0` + `pest-plugin-arch` + `pest-plugin-rector` + `pest-plugin-phpstan` + `pest-plugin-agent`, all `^5.0` (pest), OR `phpunit/phpunit` (phpunit). NEVER `pestphp/pest-plugin-laravel` — framework-agnostic.

On failure, consult `references/composer-failure-modes.md`.

## Migrate the PHPStan config to the preset (prompted)

When `phpstan.php` already returns `Preset::package()...->build()` and `phpstan.neon.dist` includes it, only fix what the audit flagged: see `$REPO_INIT_HOME/references/phpstan-config.md` "Clean up a repo on the preset". Otherwise this runs after "Apply MISSING dev deps", and before the `rector.php` steps.

Ask first, and show the diff: `phpstan.neon.dist` is notify-only. Then follow `$REPO_INIT_HOME/references/phpstan-config.md` "Move to the preset", with `Preset::package()` and the stub `stubs/composer-plugin/phpstan.php`. That procedure also adds `sandermuller/phpstan-preset` and removes the packages that it brings.

When the user declines, follow "When the user declines" in the same reference. Record the choice in the report.

## Migrate `rector.php` to the preset (prompted)

Skip if `rector.php` already returns `Preset::package(...)`. Runs after "Apply MISSING dev deps", so `sandermuller/rector-preset` is installed, and on every test framework.

Offer to migrate a hand-written config to `Preset::package()` (ask first; `rector.php` is notify-only). Keep the project's `withPhpSets()`, configured rules, path skips and rule skips the preset does not already cover. Drop what the preset owns: `withCache()`, `withParallel()`, `withMemoryLimit()`, `withImportNames()`, `withAttributesSets()`, `withFluentCallNewLine()`, `withPreparedSets()` (pass a set the project turns off as a preset parameter), `withPaths()` when the detected paths match, `withComposerBased()`, and the extension sets the preset registers (see `$REPO_INIT_HOME/references/rector-config.md` "The preset"). Keep every other set in `withSets()`, for example `FluentValidationSetList::SCHEMA`, which the preset leaves opt-in. When an extension is installed but the project does not run one of the sets the preset registers for it, pass that set to `withoutSets`, so the switch does not turn it on. For example, a project that runs single hihaho rules passes `withoutSets: [HihahoSetList::ALL]`. When you write it, also make sure the constraint is at least `^2.9.1`, so a lowest-version install cannot pick 2.8.0, which lacks the parameter. Then update the package and confirm with `composer show sandermuller/rector-preset` that 2.9.1 or later is installed. Run `vendor/bin/rector process --dry-run` before and after; the diff after the switch shows only the changes the preset defaults bring.

## Apply OUTDATED files per merge mode

Same logic as upgrade-php-package.md — apply each file's mode from `$REPO_INIT_HOME/references/upgrade-merge-modes.md`.

## Apply composer.json merge-keys patches

- **`scripts`**: **Read `$REPO_INIT_HOME/references/composer-scripts.md` IN FULL before patching.** Do NOT infer the canonical block from memory — a real laravel-package upgrade (2026-05-25) shipped a Windows-broken `post-install-cmd` and no `post-update-cmd` because the agent auto-completed from training data. For each documented key (11 for composer-plugin: baseline 11 minus `sync-ai` + `validate-gitattributes`; `qa` includes `@validate-gitattributes`. The composer-plugin stub deliberately omits `sync-ai` because the AutoSync hooks already trigger sync via PHP callback.): verify present with canonical value. Three cases — **MISSING** (insert), **PRESENT** (leave), **MISMATCH** (prompt — show both sides, offer replace / skip). Common drift: POSIX-shell `post-install-cmd` referencing `vendor/bin/boost sync` is Windows-broken (canonical: `["SanderMuller\\PackageBoostPhp\\Scripts\\AutoSync::run"]`); `post-update-cmd` often missing entirely. Both HIGH severity. **Floor coupling (ATOMIC):** whenever this step WRITES a `PackageBoostPhp` façade callback into `post-install-cmd`/`post-update-cmd` — whether INSERTING a missing hook (the MISSING case) OR swapping an old `BoostCore\\Scripts\\BoostAutoSync::run` value (the MISMATCH case) — it MUST, in the same patch, ensure `sandermuller/package-boost-php` in `require-dev` is at `^1.0` (repo-init's canonical floor; bump if lower: `composer require --dev "sandermuller/package-boost-php:^1.0"`). The façade class first ships in 0.16.0; writing the façade callback while the floor allows a pre-0.16 version leaves the autosync hook referencing a non-autoloadable class — Composer skip-warns (`class_exists()` guard in its `EventDispatcher`) and the hook silently no-ops on the next `composer install`/`update`, so autosync stays dead until the floor is fixed. This bites the partial-drift case especially: a scaffold that has only `post-install-cmd` (and is below the floor) gets `post-update-cmd` inserted as the façade callback — non-autoloadable until the floor moves with it. Never write the façade callback without ensuring the floor in the same patch — see the ATOMIC RULE in `composer-scripts.md`.
- **`config.allow-plugins`**: self-allow entry (`"<vendor>/<package>": true`), `pestphp/pest-plugin: true` (if pest), `phpstan/extension-installer: true`. Remove stale entries — ORDER MATTERS for `package-boost-php`:
  - `sandermuller/boost-core: true` — safe to remove unconditionally (`type: library` from 0.6.0).
  - `sandermuller/package-boost-php: true` — safe to remove ONLY when the installed `sandermuller/package-boost-php` is `≥ 0.9.0`. Verify with `composer show sandermuller/package-boost-php`. If `< 0.9.0`: FIRST bump the constraint in `require-dev` to `^0.9.0` and run `composer update sandermuller/package-boost-php`. Removing the entry while package-boost-php is still `< 0.9.0` blocks `composer install` with a `blocked-plugin` error.

  Both are Composer-ignored once library-typed (harmless but obsolete). If any OTHER composer-plugin (still `type: composer-plugin`) is in require/require-dev, add it.
- **`config.sort-packages`**: `true`.
- **`extra.class`**: required for composer-plugin. Must resolve to a class implementing `PluginInterface`. If missing, insert per MISSING files step above.

## Apply NON-CANONICAL fixes (each prompted)

- **GitHub Action not pinned to a full commit SHA**: pin every `uses:` line as `$REPO_INIT_HOME/references/version-defaults.md` "GitHub Actions pins" describes. Do all workflows in one pass: the stub `.github/zizmor.yml` no longer turns `unpinned-uses` off, so one tag that is left fails the zizmor job.
- **Dependabot setup incomplete**: add the missing entries and cooldowns to `.github/dependabot.yml` as `$REPO_INIT_HOME/references/dependabot.md` describes, and keep what the repo added. Ask before you remove a group, and before you turn on a repository setting. For jobs that fail or are cancelled, use the table in "Check that it works".
- **`sandermuller/rector-preset` on a `~X.Y.Z` constraint, or a caret below `^2.9.1`**: change it to `^2.9.1`, or to `^X.Y` at the installed minor when that is higher (for example `~2.8.1`, `~2.9.0` and `^2.9` all become `^2.9.1`), then run `composer update sandermuller/rector-preset rector/rector`. Each preset release caps `rector/rector` at its own minor, so the caret is safe, and later Rector minors arrive with the preset.
- **`extra.class` missing**: insert per MISSING files step.
- **`extra.class` points to a nonexistent class**: surface to user — either create the class file (offer to copy from stub) or fix the FQCN to match an existing class.
- **`extra.class` resolves to a class that doesn't implement `PluginInterface`**: prompt to add `implements PluginInterface` + the three required no-op methods (activate/deactivate/uninstall). Offer the stub skeleton.
- **`composer/composer` in `require` instead of `require-dev`**: `composer remove composer/composer && composer require --dev "composer/composer:^2.6"`. Heavy dep; never ship at runtime.
- **Self-allow missing in `config.allow-plugins`** (and any other composer-plugin deps): insert via merge-keys patch above. Without these, `composer install` blocks with "blocked by your allow-plugins config".
- **`command-provider` shape commands extend wrong parent**: Composer's plugin command-provider path requires commands to extend `Composer\Command\BaseCommand` (the native parent for plugin commands). Change each offending command class's parent to `Composer\Command\BaseCommand`. A Symfony-Console-style adapter wrapping is technically possible but solves a dual-surface problem (a plugin that also ships a standalone bin without `composer/composer` available) — not a general fix path. Prefer the native parent.
- **`event-subscriber` shape with empty `getSubscribedEvents()`**: confirm intent with user. If the plugin should hook events, list the missing handlers (commonly POST_AUTOLOAD_DUMP for sync-on-install plugins).
- **`larastan/larastan` / `illuminate/*` / `orchestra/testbench`**: confirm "does this plugin need Laravel runtime?" If yes (rare), suggest re-categorizing as `laravel-package` with a composer-plugin wrapper. If no, remove the offending deps.
- **`composer.lock` committed**: prompt to `git rm --cached composer.lock`.
- **`phpunit.xml` (no .dist)**: prompt rename.
- **PHPUnit cache findings** (if `test-framework=phpunit`): apply `$REPO_INIT_HOME/references/phpunit-config.md` Upgrade-actions section — set `cacheDirectory=".cache/phpunit"`, `rm -rf .phpunit.cache`, `git rm -r --cached .phpunit.cache` if previously committed.
- **CI path filter drift — `phpstan.yml` missing `composer.json` / `composer.lock`**: insert both lines under the `push.paths` and `pull_request.paths` blocks in `.github/workflows/phpstan.yml`.
- **CI runs twice per pull request**: add `branches:` with the repo's default branch under `push:` in each workflow that also has a `pull_request` trigger. Keep both `paths:` lists. A branch without a pull request then gets no CI, so first ask about any workflow that must run on such a branch.
- **Action updates run the full test matrix**: copy the `scope` and `test-action-update` jobs from `$REPO_INIT_HOME/stubs/composer-plugin/.github/workflows/run-tests.yml`, and add `needs: scope`, the `if:` and the `&test-steps` anchor to the `test` job. Keep the repo's own matrix. Give `test-action-update` one combination from that matrix, plus one for each other OS in it. When branch protection requires jobs of the matrix, ask first: an action update skips them, so their names are never reported and the pull request cannot merge.
- **`.gitattributes` missing `.ai/ export-ignore`**: insert `.ai/ export-ignore` line after `.agents/ export-ignore` inside the `# >>> package-boost (managed) >>>` block.
- **PHP floor below the category floor**: prompt "bump `require.php` to `^8.4` (`^8.6` for `laravel-project`)?" The bump is ATOMIC with the type-perfect / symplify migration above — both successors need PHP `^8.4`.
- **Missing `validate-gitattributes` script**: insert it.
- **`.lpv` warnings**: each missing export-ignore line listed in the audit. Add to `.lpv` AND to `.gitattributes` managed block.
- **`minimum-stability` / `prefer-stable`**: add `"minimum-stability": "stable"` + `"prefer-stable": true` to `composer.json` if absent or if `prefer-stable` isn't `true`. If `minimum-stability` is looser than `stable`, **default to tightening it to `stable`** — keep `dev` only when the author confirms the package is actively co-developed against unreleased sibling packages (being on `0.x`, or having downstream / production dependents, is a reason to tighten, NOT to keep `dev`; see `references/version-defaults.md`). Never loosen a passing `stable` baseline.

## Apply package setup fixes (each prompted)

Run `php "$REPO_INIT_HOME/checklists/package-setup.php" .` again: the dependency steps above change the result. For each line, follow the row of its ID in `$REPO_INIT_HOME/references/package-setup.md`.

- `FIX`: show the diff and apply it after a yes. Start with HIGH.
- `ASK`: ask the question first. Never pick a value for the user, such as a maximum, a list of safe keys or a threshold.
- After each PHPStan or Rector change, run that tool and show what is new. Do not fix new findings in the same step; use a baseline as in `$REPO_INIT_HOME/references/phpstan-config.md`.
- Run the script once more at the end. Name each line that stays, with the reason.

## Migrate boost config to `.config/` (canonical layout)

**Skip if:** `.config/boost.php` exists AND no root `boost.php` exists (already on the canonical layout).

boost-core ≥ 0.17's canonical config location is `.config/boost.php`; audit flags a legacy root `boost.php` as drift. To migrate:

1. **MOVE the file** — `mkdir -p .config && git mv boost.php .config/boost.php`. **Never copy** — leaving both `boost.php` and `.config/boost.php` is a hard error (`AmbiguousBoostConfigException`); every `boost` command then throws.
2. **Ensure boost-core ≥ 0.18** (the `.config/boost/` manifest layout): the `sandermuller/package-boost-php` umbrella (≥ 0.16.2) pulls boost-core ≥ 0.18 transitively — run `composer update sandermuller/package-boost-php`. No direct boost-core require to bump.
3. Run `vendor/bin/boost sync` — it auto-migrates the gitignored sync manifest `.boost/ → .config/boost/`, rewrites the managed `.gitignore` block to ignore `.config/boost/`, and refreshes the managed `.gitattributes` block. Migration is bidirectional + automatic; `vendor/bin/boost sync --check` reports the one-time stale-manifest cleanup as advisory only (never drift).
4. **`.gitattributes`:** ensure `.config/ export-ignore` is in the `# >>> package-boost (managed) >>>` block (preserved as a foreign line by the writer); remove any stale `boost.php export-ignore` line. Also update `.lpv`: replace the `boost.php` glob with `.config` (no trailing `/`).
5. **Both-present guard:** if a prior bad copy left BOTH `boost.php` and `.config/boost.php`, do NOT run `boost sync` until resolved — delete the root `boost.php`, keep `.config/boost.php`.

## Migrate the boost config API (`withTags` array form)

**Skip if:** the boost config's `withTags(...)` / `withAgents(...)` calls already pass a single array argument (`->withTags([...])`).

boost-core 0.20 changed every `BoostConfig` builder method to take a single `array` — `withTags()` was the last variadic one. A pre-0.20 call like `->withTags(Tag::Php, Tag::Github)` throws the moment `boost.php` / `.config/boost.php` is loaded (a raw `TypeError` on boost-core 0.20–0.22; a catchable `InvalidBoostConfigException` carrying a migration hint on ≥ 0.23), so `composer install`/`update` autosync and every `boost` command fail until it is fixed. `boost sync` cannot auto-migrate it — loading the config executes the call first. Fix by hand — wrap the arguments in brackets:

```php
// before (pre-0.20 variadic — breaks under boost-core >= 0.20)
->withTags(Tag::Php, Tag::Github)
// after
->withTags([Tag::Php, Tag::Github])
```

Independent of the `.config/` location move above — this applies even to a repo already on the `.config/` layout. It is the one hand-edit the boost `1.x` floor bump requires, because that bump crosses the 0.20 break.

## Ensure the `voice` tag is set

**Skip if:** the boost config has a `withTags([...])` call that already contains `'voice'` AND `sandermuller/boost-skills` in `require-dev` is at `^2.27.0` or higher.

The canonical setup keeps the `voice` tag on in every repo that carries `sandermuller/boost-skills`. The tag ships that package's writing-voice guideline (`resources/boost/guidelines/voice.md`, mapped to `voice` in its `resources/boost/guidelines/.boost-tags.yaml`); without the tag the guideline never reaches `AGENTS.md` / `CLAUDE.md`. It is structural, not a user knob — never prompt to drop it.

```php
// before
->withTags([Tag::Php, Tag::Github])
// after
->withTags(['voice', Tag::Php, Tag::Github])
```

1. Add `'voice'` to the `withTags([...])` array — put it first, keep the other tags as they are (see the example above). If the config has NO `withTags(...)` call (a `boost install` run with nothing selected removes it), add `->withTags(['voice'])` to the builder chain.
2. **Floor coupling (ATOMIC):** in the same change, ensure `sandermuller/boost-skills` in `require-dev` cannot resolve below 2.27.0. Run `composer require --dev "sandermuller/boost-skills:^2.27.0"` ONLY when the declared constraint allows an older version; leave a constraint whose floor is already 2.27.0 or later (`^2.27.0`, `^3.0`, …) exactly as it is — rewriting it would downgrade the package. The tag is a silent no-op on a resolved version that does not ship the guideline, so the tag and the floor move together.
3. Run `vendor/bin/boost sync` and confirm the voice guideline lands in `AGENTS.md` / `CLAUDE.md`.

## Ensure the canonical remote skills

Apply the upgrade step in `$REPO_INIT_HOME/references/remote-skills.md` to the boost config. The sync below fetches and fans out the skill.

## Run package-boost sync

Run it whenever this upgrade changed the boost config (the `voice` tag, the remote skills) or the plugin is itself a boost-skill-provider (`resources/boost/skills/` present). The boost-skills library and the remote skills reach the agent directories only through this sync:

```bash
vendor/bin/boost sync
```

(boost-core's binary, not testbench — composer-plugin category doesn't have testbench in deps.)

## Verification

Open `$REPO_INIT_HOME/checklists/post-upgrade-verification.md`. Plus:

```bash
composer validate-gitattributes
composer dump-autoload
php -r "require 'vendor/autoload.php'; new <FQCN-from-extra.class>();"
```

If the last command exits 0, plugin class autoloads cleanly. Non-zero exit = autoload mapping issue; re-check PSR-4 + `extra.class` consistency.

## What's next

- Keep working: next phase or re-audit.
- Done: stop.

## Common issues

- **`composer install` errors with "Plugin capability X returned an invalid value"**: command-provider sub-flag declared but commands extend `Symfony\Component\Console\Command\Command` instead of `Composer\Command\BaseCommand`. Change the parent class to `Composer\Command\BaseCommand` (the native parent for plugin commands).
- **Plugin not loading at all (silent)**: `extra.class` typo or PSR-4 mismatch. `composer dump-autoload -v` shows the resolved autoload paths.
- **End users blocked by allow-plugins**: document in README — consumers must run `composer config allow-plugins.{vendor}/{name} true` once, OR `composer global require` answers the interactive prompt.
- **`composer/composer` install pulls dozens of transitive deps**: expected; `composer/composer` itself depends on symfony/console, react/promise, etc. Live with it — dev-only.
- **PHPStan complains about `Composer\*` namespace not autoloadable in CI**: needs `composer/composer` in `require-dev` (it is, mandatory). If CI's `composer install --no-dev`, PHPStan can't analyse. Run PHPStan with dev deps installed.
