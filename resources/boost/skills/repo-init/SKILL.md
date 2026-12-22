---
name: repo-init
description: Bootstrap or upgrade a repo with the canonical Sander/hihaho dev setup. Triggers when the user says "set up this repo", "scaffold a new package", "audit this repo against the standard", "upgrade tooling here", or "set up a new Laravel project / package / phpstan extension / rector extension".
---

# repo-init

Routes the agent through a fixed entry flow, then to the right per-(category × mode) phase file. All phases, checklists, references, and stubs live in `$REPO_INIT_HOME` — read them in place.

## Pre-flight (run once per session)

Before any phase:

1. **Resolve `REPO_INIT_HOME`**:
   - Run `composer global config home` to get the global Composer dir.
   - Compute `REPO_INIT_HOME=<composer-global-home>/vendor/sandermuller/repo-init` and **remember the absolute path** for the rest of the session.
   - If your shell tool spawns a fresh subshell per command (Claude Code default): **inline-substitute the absolute path** in every subsequent command (e.g. `cat /Users/<u>/.composer/vendor/sandermuller/repo-init/phases/bootstrap-laravel-package.md` instead of `cat $REPO_INIT_HOME/phases/...`). The `$REPO_INIT_HOME` shorthand used throughout phase files / references is a documentation convention — substitute it before running shell commands.
   - Verify `<resolved-REPO_INIT_HOME>/SPEC.md` exists.
   - **Escape hatch**: if `./vendor/sandermuller/repo-init/SPEC.md` exists in the target cwd, use that path instead (project-local install shadows global).
2. **If `REPO_INIT_HOME/SPEC.md` is missing**: tell the user:
   > Repo-init isn't installed. Run `composer global require sandermuller/repo-init` to install it (one-time, machine-wide). Then ask me again.
   And stop.
3. **Verify skill is synced to user-level dir**: check `~/.claude/skills/repo-init-user/SKILL.md` exists. `composer global exec -- boost sync --scope=user --all` publishes it to a flat `~/.{agent}/skills/<skill>-user/` directory. If it does not exist, run the sync:

   ```bash
   composer global exec -- boost sync --scope=user --all
   ```

   (Propagates into `~/.claude/skills/`, `~/.cursor/skills/`, `~/.amp/skills/`, etc.)
4. Proceed to the routing flow below.

## Decide intent

Three modes:

- **Bootstrap** — new repo, about to create or fill an empty directory.
- **Audit** — existing repo, list gaps against the canonical setup. Read-only.
- **Upgrade** — existing repo, apply fixes. Re-runs the audit first.

If unclear from the user's prompt, ask.

## Decide category

For bootstrap, ask the user which category. For audit/upgrade, read the target's `composer.json` and follow `$REPO_INIT_HOME/references/detection-rules.md`.

Seven categories:

| Category | Detection signal |
|---|---|
| `laravel-project` | `type: project` + `laravel/framework` in `require` |
| `phpstan-extension` | `type: phpstan-extension` OR `extra.phpstan.includes` |
| `rector-extension` | `type: rector-extension` OR `extra.rector.includes` |
| `laravel-package` | `type: library` + (`extra.laravel.providers` OR `illuminate/*` OR `socialiteproviders/manager` OR `spatie/laravel-package-tools`) |
| `composer-plugin` | `type: composer-plugin` |
| `skill-bundle` | `type: library` + `sandermuller/boost-core` in `require` (ships `resources/boost/skills/`, no `src/`) |
| `php-package` | `type: library` + none of the above |

Sub-flags for `laravel-package`:

- If `spatie/laravel-package-tools` is in `require`: use the `laravel-package-spatie` stub variant (hihaho-style). Otherwise use `laravel-package` (sander-style).
- If `filament/filament` is in `require` OR user wants a Filament plugin: bootstrap routes to `phases/bootstrap-filament-plugin.md` instead. Audit / upgrade fall through to laravel-package phases.
- If `laravel/nova` is in `require` OR user wants a Nova tool: bootstrap routes to `phases/bootstrap-nova-tool.md`. Audit / upgrade fall through to laravel-package phases.

Sub-flags for `composer-plugin`:

