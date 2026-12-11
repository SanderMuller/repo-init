# Laravel project: local Sentry receiver

The app side of the local Sentry receiver for a `laravel-project`. In local
development the app sends its Sentry events to a receiver on this Mac
(`sentry local serve --port 8979`) instead of to sentry.io. An agent then
reads the events of its own checkout with `tools/verify/sentry-events.mjs`.

repo-init owns the app side and one start command, `composer sentry`. How a
Mac keeps the receiver running (a LaunchAgent, a Nexus proxy site, a terminal
tab) is not part of this reference.

Related: `phases/audit-laravel-project.md`, `phases/upgrade-laravel-project.md`,
`phases/bootstrap-laravel-project.md`. The agent guidance is the
`local-sentry-events` skill in `sandermuller/boost-skills`, tag `sentry-local`.

## Scope

- `laravel-project` only, and only when `sentry/sentry-laravel` is in
  `require`. hihaho and mijntp carry it; collectiq does not.
- repo-init never adds `sentry/sentry-laravel`. An app gets Sentry when someone
  decides that, not as a side effect of repo-init. Bootstrap skips this
  reference completely. The audit reports a missing Sentry SDK as informational.
- Packages, plugins and extensions get nothing: they have no app that reports
  errors.

## Version floors

Traced in `vendor/sentry/*/CHANGELOG.md` and the source in mijntp
(sentry-laravel 4.31.0, sentry-php 4.40.0):

| Package | Floor | Why |
|---|---|---|
| `laravel/framework` | 11.0 | The `Context` facade. A Laravel 10 directory structure on Laravel 11+ is fine. |
| `sentry/sentry-laravel` | 4.6.0 | Spotlight without a DSN (4.6.0). Laravel Context in events since 4.4.0. |
| `sentry/sentry` (sentry-php) | 4.19.0, below 5.0 | 4.19.0 registers the error integrations under Spotlight with no DSN. 5.0.0-beta1 removes `spotlight_url`; its replacement is NEEDS-CONFIRMATION, so do not apply this reference on 5.x. |

## The parts

| Part | When | Shape |
|---|---|---|
| `config/sentry.php` | always | edit |
| `config/logging.php` | only when errors reach Sentry through the log channel | edit |
| `phpunit.xml`, `.env.example` | always | edit |
| `app/Providers/LocalSentryServiceProvider.php` | always | stub copy, registered once |
| `tools/verify/sentry-events.mjs` | always | stub copy |
| `composer sentry` script | always | edit |
| `'sentry-local'` in `withTags()` of the boost config | when the app carries `sandermuller/project-boost-laravel` | edit |

### `config/sentry.php`

Add, above `return [`:

```php
$spotlight = env('SENTRY_SPOTLIGHT', env('APP_ENV') === 'local' && ! env('SENTRY_LARAVEL_DSN', env('SENTRY_DSN'))) === true;
```

Inside the array, next to `dsn` (replace a commented-out `spotlight` line):

```php
    // @see https://cli.sentry.dev/commands/local/
    // sentry-laravel only boots without a DSN when this is exactly `true`, so the URL goes in `spotlight_url`.
    // Port 8979, not the CLI default 8969: the `sentry local` daemon holds 8969 and drops events outside a session.
    'spotlight' => $spotlight,
    'spotlight_url' => env('SENTRY_SPOTLIGHT_URL', 'http://localhost:8979'),

    // Checkouts share one local receiver; the checkout folder name tells their events apart.
    ...($spotlight ? ['server_name' => basename(base_path())] : []),
```

Why each line:

- `=== true`: `BaseServiceProvider::hasSpotlightEnabled()` in sentry-laravel
  boots the SDK without a DSN only when `spotlight` is exactly `true`. The
  documented `SENTRY_SPOTLIGHT=<url>` form leaves it a string, so the SDK does
  not boot. The URL goes in `spotlight_url`.
- `SENTRY_SPOTLIGHT_URL`: the receiver URL can change (a managed receiver may pick its own port), so the URL lives in one env var. The audit does not fail an app on its default.
- `! env('SENTRY_LARAVEL_DSN', ...)`: a local checkout with a real DSN keeps
  Spotlight off by default. Otherwise each event goes to sentry.io and to the
  receiver, and the checkout name lands as `server_name` in the real project.
- `APP_ENV=testing` and production keep it off. `SENTRY_SPOTLIGHT=true` turns
  it on in any environment, and `false` turns it off locally. Laravel's `env()`
  casts only `true` and `false`: `1` or a URL stays a string, and `=== true`
  then keeps Spotlight off. The provider below adds its Context keys only
  when `APP_ENV=local`.
