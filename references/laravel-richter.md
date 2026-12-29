# Laravel project: richter

`sandermuller/richter` reports what a change can break: the routes, jobs and
commands it reaches, its hazards, and the tests that cover it. Agents use it
through its commands, its skills and its MCP server.

Related: `phases/bootstrap-laravel-project.md`, `phases/audit-laravel-project.md`,
`phases/upgrade-laravel-project.md`.

## Scope

- `laravel-project` only, and every app gets it. Packages, plugins and extensions
  do not: richter reads `app/`.
- The CI workflow is optional. Ask before you add it.

## The parts

| Part | When | Shape |
|---|---|---|
| Dependency | always | `sandermuller/richter: ^0.92` in `require-dev` |
| `config/richter.php` | always | `stubs/laravel-project/config/richter.php` |
| Skills | with `sandermuller/project-boost-laravel` | `'sandermuller/richter'` in `withAllowedVendors()` |
| MCP server | always | the `richter` entry in `.mcp.json` |
| CI workflow | when the user accepts | `stubs/laravel-richter-ci/.github/workflows/richter-report.yml` |

## Dependency

Use `composer require --dev "sandermuller/richter:^0.92"`. When a locked package blocks
it, for example an older `laramint/laravel-brain`, run it again with `-W -m`. When
that fails too, see `composer-failure-modes.md` "`-W` fails on locked packages".

- The caret on a 0.x version allows patch releases of 0.92 only. Raise the
  constraint by hand for a new minor, and read its release notes first.
- It needs PHP `^8.4` and Laravel 12 or 13. It conflicts with `laravel/mcp`
  versions outside `^0.8 || ^0.9 || ^1.0`.
- Put it in `require` instead only when application code uses its classes. Check
  with `grep -rn 'SanderMuller\\Richter' app`. The `hihaho` app does this.

## Config

A key that `config/richter.php` leaves out keeps its default, nested keys included.
Keep the file short, and set only what differs:

| Key | Set it when |
|---|---|
| `default_base` | always, to the branch that pull requests target: `git symbolic-ref --short refs/remotes/origin/HEAD` |
| `frontend.roots` | the app has a frontend; name the folder that holds the source |
| `dispatch_helpers` | a global helper wraps `dispatch()` |
| `frontend.pages_path` | the Inertia pages are not in `resources/js/Pages`, in that exact case |
| `feature_gate_methods` | a method wraps Pennant and code calls it on an enum case |
| `task_slice` | agents run `richter:task-slice`: list the hubs, the models and traits that most of the app touches |
| `cache.directory` | the app reads the graph at runtime; also run `php artisan richter:warm` in the build |
| `editor` | the report leaves the machine that made it: `null` removes the editor links |
| `entry_point_roots` | a report shows `UNRESOLVED` for a folder in `app/`. The value replaces the default list, so repeat the defaults |
| `tests.unrunnable_paths` | the app has Dusk tests: `tests/Browser/*`. Do not copy the excludes from `phpunit.xml` |
| `tests.tooling_packages` | always; list the dev tools that no test loads |
| `tests.tooling_attributes` | only a tool reads an attribute, for example a TypeScript generator |

A wrong entry under `tests` drops tests from the selection without a warning. When
in doubt, leave the entry out: richter then selects more tests.

Remove `risk_thresholds`. It is deprecated and richter does not read it.

The `/richter-setup` skill proposes these values from the app itself.

## MCP server

Add this entry to `mcpServers` in `.mcp.json`. Keep the other servers, and leave an
existing `richter` entry as it is:

```json
"richter": {
    "command": "php",
    "args": ["artisan", "mcp:start", "richter"]
}
```

`laravel/boost` brings `laravel/mcp`, which the server needs. A large app can need more
than the default memory to load the graph: put `-d` and `memory_limit=512M` before
`artisan` in `args`. In `hihaho` the stored graph is 25 MB and fails at 128M.

## CI workflow (optional)

The workflow runs on each pull request. It uploads the HTML report as an artifact
and sets exactly one label: `richter:tier-0` to `richter:tier-3`,
`richter:no-backend` or `richter:unknown`. It never blocks a merge, and it posts no
comment.

- Create the six labels in the repository first (`gh label create`).
- Look for `richter:detect-changes` in `.github/workflows/` first. Do not add a
  second workflow when one runs it.
- Adapt the environment step when CI uses another file than `.env.example`, and the
  install step when the app has private packages.
- Keep `pull_request` as the trigger. Never use `pull_request_target`. The label
  step only warns on a pull request from a fork, because its token is read-only.
- Do not copy the template that richter ships: it posts a comment, and it uses
  actions without a commit SHA.

## Check

```bash
php artisan richter:detect-changes          # report of the current branch
php artisan richter:affected-tests --plain  # the tests to run
```

Read the output, not only the exit code: `detect-changes` prints an error for a base
that does not exist, but it exits 0. A fresh app has no `origin/main` before the
first push, so pass `--base=HEAD` there. When `affected-tests` exits 2, run the full
suite.