- **`command-provider`** — plugin class implements `Capable` AND `getCapabilities()` returns `CommandProvider`. Audit verifies the provider class exists and commands extend `Composer\Command\BaseCommand` (or adapter pattern).
- **`event-subscriber`** — plugin class implements `EventSubscriberInterface`. Audit verifies subscribed events are valid `ScriptEvents` constants.
- **`boost-skill-provider`** — `resources/boost/skills/` dir present. Treated as informational; boost-core handles discovery.

Ambiguous → ask the user.

## Open the phase file

Read `$REPO_INIT_HOME/phases/<mode>-<category>.md` end-to-end. Follow it top-to-bottom. Don't improvise — every step you need is in the file.

## Knobs to collect (bootstrap mode)

Before opening a bootstrap phase, gather these. Skill prompts the user for any you can't infer.

- `vendor` (e.g. `sandermuller`, `hihaho`, custom) — required.
- `name` (kebab-case) — OPTIONAL. If provided, scaffold into `./<name>/`; if absent, scaffold into cwd (which must be empty modulo `.git/`). If cwd-empty precondition fails, stop and ask for a `name`.
- `php` — packages default `8.4`, accepted `8.4`, `8.5`, `8.6`. `laravel-project` takes `8.6` only. `8.3` and below rejected. See `$REPO_INIT_HOME/references/version-defaults.md` "PHP".
- `laravel` (laravel-package only) — default `^12.0||^13.0`. (Laravel 11 is not supported: `laravel/pao` 1.0.5+ conflicts with `laravel/framework` below 12.)
- `test-framework` — default `pest` for vendor `sandermuller`, `phpunit` for vendor `hihaho`. `phpstan-extension` always `phpunit`. `laravel-project` defaults to `phpunit` for every vendor; Pest is a user opt-in.
- `skill-tags` — the `sandermuller/boost-skills` tags to activate in the scaffolded `.config/boost.php`. **Walk the user through this interactively** — present `php`, `frontend`, `github`, `jira` as a checklist and let them confirm/adjust; do not silently auto-config. Pre-select sensible defaults by category: php-package / laravel-package / phpstan-extension / rector-extension / composer-plugin / skill-bundle / laravel-project pre-select `php`; add `frontend` for a frontend-facing package; `github` / `jira` are opt-in. Picking none is valid. The chosen tags fill the `__SKILL_TAGS__` placeholder inside the array argument of `->withTags(['voice'__SKILL_TAGS__])` in `.config/boost.php`, each rendered with a leading comma (e.g. `, 'php', 'jira'` → `->withTags(['voice', 'php', 'jira'])`); none → the placeholder is empty and the line reads `->withTags(['voice'])` (the universal boost-skills skills still sync). **`voice` is not part of this picker** — the stub hard-codes it, every scaffolded repo keeps it, and it never appears in the checklist (see `references/placeholder-rules.md`). `withTags()` takes an array, not variadic arguments. `laravel-project` uses the same knob for its own `stubs/laravel-project/.config/boost.php`, whose line reads `->withTags(['voice', Tag::Laravel__SKILL_TAGS__])` — `laravel` is hard-coded there, so never offer it.

## Fast path: the `repo new` CLI

`sandermuller/repo-new` (`composer global require sandermuller/repo-new`) does the mechanical part of a bootstrap — stubs, placeholders, `composer install` / `require` — in one command. Use it when all of these are true:

- `repo --version` prints `repo-new 1.2.0` or later. Older versions write broken scaffolds against this repo-init.
- The user gave a `name`. `repo new` needs one for package categories, so a scaffold into cwd stays on the manual path.
- The category is one of `laravel-project`, `laravel-package`, `php-package`, `phpstan-extension`, `rector-extension`, `composer-plugin`, `skill-bundle`. `filament-plugin` and `nova-tool` stay on the manual path.

Collect the knobs above first, then pass them as flags:

```bash
repo new <name> --type=<category> --vendor=<vendor> --description="<one line>" \
    --php=<php> --test-framework=<pest|phpunit> --skill-tags=<php,jira> -n
```

