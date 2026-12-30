# Bootstrap: laravel-project

Greenfield setup of a full Laravel application. Wraps `laravel new` from the Laravel installer, then layers our additions (hihaho rule packs, our pint/phpstan/rector configs, GitHub workflows, .ai/ skeleton).

**Idempotent.** Each mutating step has a `Skip if:` precondition. Re-running this phase against an already-bootstrapped target is a no-op. See SPEC.md RQ41.

## Pre-flight

Run `$REPO_INIT_HOME/checklists/preflight.md`. Stop if anything is red. Verify category-fit per `$REPO_INIT_HOME/references/detection-rules.md`. Placeholder transforms used in this phase come from `$REPO_INIT_HOME/references/placeholder-rules.md`.

Verify the Laravel installer is available:

```bash
which laravel
```

If not installed, ask the user:

> The Laravel installer isn't on your PATH. Install with `composer global require laravel/installer`, then re-invoke.

## Inputs to collect

- `vendor` (e.g. `hihaho`, custom) — required.
- `name` (kebab-case) — optional per target-dir rule.
- `description` — required.
- `php` — `8.6` only for this category. Reject `8.5` and below. `laravel-project` is an application, so it floors at the newest stable PHP, above the package floor. The Laravel skeleton ships `"php": "^8.3"` — raise `require.php` in the same pass. See `$REPO_INIT_HOME/references/version-defaults.md` "PHP".
- `author-name` / `author-email` — defaults from git config.
- `skill-tags` — the `sandermuller/boost-skills` tags for `.config/boost.php`; pre-select `php`. Same picker as the package categories (see the repo-init `SKILL.md` "Knobs to collect"); `voice` and `laravel` are hard-coded in the stub and never offered.
- `--boost` flag — `laravel new --boost` installs `laravel/boost` (MCP wiring, AGENTS.md / CLAUDE.md scaffolding, `boost.json`). Default ON. Use `--no-boost` only if the user explicitly opts out (then `composer require laravel/boost` runs as a separate step). The installer also auto-detects agent context via env for JSON output — no flag needed for that.

## Steps

### 1. Apply target-dir rule

- If user passed positional `name`: `laravel new <name>` creates `./<name>/` and the Laravel skeleton inside.
- Otherwise: target IS cwd. `laravel new .` runs in cwd. Verify cwd is empty modulo `.git/` first; if not, stop and ask for a `name`.

### 2. Run the Laravel installer

**Skip if:** `composer.json` exists in target cwd AND has `laravel/framework` in `require` (Laravel skeleton already in place — could be from a prior run or external setup).

Preferred:

```bash
laravel new <name> --boost --git --no-interaction
```

The `--boost` flag installs `laravel/boost`, which wires up MCP, `boost.json`, and AGENTS.md / CLAUDE.md scaffolding — reduces overlap with our subsequent steps. Add `--pest` to switch the test framework at install time, or omit for PHPUnit. Pass `--database=<driver>` if the user named one in inputs (otherwise the installer prompts).

If the user explicitly opted out of Boost:

```bash
laravel new <name> --no-boost --git --no-interaction
```

`laravel/boost` then comes in via §5's `composer require` instead, so the boost MCP/AGENTS scaffolding still lands — just outside the installer flow.

### 3. cd into the new dir

```bash
cd <name>     # skip if `laravel new .` was used
```

### 4. Inspect what `laravel new` already installed

Read the freshly-generated `composer.json`. The agent skips re-installing anything already present (per RQ29 — read freshly-generated composer.json to detect what the installer already brought in).

Likely already present (when `--boost` was used):

- `laravel/boost`
- `laravel/mcp` (pulled transitively by boost)
- `laravel/pint`

### 5. Install our additional dev deps

**Skip if:** every dep in the list below is already in `composer.json` `require-dev` (per `composer show --installed <dep>` AND not in `--no-dev` filter) AND `composer.json` `license` is `"proprietary"`. For partial overlap, install only the missing deps, and set the licence if it differs.

Build the list from `$REPO_INIT_HOME/references/per-category-deps.md#laravel-project`:

**MANDATORY:**

