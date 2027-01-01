# Package setup

How to tune the `sandermuller/*` and `hihaho/*` packages that a repo already uses.
The other checks ask whether a package is installed. This one asks whether it is
configured well.

Related: `checklists/package-setup.php`, and the "Package setup" section in each
`phases/audit-*.md` and `phases/upgrade-*.md`.

## Run the script

```bash
php "$REPO_INIT_HOME/checklists/package-setup.php" .
```

It needs PHP 8.3 or later. It only reads: tracked files, `composer.lock`, and
`vendor/` when that exists. It boots no app and opens no environment file.

Each line has a severity, a kind and an ID:

| Kind | Meaning | In an upgrade |
|---|---|---|
| `FIX` | The rule holds in every repo | Show the diff, apply after a yes |
| `ASK` | The answer depends on the product or the team | Ask first. Do not apply a default |

A finding is a lead. Open the file it names before you report it, and leave it out
when the "Not when" column applies. Two things the script cannot see:

- A comment in the config, or the git history of the line, that gives a reason. Then
  report the reason, not a fix.
- A setting that the repo generates or loads from another file.

When a fix copies a workflow stub, keep what the repo decided itself: its extra
triggers, its PHP version, and its way to pin actions. A `.github/zizmor.yml` that
turns `unpinned-uses` off says that the repo pins by tag.

Fetch first, and check the current default branch. A local checkout that is weeks behind
reports problems that are already fixed.

Install the dependencies first. Without a lock file the version checks do not work
(`GEN1`), and without `vendor/` the script cannot list packages that ship skills.

## Findings

### Boost

| ID | Fix | Not when |
|---|---|---|
| `GEN1` | Run `composer install`, then run the script again | |
| `GEN2` | Run `git status`. Git may refuse the folder (`dubious ownership`), or nothing is added yet. Fix that, then run the script again. Ignore the findings about source files until then | |
| `BOOST1` | Merge `boost.php` into `.config/boost.php` and delete the first | |
| `BOOST2` | Add `'quality' => ['rector' => true]` to `withConventions()`, then sync. The slot is off by default, and four synced skills read it | |
| `BOOST3` | Add `'github' => ['owner' => …, 'repo' => …, 'default_base_branch' => '<branch>']` to `withConventions()`. The schema needs the first two keys as well | Pull requests target another branch than the default one |
| `BOOST4` | Add `'testing' => ['backend_framework' => 'phpunit']` | |
| `BOOST5` | Add the packages to `withAllowedVendors()`, then sync | The config excludes them on purpose |
| `BOOST6` | Offer each package that agents work with often. More skills also cost context | |
| `BOOST7` | Remove the entries | |
| `BOOST8` | Remove the `withSkillRenderers()` call and its import. `project-boost-laravel` 0.8.1 and later registers Blade itself | |
| `BOOST9` | Add the tag `mcp` | |
| `BOOST10` | Add the tag `database` | |
| `BOOST11` | Add `'laravel/boost:<skill>'` to `withExcludedSkills()` | |
| `BOOST12` | Replace the branch by the commit SHA | |
| `BOOST13` | `git rm --cached` the files. The next sync writes them again | The repo has a reason to commit them, such as a cloud agent without a sync step |
| `BOOST14` | Start `CLAUDE.md` with a line `@AGENTS.md`. From boost-core 1.12 the guidelines are only in `AGENTS.md`. When `CLAUDE.md` is an old generated copy, replace all of it, after a check that nobody wrote in it by hand | |
| `BOOST15` | Ask for the organization and the project; both are in the address of the project in Sentry. Raise `sandermuller/boost-core` to 1.16 or later, which fills convention values in subagents. Add `'sentry' => ['organization' => …, 'project' => …]` to `withConventions()` and the tag `sentry`, then sync. The tag adds the read-only `sentry-researcher` subagent, which searches only that project. It is another tag than `sentry-local`. In a subagent of the repo itself, write the `boost:conv` tokens without backticks: the sync does not fill in a value inside code | The repo has its own `sentry-researcher` in `.ai/subagents/` that names the project |

