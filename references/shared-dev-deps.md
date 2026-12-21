# Shared dev deps

Universal `require-dev` list applied to every category (with per-category exclusions listed below).

## Shared list

```
laravel/pao
laravel/pint
phpstan/phpstan-phpunit
rector/rector
sandermuller/phpstan-preset   # ^2.4 — requires PHPStan and the rule packs below; see phpstan-config.md
sandermuller/rector-preset    # ^2.9.1 — each release caps rector/rector at its own minor; see rector-config.md
symplify/phpstan-rules        # ^14.19 — see "Symplify formatter dep" below
nunomaduro/collision
orchestra/testbench
sandermuller/boost-skills    # floor ^2.27.0 — the version that ships the voice guideline the always-on `voice` tag needs
```

The boost-family umbrella (`sandermuller/package-boost-php` / `package-boost-laravel`) is **NOT** in this shared list — it is assigned per category. See `per-category-deps.md` → "boost-family umbrella".

Test-framework split (`test-framework=pest|phpunit`):

- **`pest`** adds: `pestphp/pest: ^5.0`, `pestphp/pest-plugin-arch: ^5.0`, `pestphp/pest-plugin-rector: ^5.0`, `pestphp/pest-plugin-phpstan: ^5.0`, `pestphp/pest-plugin-agent: ^5.0`. Laravel categories also add `pestphp/pest-plugin-laravel: ^5.0`. Pest 5 requires PHP `^8.4`, which every category now floors at or above. `mrpunyapal/rector-pest` is NOT canonical any more; `pestphp/pest-plugin-rector` replaces it.
- **`phpunit`** adds: `phpunit/phpunit`.

## Why these