- `server_name` only when Spotlight is on, so production events keep the host
  name.

### `phpunit.xml` and `.env.example`

In `phpunit.xml`, inside `<php>`, add `<env name="SENTRY_SPOTLIGHT" value="false"/>`.
`.env` is also loaded in tests, so without this line a developer's
`SENTRY_SPOTLIGHT=true` turns Spotlight on in the test suite.

In `.env.example`, document the keys commented out. An empty `SENTRY_SPOTLIGHT=`
makes `env()` return an empty string, and `=== true` then turns Spotlight off:

```dotenv
# Local Sentry receiver (`composer sentry`). On by default when APP_ENV=local and no DSN is set.
#SENTRY_SPOTLIGHT=true
#SENTRY_SPOTLIGHT_URL=http://localhost:8979
#SENTRY_LOG_LEVEL=warning
```

### `config/logging.php`

First find the path that errors take to Sentry in this app:

- **Log channel.** A `sentry` channel joins the stack only when a DSN is set
  (hihaho and mijntp: `$sentryEnabled = (bool) env('SENTRY_LARAVEL_DSN', env('SENTRY_DSN'));`).
  Without a DSN locally, no error reaches the receiver. Extend that condition:

  ```php
  $sentryEnabled = (bool) env('SENTRY_LARAVEL_DSN', env('SENTRY_DSN')) || env('SENTRY_SPOTLIGHT', env('APP_ENV') === 'local') === true;
  ```

  Edit the condition, not the channel list: hihaho builds its stacks from a
  `LogChannel` enum and also has Vapor stacks.

  Then check the `sentry` channel's `level`. Each log record at or above it
  becomes one Sentry event. hihaho sets the literal `'error'`. mijntp uses
  `env('LOG_LEVEL', 'debug')` outside production and staging, so locally every
  `Log::info()` and `Log::debug()` line goes to the receiver. Measured in mijntp
  with `Log::info()` (one run per case): 3.06 ms per line with a receiver,
  0.55 ms with a closed port, 0.15 ms with Spotlight off. When no DSN is set
  (the channel is on only for the local receiver), give the channel its own
  level of at least `warning`. An environment with a real DSN keeps its level:

  Above `return [`, and in the `sentry` channel:

  ```php
  $sentryDsnSet = (bool) env('SENTRY_LARAVEL_DSN', env('SENTRY_DSN'));

  'level' => match (true) {
      in_array(env('APP_ENV'), ['production', 'staging']) => 'warning',
      ! $sentryDsnSet => env('SENTRY_LOG_LEVEL', 'warning'),
      default => env('LOG_LEVEL', 'debug'),
  },
  ```

  Checked in the mijntp pilot: `warning` without a DSN, `debug` with a DSN
  (unchanged), `warning` in production. An info line no longer reaches the
  receiver, a warning does, and one `report()` gives one event.
- **`Integration::handles($exceptions)`** in `bootstrap/app.php`. It registers a
  `reportable` callback that captures each reported exception, with no log
  channel (`vendor/sentry/sentry-laravel/src/Sentry/Laravel/Integration.php`).
  No `logging.php` change. No reference app uses this path, so an end-to-end
  check on such an app is NEEDS-CONFIRMATION: send one event and read it back.
- **Both.** Change `logging.php` only when an error must also arrive through the
  channel (for example `Log::error()` calls the app relies on). Otherwise leave
  it: two paths can report one exception twice.

Send cost: sentry-php sends to the receiver with one synchronous curl call per
event (connect timeout 1 s, total timeout 2 s), also without a DSN. Measured in
mijntp: about 10 to 13 ms per reported error, with or without a receiver.
Spotlight does not turn on tracing, so a request that reports no error and
writes no log record at the channel level sends nothing (traced in sentry-php
4.40.0, not measured).

### `app/Providers/LocalSentryServiceProvider.php`

Stub: `stubs/laravel-local-sentry/app/Providers/LocalSentryServiceProvider.php`.
It adds two Context keys, only when Spotlight is on and the app is local:

- `workspace` — the checkout folder name.
- `agent_peer` — for a console process, `AGENT_PEER`, else
  `CLAUDE_CODE_SESSION_ID`; for a web request, the `X-Agent-Peer` header.

sentry-laravel sends all of Context as the `laravel` context of each event
(`LaravelContextIntegration`), so the reader finds the peer at
`contexts.laravel.agent_peer`. Context also travels with a queued job.

Register the provider in the ONE place the app registers providers:

- Laravel 11+ structure: `bootstrap/providers.php`.
- Laravel 10 structure (mijntp, hihaho): the `providers` array in `config/app.php`.

Never both: the provider then boots twice. An app that already sets the same
Context keys elsewhere (for example a method in `AppServiceProvider`) keeps that
code; do not add the stub next to it.

### `tools/verify/sentry-events.mjs`

Stub: `stubs/laravel-local-sentry/tools/verify/sentry-events.mjs`. A Node
reader for `<receiver>/stream`, with no dependencies (Node 18.3+ for `fetch` and
`util.parseArgs`). It derives the checkout name from its own path, so keep it at
`tools/verify/`. It keeps only the events whose `server_name` is this checkout.
Its header lists the flags and the receiver URL order. Other tools rely on the
flags and the summary keys, so do not rename them.

The receiver keeps events in memory only. A receiver restart clears them, so an
empty result after a restart does not mean that the app sent nothing.

### `composer sentry`

Add to `scripts` in `composer.json`:

```json
"sentry": [
    "Composer\\Config::disableProcessTimeout",
    "SENTRY_CLI_NO_TELEMETRY=1 npx --yes 'sentry@^4.8.0' local serve --port 8979"
]
```

- `disableProcessTimeout`: Composer stops a script after its process timeout,
  and the receiver runs until the terminal closes. hihaho and collectiq use the
  same entry in `composer dev`.
- Start or watch: when no receiver listens on the port, the command starts one.
  When a receiver already runs there (a LaunchAgent, a Nexus proxy site, another
  terminal), it connects to it and shows its events. Tested on 4.8.0 by the Nexus
  session. So every app can carry the script, and running it twice is safe.
- One receiver serves the whole Mac. When the terminal that started it closes,
  the receiver stops for every app. A `composer sentry` that runs as a viewer
  does not take over: it retries the connection and stays a viewer, and
  `/health` fails (tested on 4.8.0). Stop the viewers and start the receiver
  again.
- `SENTRY_CLI_NO_TELEMETRY=1`: the CLI loads its usage reporting unless this is
  `1` (traced in the 4.8.0 code).
- `^4.8.0` is a minimum: the reader is proven on the `/stream` format of 4.8.0.
  Each run asks the npm registry for the newest matching 4.x (about 0.1 s) and
  installs it into the npx cache when it differs, read in the npm 11 source.
  A `sentry` already installed in the app's `node_modules` or globally for the
  active Node takes precedence, and npx does not upgrade it. Tested by the
  Nexus session with npm 11.21.3; the upgrade to a newer 4.x is not observed,
  because 4.8.0 is the newest release.
- The port must match the `spotlight_url` default in `config/sentry.php`. An app
  that changes the URL changes the script too.
- Never add the receiver to `composer dev`: every checkout runs that script.
- Needs Node 20 or later. The first run downloads the package (3.4 MB).
- The licence is FSL-1.1-Apache-2.0. It names internal use as a permitted
  purpose; only a competing commercial product is excluded.

### The `sentry-local` skill tag

`sandermuller/boost-skills` 2.71.0 and later ships the agent guidance as the
`local-sentry-events` skill under the opt-in tag `sentry-local`. Raise the
`sandermuller/boost-skills` constraint to `^2.71` when it is lower, add
`'sentry-local'` to `withTags()` in `.config/boost.php` (a string works next to
`Tag` enum cases), then run `php artisan project-boost:sync`. Without
`sandermuller/project-boost-laravel` there is no tag filter; report that the
skill does not sync and go on.

## Names

| Name | Value |
|---|---|
| Receiver | `http://localhost:8979` |
| `SENTRY_SPOTLIGHT` | bool; default `true` when `APP_ENV=local` and no DSN is set |
| `SENTRY_SPOTLIGHT_URL` | default `http://localhost:8979` |
| `AGENT_PEER` | env var; the agent's name for console processes |
| `X-Agent-Peer` | request header; the agent's name for web requests |
| Context keys | `workspace`, `agent_peer` |
| `server_name` | `basename(base_path())`, only when Spotlight is on |
| Reader | `tools/verify/sentry-events.mjs` |
| Start command | `composer sentry` |
| Skill tag | `sentry-local` |

## Not covered

Traces, the browser integration (`@sentry/browser` `spotlightBrowserIntegration`),
non-Laravel apps and apps in a container (Sail, Docker) are not verified. Do not
add them from this reference. Inside a container, `localhost` is the container
and the folder name can differ from the checkout. The `bootstrap/providers.php`
registration is not tested in an app.