A CI gate for the sync: run the real sync, then `git diff --exit-code -- AGENTS.md`,
then `vendor/bin/boost validate --strict`, on the PHP minor that the team uses.
`project-boost:sync --dry-run` exits 0 on drift, and `boost sync --check` fails on
a fresh clone, so neither is a gate.

### boost-pipeline

Only for a repo that has `.config/pipeline.php`.

| ID | Fix | Not when |
|---|---|---|
| `PIPE1` | In `.mcp.json`, set `command` to `php` and `args` to `["vendor/bin/boost-pipeline-mcp", "php", "artisan", "mcp:start", "pipeline"]` | |
| `PIPE2` | Turn a named function into `static fn`, and an include into a class that Composer loads. Else each edit needs a reconnect of the server | |
| `PIPE3` | Add one line to each pipeline with `->withPurpose('...')` | |
| `PIPE4` | Offer `->withResponseWindow(90)` | No step takes longer than the client waits |

Read by hand: a step that can select nothing needs `inspecting()`, else "nothing ran"
looks like a pass. A step that edits files needs `mutating()`. A full suite that
several agents can start at once needs `exclusive()`, and that needs `withResponseWindow()` on
the pipeline.

### richter

See also `laravel-richter.md`.

| ID | Fix | Not when |
|---|---|---|
| `RICHTER1` | Add the config from the stub | |
| `RICHTER2` | Set `default_base` to the branch that pull requests target | Pull requests target another branch than the default one |
| `RICHTER3` | Propose `task_slice` hubs: the models and traits that most of the app touches. The owner decides | |
| `RICHTER4` | Add the packages to `tests.tooling_packages`. Never add one that a test, a provider or the framework loads | |
| `RICHTER5` | Remove the entries | |
| `RICHTER6` | Add `tests/Browser/*` to `tests.unrunnable_paths` | The tests use the Pest browser plugin: the normal test run includes those, and the entry would drop them |
| `RICHTER7` | Set `frontend.pages_path` to the tracked folder, in the same case | |
| `RICHTER8` | Repeat the default folders in `entry_point_roots`: the value replaces the list | |
| `RICHTER9` | Set `CODE_EDITOR: ''` and `IGNITION_EDITOR: ''` in the `env:` of the HTML step, or `'editor' => null` in the config when nobody opens the report locally | |
| `RICHTER10` | Move richter to `require-dev` | |
| `RICHTER11` | Run `php artisan richter:warm` in the build, and set `cache.directory` to a folder that ships with it. Measure the memory of the first call | The history shows a decision to wait. Report that as open work |
| `RICHTER12` | Remove the key | |
| `RICHTER13` | Add the server from `laravel-richter.md` | |
| `RICHTER14` | Offer a CI job for `richter:benchmark`, or remove the cases | |

### laravel-fluent-validation

| ID | Fix | Not when |
|---|---|---|
| `FLUENT1` | `composer update sandermuller/laravel-fluent-validation -W`, with `^1.60.0` or later in `composer.json`. Dependabot does not report this one: there is no advisory | Never leave this out |
| `FLUENT2` | Add the sets to `withSets()`. See `rector-config.md` | |
| `FLUENT3` | Remove the flag, or add the rule factories to `TREAT_AS_FLUENT_COMPATIBLE` | |
| `FLUENT4` | Add `->max(N)` to each array rule and remove the ignore. N is a product decision, so ask for it | |
| `FLUENT5` | Add `use HasFluentRules;` to the class or to its shared base class | The rules are empty, or plain rules without an array: those gain nothing |

### PHPStan

See also `phpstan-config.md`. Run PHPStan before and after each change and show the
new errors.

