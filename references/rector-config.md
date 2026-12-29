# Rector config

The `rector.php` shape per category. This file and `stubs/*/rector.php` must
agree, and both must agree with the `phases/*-<category>.md` files. A
disagreement between them is a defect to trace and fix, not a precedence
question — either side can be the stale one.

## The preset

Every stub builds on `sandermuller/rector-preset`, a shared `require-dev`
dependency (see `shared-dev-deps.md`). Its version follows Rector's minor, and
each release caps Rector at that minor: preset 2.9.x requires
`rector/rector: ~2.9.2`. Projects require the preset with `^2.9.1`, so
`composer update` moves the preset and Rector to a new minor together. A
`~X.Y.Z` constraint holds both on one minor. The preset's own README
(`vendor/sandermuller/rector-preset/README.md`) is the full reference; this file
records what repo-init relies on.

| Category | Stub |
|---|---|
| `laravel-project` | `Preset::app(codingStyle: true, privatization: true, typeDeclarationDocblocks: true)` |
| every other category | `Preset::package()` |

Each stub then adds `->withPhpSets(php__PHP_VERSION_NEON__: true)`. The
`laravel-project` stub also configures five `hihaho/rector-rules` rules and adds
three laravel-fluent-validation sets (see "hihaho/rector-rules wiring" and
"laravel-fluent-validation sets" below). The package stubs add nothing else. A
project adds its configured rules and its own skips to the result.

The preset sets up, in both presets:

- `withCache()` with `.cache/rector`, and the container cache in
  `.cache/phpstan` (the `tmpDir` of the canonical PHPStan config). It
  creates that directory, so the stub needs no `mkdir` line.
- CPU-aware `withParallel()`, `withMemoryLimit('3G')`, `withImportNames()`,
  `withAttributesSets()` and `withFluentCallNewLine()`.
- One `withPreparedSets()` call. `package()` turns on `deadCode`,
  `codeQuality`, `codingStyle`, `typeDeclarations`, `typeDeclarationDocblocks`,
  `privatization`, `rectorPreset` and `phpunitCodeQuality`. `app()` leaves
  `codingStyle`, `typeDeclarationDocblocks` and `privatization` off; the
  laravel-project stub turns them on. `carbon` is on only when `nesbot/carbon`
  is installed. A preset never passes the deprecated `instanceOf`, `if` or
  `earlyReturn` arguments.
- The paths that exist: `app`, `src`, `config`, `routes`,
  `database/factories`, `database/seeders`, `tests`, `workbench`, `bootstrap`.
  `database/migrations` is never scanned, and `bootstrap/cache` and `.cache`
  are skipped.
- The sets of the installed Rector extensions: the five rector-laravel sets
  (`LARAVEL_CODE_QUALITY`, `LARAVEL_ARRAYACCESS_TO_METHOD_CALL`,
  `LARAVEL_COLLECTION`, `LARAVEL_CONTAINER_STRING_TO_FULLY_QUALIFIED_NAME`,
  `LARAVEL_FACADE_ALIASES_TO_FULL_NAMES`), `PestSetList::CODING_STYLE` from
  `pestphp/pest-plugin-rector`, `HihahoSetList::ALL` and the
  laravel-fluent-validation sets. "rector-laravel: standalone or bundled" below says
  when the preset adds the rector-laravel sets.
- `withComposerBased()`: `app()` turns on the set of each installed framework
  (Laravel, Symfony, Doctrine, Twig). Both presets turn on the PHPUnit set only
  when `phpunit/phpunit` is installed and `pestphp/pest` is not, because a Pest
  suite has no `TestCase` classes. `package()` never turns on the Laravel set by
  itself: Rector binds those rules to the installed Laravel version, and a
  package supports a range.

Do not call `withPreparedSets()` or `withCache()` again in a stub.
`withPreparedSets()` only adds sets, so turn a set off with its preset
parameter. `withCache()` resets the container cache directory.

The test-framework variant needs no `rector.php` edit: the preset reads the
installed test framework.

## rector-laravel: standalone or bundled