- `laravel/pao` — agent-optimized output for phpunit/pest/pint/phpstan/rector/paratest. Framework-agnostic. Its own floor is `^8.3`, below every floor repo-init now scaffolds (see `version-defaults.md`).
- `laravel/pint` — code formatter.
- `phpstan/phpstan-phpunit` — PHPUnit rules and types. The preset does not require it, because a repo without PHPUnit does not need it.
- `rector/rector` — automated refactoring.
- `sandermuller/phpstan-preset` — the shared PHPStan config. Every stub `phpstan.php` calls `Preset::app()` or `Preset::package()`. The preset requires `phpstan/phpstan`, `phpstan/extension-installer`, `phpstan/phpstan-strict-rules`, `phpstan/phpstan-deprecation-rules`, `tomasvotruba/type-coverage`, `tomasvotruba/cognitive-complexity` and `spaze/phpstan-disallowed-calls`, so this list does not name them. Its major and minor follow `phpstan/phpstan` (preset 2.4.x requires `~2.4.0`). The constraint is `^2.4`, so `composer update` moves the preset and PHPStan to a new minor together, once the preset releases it. A repo may keep its own constraint that holds one of those packages below a version the preset allows, such as `~1.2.0`: removing it can change which errors PHPStan reports. See `phpstan-config.md`.
- `sandermuller/rector-preset` — the shared Rector config. Every stub `rector.php` calls `Preset::app()` or `Preset::package()`; the preset owns the cache, the parallel workers, the prepared sets, the shared skips and the extension sets. Its major and minor follow `rector/rector`, and each release caps Rector at its own minor (preset 2.9.x requires `rector/rector: ~2.9.2`). The constraint is `^2.9.1`, so `composer update` moves the preset and Rector to a new minor together, once the preset releases it. See `rector-config.md`.
- `symplify/phpstan-rules` — adds the symplify error formatter (`phpstan-simplified` script) AND the rules the preset registers when the package is installed. See "Symplify formatter dep" below and `phpstan-config.md` → "Symplify rules".
- `nunomaduro/collision` — better error output in CLI.
- `orchestra/testbench` — package-category test bootstrap (no longer required for AI sync; boost-core's standalone bin handles that). On a Pest 5 repo the constraint is `^11.0` only — testbench 10 pins `symfony/process: ^7.2` and Pest 5 needs `^8.1`, so the pair cannot install. See `pest-vs-phpunit.md` → "Pest 5 and orchestra/testbench".
- `sandermuller/boost-skills` — the boost-skills skill library (generic dev-workflow skills: code-review, bug-fixing, write-spec, evaluate, …). Synced via boost-core; the active subset is filtered by the `withTags()` call in `.config/boost.php`. **Canonical floor `^2.27.0`** — it is the version verified to ship `resources/boost/guidelines/voice.md` plus its `.boost-tags.yaml` `voice` mapping, which the always-on `voice` tag needs; a lower resolved version makes that tag a silent no-op. See `placeholder-rules.md` (`__SKILL_TAGS__`). `laravel-project` takes it too: `sandermuller/project-boost-laravel` syncs it next to the injected `laravel/boost` skills. `skill-bundle` hand-lists it in its own `mandatory.require-dev` because it opts out of the shared list (`consumes-shared-dev-deps: false`).

The boost-family umbrella is assigned **per category** — see the line above the "Why these" heading and, for the full mapping + the `config.allow-plugins` rule, `per-category-deps.md` → "boost-family umbrella" (its single source of truth).

## Symplify formatter dep (single source of truth)

`symplify/phpstan-extensions` was **abandoned upstream** at 12.0.2 (Nov 2025). Its features (the `symplify` error formatter used by the `phpstan-simplified` script, plus return-type extensions) were merged into `symplify/phpstan-rules` **14.11.0** (Jun 2026). The merged release is a drop-in for that usage: `--error-format symplify` works unchanged via `phpstan/extension-installer`.

Canonical dep: **`symplify/phpstan-rules: ^14.19`**, unconditionally. It requires PHPStan `^2.3`. Every category repo-init scaffolds floors at `^8.4` or higher (see `version-defaults.md`), so there is no second branch. A constraint that can resolve below 14.11 does NOT satisfy the line — those versions ship no error formatter and `phpstan-simplified` breaks. The floor is 14.19, not 14.11: 14.17 turns on all its rule sets by default, 14.19 adds the default-on `modern` and `collections` sets, and the preset turns all ten off with `parameters.symplify`, keys that older versions reject. The preset refuses a version below 14.19 with a Composer `conflict`. See `phpstan-config.md` "Symplify rules".

`symplify/phpstan-extensions` in `require-dev` is NON-CANONICAL on any repo. Upgrade: `composer remove --dev symplify/phpstan-extensions && composer require --dev symplify/phpstan-rules:^14.19`. The formatter needs no config change (`phpstan-simplified` keeps `--error-format symplify`). The rule sets do: on the preset they need nothing, because the preset turns them off. A repo with a hand-written config adds the `parameters.symplify` block in the same pass — see `upgrade-merge-modes.md` (`notify-only` exception) and `phpstan-config.md` "Symplify rules".

`laravel-project` gets `symplify/phpstan-rules` from this line too. Up to repo-init 1.23, its `--with-hihaho-rules` opt-in also listed the package.

## Type-perfect dep (single source of truth)

`rector/type-perfect` was **abandoned upstream**, replacement `tomasvotruba/type-coverage`. `tomasvotruba/type-coverage` **2.3.0** absorbed type-perfect's rules — its `extra.phpstan.includes` now lists `packages/type-perfect/config/extension.neon` alongside its own `config/extension.neon`.

That makes the two packages mutually exclusive. With both installed, `phpstan/extension-installer` includes type-perfect's `extension.neon` **twice** (once from each package) and PHPStan aborts at boot on the duplicate service (`MethodNodeAnalyser` registered twice). This is a hard failure — PHPStan does not start at all.

Canonical: **`tomasvotruba/type-coverage` 2.3 or later and NO `rector/type-perfect`**, unconditionally. `sandermuller/phpstan-preset` requires `tomasvotruba/type-coverage: ^2.3.6` and declares a Composer `conflict` with every `rector/type-perfect` version, so a repo on the preset cannot install the broken pair. A repo with a hand-written config needs `^2.3` rather than `^2.2`, or resolution can land on 2.2.2, which registers no `type_perfect` params and fails boot the other way. The preset sets `type_perfect` itself.

Rules derived from this:

- **Audit**: `rector/type-perfect` anywhere in `require-dev` is **HIGH severity** — PHPStan will not boot on any PHP 8.4+ runner once type-coverage resolves to ≥ 2.3. Every repo scaffolded before this rule landed is in that state.
- **Upgrade (ATOMIC)**: `composer remove --dev rector/type-perfect --no-update` then `composer require --dev tomasvotruba/type-coverage:^2.3`. The `--no-update` is what makes it **one resolution** — the removal is a pure `composer.json` edit, so `vendor/` never holds both packages. A plain `composer remove` first resolves immediately and leaves `parameters.type_perfect:` unregistered while type-coverage is still `< 2.3`, which fails boot the other way. This migration must run BEFORE the phase's MISSING-dev-deps step, which would otherwise raise type-coverage to `^2.3` while type-perfect is still installed and *create* the broken pair.

## Per-category exclusions

When a category puts a package in its `require` (per `per-category-deps.md`), it must be REMOVED from the shared dev-deps install for that category — Composer rejects a package being in both `require` and `require-dev`.

| Category | Drop from shared list | Because added to `require` |
|---|---|---|
| `rector-extension` | `rector/rector` | `rector/rector: ^2` |
| `phpstan-extension` | `phpstan/phpstan` (bare) — `sandermuller/phpstan-preset` and `phpstan/phpstan-phpunit` stay | `phpstan/phpstan: ^2` |
| `laravel-package` (sub-flag `hihaho-package-tools-flavoured`) | (none — `spatie/laravel-package-tools` isn't in shared) | `spatie/laravel-package-tools` |
| Others | (none) | — |

Note: the shared list above does not directly include bare `phpstan/phpstan`. It enters transitively via `sandermuller/phpstan-preset`, which requires `phpstan/phpstan: ~2.4.0`. `phpstan-extension` also lists it in `require`, because the extension needs PHPStan at runtime (see `per-category-deps.md`).

## Audit honours exclusions

A `rector-extension` repo with `rector/rector` in `require` and absent from `require-dev` is **correct**, not MISSING. Same for `phpstan/phpstan` in `phpstan-extension`.

## Audit verification protocol (MANDATORY)

**The agent MUST check each package line-by-line, not skim.** Real audits have missed `laravel/pao` (and similar) because the agent read the section structure and assumed compliance instead of verifying each entry.

Required protocol for the `## MISSING dev deps` section of every audit phase:

1. **Read the target's `composer.json` `require-dev` block once.** Extract package names into a set.
2. **For each bullet in the canonical list** (shared + category-mandatory + test-framework, minus per-category exclusions): explicitly state "PRESENT" or "MISSING" against the extracted set. Don't aggregate ("looks fine") — call each one out by name.
3. **Print a verification line** in the audit report listing every MISSING entry. If none are missing, print "all required dev-deps present (N/N checked)" with the count.
4. **Do NOT trust visual scanning.** If the canonical list has 16 entries and you only mentioned 8 in your response, you skipped half. The check is mechanical: 1 bullet = 1 explicit verdict.

This protocol applies regardless of category. Per-category exclusions (above) trim the canonical list BEFORE this check runs — once trimmed, every remaining bullet gets verified.