| ID | Fix | Not when |
|---|---|---|
| `STAN1` | `'parseModelCastsMethod' => true` in `withParameters()`. Then run PHPStan: a cast property gets another type, so update the baseline entries whose message changed | The repo uses `calebdw/phpstan-laravel`, which needs no key |
| `STAN2` | Turn on the queue rules. See "Queue rules" below | |
| `STAN3` | Add the folder with `withAdditionalPaths()` (phpstan-php-config 1.4 or later) or to `paths:`. For a large test folder, go one subfolder at a time with its own baseline | A comment in the config gives the reason. The folder holds only fixtures |
| `STAN4` | Remove the line and handle what appears | |
| `STAN5` | Replace the pattern by one that names the class or the method | The entry has a `path` |
| `STAN6` | Delete the files, their includes and their lines in the workflow filter | |
| `STAN7` | Remove the entry from the baseline and set `type_coverage` to the number the repo reaches | |
| `STAN8` | Add the `phpstan.yml` stub | Another CI system runs it |
| `STAN9` | Use the key of the `phpstan.yml` stub, which ends in the commit SHA | |
| `STAN10` | Use `phpstan*` and `**.stub` in the path filter | |
| `STAN11`, `STAN12` | Add the file from `vendor/hihaho/phpstan-rules/presets/` with `withIncludes()` | |
| `STAN13` | The same, and set the parameter `fileResponsePaths` to the files that may send a small file, or to `[]`. Without it PHPStan does not start | |
| `STAN14` | List the columns in `inheritableSettings`, then check each direct read that it reports | |
| `STAN15` | Remove `declare`: it does nothing from type-coverage 2.4.1. Pint adds `declare(strict_types=1)` | |
| `STAN16` | Remove the file from `withBootstrapFiles()` | |

#### Queue rules

All are off by default, also in the preset. They need larastan 3.12 or
`calebdw/phpstan-laravel`:

| larastan | `laravel.rules` of phpstan-laravel |
|---|---|
| `checkUniqueJobUniqueFor` | `uniqueJobUniqueFor` |
| `checkUniqueJobUniqueId` | `uniqueJobUniqueId` |
| `noBatchedUniqueJob` | `batchedUniqueJob` |
| `checkJobSerializesModels` | `jobSerializesModels` |
| `checkBatchedJobIsBatchable` | `batchedJobIsBatchable` |
| `checkBatchableJobChecksCancellation` | `batchableJobChecksCancellation` |

Leave the rule for a dispatch inside a transaction off when the queue connections
have `after_commit => true`. It reads the connection that the analysis boots, so it
then reports correct code.

Two results to expect after you turn them on:

- `checkUniqueJobUniqueFor` does not see the `#[UniqueFor]` attribute (larastan 3.16.0).
  Ignore `larastan.uniqueJobUniqueFor` for the files that use it.
- `checkJobSerializesModels` also reports a queued mailable without `SerializesModels`:
  its whole model is then in the queue payload. The trait changes what the mail shows,
  because the worker reads the model again, and a deleted model fails the job. Put the
  findings in the baseline, and leave the change to the owner.

### Rector

See also `rector-config.md`. Run `PAO_DISABLE=1 vendor/bin/rector process --dry-run`
after each change.

| ID | Fix | Not when |
|---|---|---|
| `RECTOR1` | Remove the skip. When the diff is only `@mixin Eloquent` to `@mixin Model`, offer `RenameClassRector::class => [__DIR__ . '/app/Models']` as the smaller step | |
| `RECTOR2`, `RECTOR3` | Use the key of the `rector-check.yml` stub | The job has no Rector cache |
| `RECTOR4` | Remove the line from `.gitignore` and commit the manifest | The same CI job runs PHPStan before Rector |
| `RECTOR5` | Remove the paths | A comment says that the folder comes later |
| `RECTOR6` | Remove the skips. Below Rector 2.9.8 the preset skips `EloquentQueryToModelStaticMethodRector` itself; from 2.9.8 that rule no longer needs a skip | A comment gives a reason for the skip |
| `RECTOR7` | Remove the `withPaths()` call, or add the folders | A comment gives a reason |
| `RECTOR8` | Remove the `withConfiguredRule()` call of that rule | |
| `RECTOR9` | Save the cache after a failed run too: see `ci-costs.md` "Rector cache after a failed run" | `rector.php` calls `reportUnusedSkips()`: Rector leaves that report out of a run with a cache |

### Runtime packages