Rector 2.9.5 and later bundle `driftingly/rector-laravel` and conflict with the
standalone package. The class names stay the same (`RectorLaravel\...`). The bundled
copy is canonical, and bootstrap installs no standalone package. The Laravel stubs
require `rector/rector: ^2.9.6`, because 2.9.5 crashes on a first-class callable with
a name such as `on`, for example `Foo::on(...)`.

| | Bundled (canonical) | Standalone |
|---|---|---|
| Installed `rector/rector` | 2.9.5 or later | 2.9.4 or older |
| `driftingly/rector-laravel` | absent | `^2.7.3` in `require-dev` |
| `sandermuller/rector-preset` | `^2.9.1`; 2.9.0 drops the Laravel sets | any 2.9 release |

The standalone package still works, but it holds Rector at 2.9.4. The upgrade offers
the move, and a repo whose user declines it keeps the package. Never add the
standalone package next to Rector 2.9.5 or later: Composer refuses it, or downgrades
Rector to 2.9.4 when the command has `-W`.

The preset adds the five Laravel sets from the bundled copy in these cases:

- `Preset::app()`: when `laravel/framework` is installed.
- `Preset::package()`: when `extra.laravel` in `composer.json` lists `providers` or
  `aliases`. An installed `laravel/framework` is not enough there, because Testbench
  installs it, and the sets rewrite plain PHP such as `unlink()` to a facade.

A package without package discovery whose code always runs inside Laravel lists the
sets in its own `rector.php`:

```php
->withSets([
    LaravelSetList::LARAVEL_CODE_QUALITY,
    LaravelSetList::LARAVEL_ARRAYACCESS_TO_METHOD_CALL,
    LaravelSetList::LARAVEL_COLLECTION,
    LaravelSetList::LARAVEL_CONTAINER_STRING_TO_FULLY_QUALIFIED_NAME,
    LaravelSetList::LARAVEL_FACADE_ALIASES_TO_FULL_NAMES,
])
```

### Move to the bundled copy

Run `vendor/bin/rector list-rules | grep -c RectorLaravel` first and note the count.
Then:

```bash
composer remove --dev --no-update driftingly/rector-laravel
composer require --dev --no-update "rector/rector:^2.9.6" "sandermuller/rector-preset:^2.9.1"
composer update -W driftingly/rector-laravel rector/rector sandermuller/rector-preset
```

In a repo without the standalone package, skip the first command and leave the
package out of the last one. Keep the `^2.9.6` floor and the `-W`: Rector 2.9.4 and
later need PHPStan 2.4, so an older locked PHPStan otherwise holds Rector at a
version that bundles nothing, and the repo has no Laravel sets.

In a repo with `hihaho/rector-rules`, also add `"hihaho/rector-rules:^1.7.3"` to the
second command and `hihaho/rector-rules` to the last one. Release 1.7.2 and older use
`webmozart/assert` but do not require it. The standalone package brought it in, so the
move can remove it, and Rector then stops with
`Class "Webmozart\Assert\Assert" not found`.

Then do these steps:

1. **A package without package discovery** loses the sets, because the preset added
   them for the standalone package. List them as above when its code always runs
   inside Laravel. Otherwise leave them out, and remove each Laravel set from
   `withoutSets`: the preset throws for a set that it did not detect.
2. **Manual steps from repo-init 1.27.0.** A `rector.php` can list the five sets, the
   skips of `ApplyDefaultInsteadOfNullCoalesceRector` and
   `ReplaceServiceContainerCallArgRector`, and an `unskip` of
   `ClosureToArrowFunctionRector`. Preset 2.9.1 makes them unnecessary. They do no
   harm, so offer to remove them, except the sets in a package without package
   discovery.
3. **Check.** Count the rules again. The count must not drop, unless step 1 left the
   sets out. Then run `vendor/bin/rector process --dry-run`. It can report new
   changes, because the bundled copy has more rules than 2.7.3.