- `larastan/larastan`. When the user asks for `calebdw/phpstan-laravel`, install that instead. The preset detects it, but the parameters in the `phpstan.php` stub have other names there: see `$REPO_INIT_HOME/references/package-setup.md` "Queue rules". See also `$REPO_INIT_HOME/references/phpstan-config.md` "`calebdw/phpstan-laravel` in place of larastan".
- `laravel/pail`
- `laravel/tinker` (Laravel may already include this — check)
- Do NOT install `driftingly/rector-laravel`: Rector 2.9.5 and later bundle it and conflict with it. See `$REPO_INIT_HOME/references/rector-config.md` "rector-laravel: standalone or bundled".
- `sandermuller/boost-skills` (`^2.27.0`) — the shared skill library from the shared list below; `laravel new` never installs it. The floor ships the guideline the always-on `voice` tag needs.
- `sandermuller/project-boost-laravel` (`^1.5`) — the Laravel-application member of the boost family. It sits next to `laravel/boost`, takes over the agent-file fan-out, and reads `.config/boost.php`. That config carries repo-init's canonical remote skills (`$REPO_INIT_HOME/references/remote-skills.md`).
- `sandermuller/richter` (`^0.92`) — change-impact reports for agents. Step 7 configures it. See `$REPO_INIT_HOME/references/laravel-richter.md`.
- `hihaho/phpstan-rules` (`^4.4`), `hihaho/rector-rules` (`^1.7.3`), `sandermuller/laravel-fluent-validation-phpstan` (`^0.5.1`), `sandermuller/laravel-fluent-validation-rector` (`^1.21.1`) — the rule packs. The stubs in step 7 and the PHPStan preset configure them. See `$REPO_INIT_HOME/references/per-category-deps.md` "`laravel-project` rule packs".
- All shared deps from `$REPO_INIT_HOME/references/shared-dev-deps.md` minus anything Laravel installer already pulled. Read the freshly-generated `composer.json` to determine what's already there. Common already-installed by `laravel new`: `laravel/pint`, `nunomaduro/collision`, `phpunit/phpunit` (when test-framework=phpunit). Anything else from the shared list needs explicit `composer require --dev`: `laravel/pao`, `rector/rector`, `sandermuller/phpstan-preset` (`^2.4.3` — it brings PHPStan, `phpstan/extension-installer` and seven extensions; see shared-dev-deps.md "PHPStan preset dep"), `sandermuller/rector-preset` (`^2.9.1`), `symplify/phpstan-rules` (`^14.19`). (`laravel-project` does NOT take `sandermuller/package-boost-php` — `sandermuller/project-boost-laravel`, above, is its boost-family member.)

**Test framework** (default `phpunit` for laravel-project — Laravel ships PHPUnit by default; switching to Pest is a user opt-in):

- For PHPUnit: no extra package (Laravel includes `phpunit/phpunit`). In step 7, add `'testing' => ['backend_framework' => 'phpunit']` to `withConventions()` in `.config/boost.php`: the synced skills assume Pest.
- For Pest: no `rector.php` edit — `Preset::app()` turns on the PHPUnit composer-based set only when `pestphp/pest` is not installed. Add `pestphp/pest: ^5.0`, `pestphp/pest-plugin-arch: ^5.0`, `pestphp/pest-plugin-laravel: ^5.0`, `pestphp/pest-plugin-rector: ^5.0`, `pestphp/pest-plugin-phpstan: ^5.0`, `pestphp/pest-plugin-agent: ^5.0`. Pest 5 needs PHP `^8.4`, which the `^8.6` floor already exceeds. Note: switching from PHPUnit to Pest changes how `php artisan test` resolves; the user must `vendor/bin/pest --init` separately to migrate. In step 7, add `'pestphp/pest-plugin-rector'` to `tests.tooling_packages` in `config/richter.php`.

**Step 1 — raise `require.php`** (mandatory, and before any composer command). Hand-edit `composer.json`: `"require": { "php": "^8.6" }`. In the same edit, set `"license": "proprietary"`: `laravel new` writes `"MIT"`, and an application is not open source.

`laravel new` writes `"php": "^8.3"`. `laravel-project` floors at the newest stable PHP (`^8.6`; see `$REPO_INIT_HOME/references/version-defaults.md` "PHP"), and the canonical test stack needs at least `^8.4` — Pest 5 and PHPUnit 13 both require it (see `$REPO_INIT_HOME/references/version-defaults.md` "Pest"). Edit the `require.php` line in `composer.json` by hand before the require call, so one resolution sees the final floor. Leaving it at `^8.3` scaffolds an app whose `run-tests.yml` runs PHP 8.5 against a `^8.3` constraint — it installs, but the floor is fiction and the next `composer update` on an 8.3 machine resolves a different dependency set.