| ID | Fix | Not when |
|---|---|---|
| `QUEUE1` | Copy `capture.redact_keys` from the package config, and keep the keys that the app added. The patterns match the whole key name | |
| `QUEUE2` | Bind a `PayloadSanitizer`, or set the capture to `metadata` | |
| `QUEUE3` | List what the app puts in `Context`. When a value identifies a person or a session, set `failure_context.context_keys` to the keys that are safe | A comment or the privacy owner accepts it |
| `QUEUE4` | Define the gate `viewQueueInsights` | The middleware does not use that gate |
| `QUEUE5` | Turn one of the two off | They notify different people |
| `QUEUE6` | Add thresholds, or turn the rule off | |
| `QUEUE7` | `'release_resolver' => 'sentry.release'` | |
| `QUEUE8` | Remove the line from the scheduler | |
| `QUEUE9` | Remove the key | |
| `WATCH1` | Start the stopwatch where the work starts, or remove the checkpoints | The code never runs in a queue worker or Octane. The caller starts the stopwatch. `run_log.auto_lifecycle` is on |
| `WATCH2` | Raise the constraint | |
| `JSON1` | Replace by `Json::encode()`, which throws on invalid UTF-8. Check that the caller can handle that | |
| `STORE1` | Add `PrepareStoreForNextOperation::class` to `RequestReceived`, `TaskReceived` and `TickReceived` in `config/octane.php` | |

### Blade rule

Only for an app with Blade views. repo-init has shipped this rule since 1.16.0, so an app
that was set up earlier, or never by repo-init, does not have it.

| ID | Fix | Not when |
|---|---|---|
| `BLADE1` | Rewrite each hit as a `@php ... @endphp` block, one statement per line, each ending in `;`. Do it together with `BLADE2`, or the suite goes red | |
| `BLADE2` | Copy `stubs/laravel-project/tests/Unit/Blade/InlinePhpDirectiveTest.php`. On a Pest repo, write the Pest equivalent | A linter in CI already stops the directive |
| `BLADE3` | Copy `stubs/laravel-project/.ai/rules/views.md` and add its row to `.ai/rules/index.md`. Agents read the index only with `laravel/boost` 2.5 or later | |

To find the apps that miss it, run the script over a folder of checkouts:

```bash
for repo in ~/code/*/; do
    php "$REPO_INIT_HOME/checklists/package-setup.php" "$repo" 2>/dev/null | grep -E '^#| BLADE'
done
```

## Correct at the default

Do not report these as missing. Each one was measured in `hihaho` or `mijntp`, or
traced in the package:

- **richter:** `tests.inert_paths` (a wrong entry drops tests without a warning),
  `frontend.test_paths`, `root_namespace`, `second_hop`, and
  `laravel-brain.security.auth_middleware`.
- **Rector preset:** `codingStyle` and `privatization` off in an existing app;
  `database/migrations` not scanned; `reportUnusedSkips()` as a tool for one audit,
  not in the config.
- **PHPStan preset:** `type_perfect.narrow_param` and `no_mixed` off.
- **boost-skills:** the tags `filament`, `tailwindcss`, `pest`, `inertia` and `flux`
  open no skill of this package.
- **queue-insights:** the alerts that are off. Each one is a choice of the team.

## Optional

Offer these when the user asks what else is possible. Never report one as drift:

- `hihaho/rector-rules` has four style rules that no set contains:
  `FacadeToHelperFunctionRector`, `FirstPartyMinArgumentsToNamedRector`,
  `VendorMinArgumentsToNamedRector` and `MultilineCallArgumentsRector`. In a large app
  each one changes hundreds of files.
- `LaravelSetList::LARAVEL_TESTING`. Skip `AssertWithClassStringToTypeHintedClosureRector`
  with it: that rule crashed Rector 2.9.8 on three files in `hihaho`.
- `disallowed-str-limit.neon` and `facade-spy.neon` in `hihaho/phpstan-rules`.

## Add a check

1. Trace the option in the source of the package, and note the version that added it.
2. Add the check to `checklists/package-setup.php` with a new ID. Use `FIX` only when
   the rule holds in every repo.
3. Add the ID to a table here. `.github/scripts/check-package-setup.sh` fails when the
   script and this page do not have the same IDs.
4. Run the script on several repos, one that must not fire included.