A Laravel-aware `rector-extension` requires `rector/rector: ^2.9.6` and no
standalone package. The standalone package in `require` keeps every consumer on
Rector 2.9.4, so use it only when the extension must support those versions. Do not
add the five sets to the extension's own `rector.php`: its source is Rector rules,
not Laravel code.

## Skips in the preset

Both presets skip:

- `TernaryToNullsafeCoalesceRector`. It is in the `php80` set, so
  `withPhpSets()` runs it in every category, and its output fails the canonical
  PHPStan config. Reproduced with Rector 2.8.1 and PHPStan 2.3.3:
  `$user !== null ? $user->name : 'guest'` on a `?self` with a non-null
  `string $name` becomes `$user?->name ?? 'guest'`, which PHPStan reports as
  `nullsafe.neverNull`.
- `ExplicitNullableObjectInstanceRector`. It is in `codeQuality` from Rector
  2.8.0, and every stub runs that set together with `deadCode`. Reproduced on
  Rector 2.8.1 with the full `hihaho/rector.php` minus this one skip: guards on
  a nullable enum parameter turn into `instanceof` checks, then
  `RemoveAlwaysTrueIfConditionRector` and `RemoveUnreachableStatementRector`
  empty a private method to `return;`. A queued job dispatch and a failure
  notification disappeared that way.

`package()` also skips `AddArrowFunctionReturnTypeRector`,
`InlineArrayReturnAssignRector`, `PrivatizeFinalClassMethodRector`,
`RemoveUselessParamTagRector` and `RemoveUselessReturnTagRector`: rules that are
noisy or that fight the house style.

`app()` also skips `ArgumentAdderRector`, `ClosureToArrowFunctionRector` (only below
Rector 2.9.5, which took the rule out of its PHP sets),
`PreferPHPUnitThisCallRector`, `RestoreDefaultNullToNullableTypePropertyRector`,
and rector-laravel's `ApplyDefaultInsteadOfNullCoalesceRector` and
`ReplaceServiceContainerCallArgRector`. It adds `PreferPHPUnitSelfCallRector`,
and `PrivatizeFinalClassPropertyRector` while `privatization` is off.

A project removes a preset skip with `unskip: [...]`. A skip whose rule class
does not exist, or whose set is turned off, is left out, so Rector does not
warn that it is never registered.

A project leaves out one detected extension set with `withoutSets: [...]`, for
example `withoutSets: [HihahoSetList::ALL]` in a project that runs single
hihaho rules. The other detected sets stay on. The preset throws for a set it
did not detect. `withoutSets` needs rector-preset 2.8.1 or later: 2.8.0
fails on the unknown parameter. The canonical `^2.9.1` constraint covers it.

## `withSkip` — laravel-project reference list

Verified 2026-10-28 (both apps on `rector/rector` 2.8.1) as the blanket
(non-path-scoped) skips present in BOTH `hihaho/rector.php` and
`mijntp/rector.php`, minus the two exceptions below. This is what a mature Laravel app on
this toolchain converges on. Offer it to a `laravel-project` target on top of
`Preset::app()`; it does not apply to package categories. `Preset::app()`
already skips six of these rules (marked below), so add only the rest to the
project's `withSkip()`.

```php
AddMockConsoleOutputFalseToConsoleTestsRector::class,
AddOverrideAttributeToOverriddenPropertiesRector::class,
AppToResolveRector::class,
ApplyDefaultInsteadOfNullCoalesceRector::class, // in Preset::app()
ArgumentAdderRector::class, // in Preset::app()
ArrayExplicitBoolCompareRector::class,
AssertSeeToAssertSeeHtmlRector::class,
CarbonToDateFacadeRector::class,
ClosureToArrowFunctionRector::class, // in Preset::app(); remove it on Rector 2.9.5 or later
CollectedByPropertyToCollectedByAttributeRector::class,
ContainerBindConcreteWithClosureOnlyRector::class,
DispatchNonShouldQueueToDispatchSyncRector::class,
EnvVariableToEnvHelperRector::class,
InlineIsAInstanceOfRector::class,
MigrateToSimplifiedAttributeRector::class,
PreferPHPUnitThisCallRector::class, // in Preset::app()
RedirectRouteToToRouteHelperRector::class,
ReplaceServiceContainerCallArgRector::class, // in Preset::app()
RestoreDefaultNullToNullableTypePropertyRector::class, // in Preset::app()
ScopeNamedClassMethodToScopeAttributedClassMethodRector::class,
SimplifyIfReturnBoolRector::class,
```