**Step 2 — allow-list the plugin dev deps** (mandatory — do not fold this into the require call):

```bash
composer config --no-plugins allow-plugins.phpstan/extension-installer true
# pest only:
composer config --no-plugins allow-plugins.pestphp/pest-plugin true
```

Unlike the package categories, `laravel-project` has no stub `composer.json` — the file comes from `laravel new`, whose `config.allow-plugins` allow-lists exactly two entries — `pestphp/pest-plugin` and `php-http/discovery` — and nothing else. `composer require --dev sandermuller/phpstan-preset` against that file installs `phpstan/extension-installer`, a plugin Composer isn't allowed to run: interactively it prompts, and in a non-interactive/CI run it hard-fails with `blocked-plugin`. Writing the allow-plugins entry first (`--no-plugins` so the config write itself can't trip the same block) makes the require call clean. If a key is already present as `false` — possible when this phase re-runs against a target someone hand-edited — that is an explicit denial, not a satisfied entry: surface it and ask before flipping it to `true`. This mirrors what every stub `composer.json` ships — see `$REPO_INIT_HOME/references/version-defaults.md` "Composer plugin allowlist".

Then the single batched call:

```bash
composer require --dev <pkg1> <pkg2> <pkg3> ...
```

Skip packages already in `composer.json`. On failure, consult `$REPO_INIT_HOME/references/composer-failure-modes.md`.

**Runtime deps** (`require`, not `require-dev`):

```bash
composer require zae/strict-transport-security "sandermuller/laravel-fluent-validation:^1.60.0"
```

`zae/strict-transport-security` carries the HSTS middleware the security canon appends in step 7. `sandermuller/laravel-fluent-validation` is the runtime half of the fluent-validation trio; application code calls `FluentRule`. When the app also
carries `spatie/laravel-health`, add
`spatie/security-advisories-health-check` and register
`SecurityAdvisoriesCheck::new()` in the health-check list. See
`$REPO_INIT_HOME/references/laravel-security-canon.md`.

### 6. Overlay our shared stubs (with prompts for conflicts)

**Skip per-file if:** the equivalent file already exists at the target path AND its contents match `$REPO_INIT_HOME/stubs/shared/<file>` after placeholder substitution (no literal `__VENDOR__` etc. remaining).

For each file in `$REPO_INIT_HOME/stubs/shared/`:

- If the file doesn't exist in cwd: copy it, substitute placeholders.
- If the file exists (Laravel installer wrote it): show diff, prompt: `w` write / `s` skip / `b` backup-and-write / `a` abort.

Likely conflicts:

- `.editorconfig` — Laravel ships its own. Ours overrides for strict utf-8 + lf + 4-space.
- `.gitattributes` — Laravel's is minimal; ours adds the package-boost managed block. **Use `managed-block` merge mode** (per `$REPO_INIT_HOME/references/upgrade-merge-modes.md`) — don't replace; insert our entries inside (or alongside) Laravel's content.
- `phpunit.xml` — already present from Laravel. **Skip ours** (Laravel's is more app-appropriate).
- `tests/Pest.php` — skip unless user opted into Pest in step 5.
- `.github/workflows/` — Laravel may have its own (`tests.yml`, etc.); ours adds `phpstan.yml`, `pint-check.yml`, `rector-check.yml`, `cache-prune.yml`, `zizmor.yml`, `update-changelog.yml`, plus the `.github/zizmor.yml` rule config. Pin any action in Laravel's own workflows that has a tag (`$REPO_INIT_HOME/references/version-defaults.md` "GitHub Actions pins"). Different filenames → no conflict; just add. Then set `php-version: '8.6'` in `phpstan.yml`, `pint-check.yml` and `rector-check.yml`: the shared stubs pin `8.4`, and this category is always `^8.6` (see `$REPO_INIT_HOME/references/version-defaults.md` "PHP version in CI workflows").
- `.github/dependabot.yml` — copy the shared stub, then add the `npm` entry from `$REPO_INIT_HOME/references/dependabot.md`, because Laravel ships a `package.json`.
- `.mcp.json` — `laravel/boost` writes this on install. If absent (user opted out of Boost), copy ours.
- `LICENSE` — **skip; do not copy.** The shared stub is the MIT licence, and an application is proprietary (`"license": "proprietary"`, set in step 5). `laravel new` ships no licence file. If the target already has an open-source `LICENSE` (an earlier scaffold copied the MIT stub, or repo-new 1.2.x wrote it), prompt to delete it. If `README.md` links to `LICENSE` or says this project is open source, prompt to update that text too. The stock Laravel README line about the framework's own MIT licence is not a claim about the project.
- `.config/boost.php` — **skip the shared one.** It is package-flavoured (package umbrellas in the allowlist, agents without Cursor). `laravel-project` copies its own `stubs/laravel-project/.config/boost.php` in step 7.

### 7. Overlay laravel-project-specific stubs

**Skip per-file if:** the file already exists at target path AND contents match the stub after placeholder substitution. For `README.append.md` specifically: skip if the README already contains the appended content (grep for a sentinel phrase like "Code-quality tooling" section heading).

For each file in `$REPO_INIT_HOME/stubs/laravel-project/`:

- `boost.json` — handle it BEFORE `.config/boost.php` below. `laravel/boost` writes this on install. Copy ours only when `boost.json`, `.config/boost.php`, and `.config/boost/boost.json.retired` are ALL absent (the user opted out of Boost on a first run). Once the wrapper config exists, the wrapper owns the sync: a missing `boost.json` is the archived state — a clean checkout lacks the gitignored archive too — so never copy the file back. The first successful `project-boost:sync` (step 9) archives it to `.config/boost/boost.json.retired`. That is intended: it stops `php artisan boost:update` (which `herd link` runs on its own) from re-seeding files that `project-boost-laravel` now owns.
- `.config/boost.php` — copy. **Skip if EITHER `.config/boost.php` OR a root `boost.php` already exists — never create both.** When one exists, apply the upgrade step in `$REPO_INIT_HOME/references/remote-skills.md` instead. Before the first sync, add to `withAgents()` every agent that `boost.json` lists and boost-core supports: the sync archives `boost.json` only when they are all adopted. Substitute `__SKILL_TAGS__` from the `skill-tags` knob per `$REPO_INIT_HOME/references/placeholder-rules.md`. When the app uses Pest, add `'pest'` to `withTags()`. For each of Livewire, Volt, Flux, Inertia and Wayfinder that the app does not install, exclude its skill (`BOOST11` in `$REPO_INIT_HOME/references/package-setup.md`; `php "$REPO_INIT_HOME/checklists/package-setup.php" .` prints the names). `withAllowedVendors()` is explicit, where `laravel/boost` alone picked up every package that ships its own boost skills: add each such installed package (`ls -d vendor/*/*/resources/boost`) except `laravel/boost`, which the wrapper injects.
- `phpstan.neon.dist`, `phpstan.php` — copy. `phpstan.php` calls `Preset::app()` from `sandermuller/phpstan-preset`, which finds the paths, the route files and the providers itself. See `$REPO_INIT_HOME/references/phpstan-config.md`.
- `config/richter.php` — copy. Set `default_base` to `origin/` plus the branch that pull requests will target (`git branch --show-current` on a fresh app), and empty `frontend.roots` when the app has no frontend source.
- `.mcp.json` — add the `richter` server from `$REPO_INIT_HOME/references/laravel-richter.md` "MCP server" next to the server that `laravel/boost` wrote. Never overwrite the file.
- The richter CI workflow is not part of this step. It is optional, and its stub lives outside this folder, in `$REPO_INIT_HOME/stubs/laravel-richter-ci/`. Offer it in "Print next steps".
- `rector.php` — copy + substitute `__PHP_VERSION_NEON__`. The stub calls `Preset::app(codingStyle: true, privatization: true, typeDeclarationDocblocks: true)`. The preset scans the folders that exist (never `database/migrations`) and adds `HihahoSetList::ALL` and the fluent-validation `ALL`, `POLISH` and `SIMPLIFY` sets. The stub configures five `hihaho/rector-rules` rules and adds `FluentValidationSetList::RULE_SET`, `SCHEMA` and `VALIDATED_INPUT`. See `references/rector-config.md` "`hihaho/rector-rules` wiring".
- `README.append.md` — append its content to the existing `README.md` (Laravel ships a README); never overwrite.
- `config/hsts.php` — copy. Byte-identical in all three reference apps; no substitution.
- `app/Http/Middleware/SecurityHeaders.php` — copy. The baseline header set.
- `tests/Feature/ApplicationIntegrityTest.php` — copy. Skip if the repo uses Pest; write the Pest equivalent of the same two assertions instead.
- `tests/Unit/Blade/InlinePhpDirectiveTest.php` — copy. Keep the path: the test finds the views directory with `dirname(__DIR__, 3)`. Skip if the repo uses Pest; write the Pest equivalent of the same scan instead.
- `.ai/rules/views.md` — copy. The `laravel/boost` path-scoped rule for Blade: use a `@php ... @endphp` block, never the inline `@php(...)` directive. Pint does not format Blade, so the test above is the enforcement. Then add the row `| resources/views/**/*.blade.php | .ai/rules/views.md |` to `.ai/rules/index.md` (`append-only`). Create the index in the `laravel/boost` format when it is absent — `# Project Rules Index`, the "find the row whose globs match" line, and a `| Applies to | Rule file |` table.
- The local Sentry receiver is not part of this step. Its stubs live in `$REPO_INIT_HOME/stubs/laravel-local-sentry/`, outside this folder, because a fresh app has no `sentry/sentry-laravel`. repo-init never adds that package. When the app gets it later, the upgrade phase applies `$REPO_INIT_HOME/references/laravel-local-sentry.md`.

Then apply the security canon that is NOT a whole-file copy — see
`$REPO_INIT_HOME/references/laravel-security-canon.md`:

- The session config `laravel new` already wrote — set `encrypt`, `secure`,
  `http_only`, `partitioned` to the literal `true`; set the `cookie` name to
  `session_<slug>_partitioned` plus the non-production environment suffix. Ask
  the user whether the app is framed cross-origin: `same_site => 'lax'` (default)
  or `'none'` (embedded). Keep the framework comment blocks.
- `bootstrap/app.php` — append `SecurityHeaders::class` and
  `Zae\StrictTransportSecurity\Middleware\L5\StrictTransportSecurity::class`
  via `$middleware->append([...])`, not `->web()`.
- `.env.example` — REMOVE any `SESSION_ENCRYPT` line, and never add
  `SESSION_SECURE_COOKIE`. Both are real framework knobs
  (`vendor/laravel/framework/config/session.php` reads
  `env('SESSION_ENCRYPT', false)`), which is exactly why they must not survive
  in a project whose published config hard-codes the value — the line reads as a
  knob that no longer does anything.

Substitute placeholders.

### 8. Extend `.gitignore` with project-only extras

Add lines (`append-only` mode — never reorder/remove existing):

```
/public/build
/public/hot
/public/storage
/storage/pail
_ide_helper.php
_ide_helper_models.php
.phpstorm.meta.php
```

Dedupe — don't add a line that's already there.

### 9. Sync AI assets

**Skip if:** `.claude/skills/security-audit/SKILL.md` exists, `CLAUDE.md` holds only an `@AGENTS.md` import (or is absent), and both `composer.json` arrays below already hold the guarded entry.

`laravel-project` runs two boost tools side by side. `laravel/boost` (from `laravel new --boost`) keeps the MCP server and its bundled Laravel skills. `sandermuller/project-boost-laravel` (step 5) takes over the agent-file fan-out, so tag filtering and the canonical remote skills apply to the app too.

1. Add the auto-sync entry to `post-install-cmd` and `post-update-cmd` in `composer.json`. Copy the dev-mode-guarded one-liner verbatim from `$REPO_INIT_HOME/references/composer-scripts.md` (`laravel-project` section). It is an ENTRY in each array, never the whole key — keep the skeleton's `vendor:publish` handler in `post-update-cmd`.
2. Run the first sync:

   ```bash
   php artisan project-boost:reconcile   # after `laravel new --boost`: CLAUDE.md / AGENTS.md hold laravel/boost-seeded guidance
   php artisan project-boost:install     # instead, when no agent file exists yet (the --no-boost path)
   ```

   `project-boost:reconcile` backs the seeded files up to `.boost-reconcile/`, runs `project-boost:sync`, and replaces `CLAUDE.md` with an `@AGENTS.md` import. On a fresh scaffold the backup holds only `laravel/boost`'s own text — delete `.boost-reconcile/`.
3. Confirm `.claude/skills/security-audit/SKILL.md` exists, `boost.json` is gone (archived to `.config/boost/boost.json.retired`), and `AGENTS.md` carries the `voice` guideline from `sandermuller/boost-skills`.

From here on, sync with `php artisan project-boost:sync`. Never run `php artisan boost:update`, `php artisan boost:install` without `--mcp`, or the bare `vendor/bin/boost sync` — each one bypasses or races the wrapper. See the `project-boost-laravel` configuration guide, "Things to avoid".

If repo-init is also installed in this project locally (escape hatch, rare), its skill propagates here too via the global user-scope sync.

### 10. Bring the Laravel skeleton up to the canonical checks

**Skip if:** `vendor/bin/rector process --dry-run` and `vendor/bin/pint --test` report no changes, and `vendor/bin/phpstan analyse` reports no errors.

The skeleton that `laravel new` writes does not pass the canonical `rector.php`, `pint.json` and PHPStan config. Fix these lines first. Leave a line alone when it does not match, because a newer skeleton can already be different.

1. `app/Models/User.php`: split `use HasFactory, Notifiable;` into `use HasFactory;` and `use Notifiable;`. Keep the `/** @use HasFactory<UserFactory> */` docblock above `use HasFactory;`. Rector splits the line too, but it drops the docblock and then the `UserFactory` import.
2. `config/filesystems.php`: cast the `rtrim()` argument, `rtrim((string) env('APP_URL', 'http://localhost'), '/')`.
3. `database/factories/UserFactory.php`: change the `definition()` docblock to `@return array<model-property<User>, mixed>`.

Then run `vendor/bin/phpstan analyse` once, so it writes `.config/named-arguments-manifest.json`. Then run `vendor/bin/rector process` and `vendor/bin/pint`, in that order. Commit the manifest with the rest of the scaffold. The preset ignores the unfiltered `array_filter()` calls in `config/app.php` and `config/database.php`, and the skeleton's `assertTrue(true)`, so they need no edit.

### 11. Run post-bootstrap verification

Open `$REPO_INIT_HOME/checklists/post-bootstrap-verification.md`.

Additionally for laravel-project:

```bash
php artisan --version          # confirm Laravel installed cleanly
php artisan test               # smoke-test the default test suite
composer phpstan-simplified    # PHPStan baseline pass
```

### 12. Print next steps

```
✓ Bootstrap done for {vendor}/{name} (laravel-project).

Next:
- Edit .env (copy .env.example if .env doesn't exist): set APP_NAME, APP_URL, DB_*, MAIL_*.
- Run `php artisan migrate` to set up the database.
- Run `composer dev` to start the dev server (or `php artisan serve` for just the web app).
- Set up the GitHub remote — ask the user whether `--public` or `--private` first (Laravel apps are commonly private but not always): `gh repo create {vendor}/{name} --public|--private --source=. --remote=origin --push`.
- After the push, turn on Dependabot alerts and security updates (`references/dependabot.md` "Repository settings"). Then check that its first jobs succeed ("Check that it works"). Without this, a security fix does not arrive on time.
- Run `composer qa` to confirm baseline passes.
- Optional: add the richter report workflow for pull requests (`references/laravel-richter.md` "CI workflow").
- Optional: make CI cheaper and faster (`references/ci-costs.md`), for example with MySQL and Redis as background steps.
- Run `composer phpstan` before `composer rector` after a change: PHPStan writes the named-argument manifest that Rector reads. Commit `.config/named-arguments-manifest.json`.

Want to run an audit next (`phases/audit-laravel-project.md`), or are you done with repo-init for now?
```

## What's next

- User wants to keep working: open `$REPO_INIT_HOME/phases/audit-laravel-project.md`.
- User is done: nothing to remove (repo-init lives globally, not in this target).

## Idempotency invariants (RQ41 contract)

Re-running this phase against a target where all steps' post-conditions are already met must be a no-op: no `laravel new`, no `composer require`, no stub overwrites, no `project-boost:sync`. Steps 1, 3, 4, 10, 11 are read-only and always run. Steps 2, 5-9 have explicit `Skip if:` preconditions.

Tested in CI via `check-bootstrap-idempotency.sh`.

## Common issues

- **`laravel new --boost` flag not recognized**: installer version too old (pre-5.x). `composer global update laravel/installer`, then retry. As a last resort, omit `--boost` and let §5 install `laravel/boost` via `composer require` after the skeleton lands.
- **PHPUnit + Pest both installed by accident**: pick one. Remove the other with `composer remove --dev <the wrong one>`. Pest is the harder one to remove (also touches `tests/Pest.php`).
- **`composer dev` fails**: this depends on the `dev` script in composer.json (concurrent server + queue + pail + vite). If Vite isn't set up, edit the script or run pieces individually.