| Knob | Flag |
|---|---|
| `name` | positional `<name>` |
| `php`, `laravel`, `test-framework`, `skill-tags` | `--php`, `--laravel`, `--test-framework`, `--skill-tags` (comma-separated, never `voice`) |
| laravel-package stub variant (sander / spatie) | `--variant=sander\|spatie` |
| health checks (laravel-project) | `--with-health-checks` |
| hihaho rule packs (laravel-project) | no flag. The packs are mandatory, so `repo new` installs them from `per-category-deps.yml` for every vendor. `--with-hihaho-rules` is deprecated. repo-new before 1.3.3 is the exception: pass `--no-with-hihaho-rules` there, because it looks for config hints the stubs no longer carry. |
| Laravel-aware (phpstan / rector extension) | `--laravel-aware` |
| composer-plugin shape | `--plugin-shape=command-provider\|event-subscriber\|both\|none` |

`repo new --help` lists every flag. Do not pass `--commit`: the user decides when to commit.

Then `cd <name>` and open `$REPO_INIT_HOME/phases/bootstrap-<category>.md`. `repo new` already created the target, so skip every target-directory check and step: the "Target-dir verification" section of `checklists/preflight.md`, the phase's `mkdir <name>` / `cd <name>` / empty-cwd check, and `laravel new` for `laravel-project`. The non-empty directory is expected. Run every other step. Each has a skip-if-done guard, so on a complete scaffold the phase only verifies the result and prints the next steps. Fix anything it reports as missing.

If `repo` is not on PATH or is older than 1.2.0, use the manual path below. If `repo new` exits non-zero:

- It wrote nothing → remove the empty `<name>/` directory if `repo new` created one, then use the manual path below.
- It wrote files → treat the target as a partial scaffold. Run the phase the same way as above; the skip-if-done guards resume where `repo new` stopped. Report the `repo new` error to the user.

Say which path ran in the summary.

## Greenfield package bootstrap (no composer.json yet)

For `bootstrap-laravel-package`, `bootstrap-php-package`, `bootstrap-phpstan-extension`, `bootstrap-rector-extension`, `bootstrap-composer-plugin` in a brand-new dir:

1. Apply target-dir rule: `mkdir <name> && cd <name>` if `name` was provided; otherwise verify cwd is empty modulo `.git/`.
2. Open `$REPO_INIT_HOME/phases/bootstrap-<category>.md` and follow it. The phase's first step copies a stub `composer.json` from `$REPO_INIT_HOME/stubs/<category>/` directly into cwd — no `composer init` prelude needed.

For `bootstrap-laravel-project`, `laravel new <name>` (or `laravel new .` if `name` absent) creates the dir + Laravel skeleton in step 1; step 2 layers our additions on top.

**No `composer require --dev sandermuller/repo-init` step is needed in the target repo.** Repo-init lives globally; the target stays clean.

## After every phase: what's next

Phase files end with a "What's next" prompt. Typical:

> Bootstrap done. Want to run an audit next, or are you done with repo-init for now?

There's nothing to "remove" from the target — repo-init was never installed there. The skill simply stops.

## Safety rails the agent must honour

All documented in phase files; summary:

- **Per-category never-touch list** (`$REPO_INIT_HOME/checklists/per-category-never-touch.md`) — `config/auth*.php`, `app/Policies/`, `.env*`, `.git/`, `vendor/`, `node_modules/`. Always honoured.
- **Git-dirty guard** (audit + upgrade modes only) — run `git status --porcelain` before any write; skip paths whose 2-character status prefix indicates modified/added/untracked state (`MM`, `??`, or a single `M`/`A` in either column). Bootstrap exempts itself because cwd-must-be-empty is the precondition.
- **larastan vs phpstan exclusivity** — never `composer require` both in the same call. `calebdw/phpstan-laravel` can take the place of larastan; never install both. Phase files spell out which is right per category.

## Updating repo-init

```bash
composer global update sandermuller/repo-init
```

A global update does not re-sync the user-level skill. Run the sync after every update:

```bash
composer global exec -- boost sync --scope=user --all
```

## Project-local install (escape hatch)

If a user wants to pin a specific repo-init version per project:

```bash
composer require --dev sandermuller/repo-init
```

The skill's pre-flight detects this and uses the project-local install as `REPO_INIT_HOME` (shadowing the global install). Self-removal then becomes `composer remove --dev sandermuller/repo-init` for that target.