Both apps dropped seven skips for rules that Rector 2.8 deprecates and no
longer runs: `BinaryOpNullableToInstanceofRector`,
`CompleteDynamicPropertiesRector`, `DeclareStrictTypesRector`,
`FlipTypeControlToUseExclusiveTypeRector`, `ObjectExplicitBoolCompareRector`,
`PostIncDecToPreIncDecRector`, `RemoveDuplicatedReturnSelfDocblockRector`. Pint's
`declare_strict_types` still adds `declare(strict_types=1)`.

`ExplicitNullableObjectInstanceRector` is skipped in both apps but is NOT in
the list: both presets skip it, so every category skips it.

`RemoveDefaultAuthorizeTrueFromFormRequestRector` is skipped in both apps but is
NOT in the list. Up to `driftingly/rector-laravel` 2.7.2 it read only the last
statement, so it removed an `authorize()` that throws on a denied Gate check.
2.7.3 (rector-laravel #598) only removes a method whose single statement is
`return true`, which matches the `FormRequest` default. A fixture with
`Gate::inspect()` and a `throw` stays unchanged on 2.7.3. The rule is in
`LARAVEL_CODE_QUALITY`, so a repo on the standalone package needs `^2.7.3`. The copy
in Rector 2.9.5 and later is newer than that.

Five more rules are skipped in both apps but scoped to project-specific paths, so
they carry over as a prompt rather than a default:
`ArrayToFirstClassCallableRector`, `ReadOnlyClassRector`, `ReadOnlyPropertyRector`,
`RemoveNullPropertyInitializationRector`, `RequestVariablesToRequestFacadeRector`.

`RenameClassRector` is skipped in both apps but is NOT in the list: remove the skip.
`HihahoSetList::NAMING` renames a new class to its suffix (`SyncThings` to
`SyncThingsCommand`) and leaves the references to `RenameClassRector`. With the skip,
the imports, types and `new` calls keep the old name. Seen on a fixture with
rector-rules 1.8.0. Both skips are from 2025, before those rules.

## `hihaho/rector-rules` wiring (laravel-project)

`laravel-project` always carries `hihaho/rector-rules`. The package does NOT
self-register its rules. Its `composer.json` sets `type: rector-extension` and
`extra.rector.includes: ["config/config.php"]`, but that file only wires the class
renames, and the mechanism needs `rector/extension-installer`, which neither
reference app installs.

Both presets add `HihahoSetList::ALL` when `hihaho/rector-rules` is installed,
so the stub needs no set line.

`HihahoSetList::ALL` imports the code-quality, eloquent, imports, migrations,
naming, routing and testing sets. It registers
`FirstPartyFlagArgumentToNamedRector`, `NativeFunctionFlagArgumentToNamedRector`
and `RemoveDefaultValuedArgumentRector` unconfigured. Three more rules belong to
no set. The stub configures five of the six the way `mijntp/rector.php` does. It leaves out
`NativeFunctionFlagArgumentToNamedRector`: its default names `strict:` for `in_array` and
`array_search`, and `associative:` for `json_decode`. Configure it only to add a function,
and then repeat the default, because the value replaces it.

| Rule | Configuration |
|---|---|
| `FirstPartyFlagArgumentToNamedRector` | first-party namespaces `App\`, `Database\Factories\`, `Tests\`; `CASCADE_TRAILING_ARGS` on |
| `RemoveDefaultValuedArgumentRector` | the same namespaces; `CASCADE_DROP` on; `EXCLUDE_CALLS` keeps `ThrottleRequests::with()`, because it turns its arguments into the `throttle:60,1` string |
| `MiddlewareStringToClassRector` | `CONVERT_BARE_ALIASES` on; `throttle` converts to `ThrottleRequests` |
| `NamedArgumentFromManifestRector` | reads `.config/named-arguments-manifest.json`, which PHPStan writes |
| `TestFieldStringToConstantRector` | every PHP file under `routes/`; internal middleware `'auth'` and `Authenticate::class`; prefix `App\` |

Two values depend on the app. Check them when the stub goes into an existing app:

- **The throttle class.** `MiddlewareStringToClassRector` cannot see which class
  the `throttle` alias resolves to. An app whose `bootstrap/app.php` calls
  `throttleWithRedis()`, or that maps the alias to its own class, sets
  `THROTTLE_CLASS` to that class. `hihaho` uses `ThrottleRequestsWithRedis`. A
  wrong class silently moves the app to another rate limiter.
- **The internal middleware.** `TestFieldStringToConstantRector` matches each
  token as written in the route files, so `'auth:sanctum'` is a different token
  from `'auth'`. List every form that marks an internal route. A form left out
  reads as public, and the rule then turns constants back into literals. `mijntp`
  lists `App\Http\Middleware\Authenticate`.

An older app can skip `RemoveUnnecessaryNullsafeOperatorRector`, with a comment
that the fix for a removed load-bearing `?->` (hihaho/rector-rules `7d22dc8d`) is
not released. Every tag from 1.1.0 contains that commit, so the canon does not
carry the skip. Remove it from an app on 1.1.0 or later.

### The named-argument manifest

`NamedArgumentFromManifestRector` names arguments that only a larastan-equipped
PHPStan run can resolve. `Preset::app()` from `sandermuller/phpstan-preset` includes
`vendor/hihaho/phpstan-rules/named-argument-manifest.neon` and writes to
`.config/named-arguments-manifest.json`, so every PHPStan run writes the manifest. `rector.php` reads the same path. Run
PHPStan before Rector (`composer qa` runs Rector first, so run `composer phpstan`
once after a change that adds a call). Commit the manifest: the Rector check in
CI reads it, and CI does not run PHPStan first. A missing manifest is a no-op.

Rector caches each file on its content and the rule configuration, not on the
manifest. A new manifest over unchanged source is not applied until the cache is
cleared: run `vendor/bin/rector process --clear-cache` after the manifest
changes. The same holds for `TestFieldStringToConstantRector` after a route
file changes.

An older app can also keep a separate `rector-named-args.php` that binds
`ManifestCacheMetaExtension`. `hihaho/rector-rules` 1.0.0 removed that class,
because Rector 2.6 retired the interface it implemented. The canon does not ship
that file. Delete it, with the PHPStan config and the composer scripts that only
it uses.

## laravel-fluent-validation sets (laravel-project)

`laravel-project` always carries `sandermuller/laravel-fluent-validation-rector`.
The presets add `FluentValidationSetList::ALL`, `POLISH` and `SIMPLIFY` when it is
installed. The stub adds the three opt-in sets that `hihaho` and `mijntp` run:

```php
->withSets([
    FluentValidationSetList::RULE_SET,
    FluentValidationSetList::SCHEMA,
    FluentValidationSetList::VALIDATED_INPUT,
])
```

`RULE_SET` (from 1.21.0) rewrites an inline `Validator::make()` or `validator()`
call to `RuleSet::from()`. It leaves a validator alone when `RuleSet` would validate
differently, for example one with a wildcard key. The canonical floor is `^1.21.1`,
because 1.21.0 can convert a rule to a method that the fluent rule class does not
have. `SCHEMA` turns a FormRequest `rules()` array into a `schema(FluentSchema $rules)`
builder method. `VALIDATED_INPUT` (from 1.12.0) rewrites reads of the validated
input to the typed `ValidatedInput` accessors. On Laravel 12 it skips reads
through `$request->safe()` unless the request uses `HasFluentRules` from
laravel-fluent-validation 1.40.0 or later.

## PHP set name derivation

`__PHP_VERSION__` (e.g. `^8.4`) → `php84` (the rector set name). The agent reads
`--php=` and writes `withPhpSets(php84: true)` accordingly.
