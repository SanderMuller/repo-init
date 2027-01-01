# CI costs and speed

How a Laravel app gets the same checks for less billed time. Everything here is optional:
propose it, and let the owner decide.

Related: `phases/bootstrap-laravel-project.md`, `phases/audit-laravel-project.md`,
`phases/upgrade-laravel-project.md`, `dependabot.md`.

## When

GitHub bills a private repository per job, and rounds each job up to a full minute. A
public repository pays nothing on the standard runners, so there only the speed counts.

| Measure | For |
|---|---|
| [Fewer jobs](#fewer-jobs) | every private app |
| [Concurrency](#concurrency) | every app that cancels runs |
| [Rector cache after a failed run](#rector-cache-after-a-failed-run) | every app that caches Rector in CI |
| [OPcache with BypassFinals](#opcache-with-bypassfinals) | apps with `dg/bypass-finals` 1.11.1 or later |
| [MySQL and Redis in the background](#mysql-and-redis-in-the-background) | apps whose tests need MySQL or Redis |
| [Shards](#shards) | suites that take more than about 10 minutes on one runner |

Grouped npm updates also save runs. See `dependabot.md`.

Measure before and after. GitHub hands out runners with different CPU speeds, so compare
several runs, not one.

## Fewer jobs

Put short checks that need the same setup in one job, for example the type check, the
linter and the frontend tests. Give each check after the first a condition, so that one
push still reports every finding:

```yaml
- name: Lint
  if: ${{ ! cancelled() && steps.install.outcome == 'success' }}
  run: npm run lint
```

`install` is the `id` of the install step. When a cache hit skips that step, allow for that
in the condition too.

When the job is a required check, each check in it now blocks the merge. Tell the owner.

## Concurrency

The stubs group by ref and cancel the older run. That is right when every run checks the
whole repo. It is wrong when a run can check less than the run it cancels, for example
with a job that detects the changed files: a second merge then cancels the full run of the
first one. Give each push its own group in that case:

```yaml
concurrency:
  group: ${{ github.workflow }}-${{ github.event_name == 'pull_request' && github.ref || github.sha }}
  cancel-in-progress: ${{ github.event_name == 'pull_request' }}
```

The `run-tests.yml` stubs of the packages do this, because a push that changes only action
versions runs one test combination.

## Rector cache after a failed run

A step without a status function in its `if:` runs only when every step before it passed.
So when Rector fails on the default branch right after a package or config change, no cache
exists for the new key. Every pull request then checks all files again, until a run passes.

Save the cache after a failure too:

```yaml
- name: Save Rector cache
  if: >-
    ${{ ! cancelled()
    && github.event_name == 'push' && github.ref == 'refs/heads/main'
    && steps.rector.outcome != 'skipped'
    && steps.rector_cache.outputs.cache-hit != 'true' }}
```

`rector` is the `id` of the step that runs Rector, and `rector_cache` of the restore step.

- This does not hide the failure. In a dry run, Rector caches only the files that it
  finished without a finding or an error, so the next run reports the others again.
- **When the job also fails on a `[WARNING]` of Rector, do not save after one.** Rector
  prints some warnings, such as the one about a `vendor` folder in the paths, only while it
  checks the files again. With a cache, the next run passes. The `rector-check.yml` stub
  sets a step output for this.
- A combined `actions/cache` step saves only when the job passes. Split it into
  `actions/cache/restore` and `actions/cache/save`.
- When Pint shares the cache entry, give its step an `id` too, and add
  `steps.pint.outcome == 'success'`. With `--bail`, a failed Pint run is not complete.

## OPcache with BypassFinals

From 1.11.1, `dg/bypass-finals` turns OPcache off in the test process. The maintainer
[declined to change that](https://github.com/dg/bypass-finals/pull/85), because on Windows
the processes share one cache, and a class could stay `final`. On a Linux runner each
process that the test runner starts has its own memory cache.

Set the options in the `setup-php` step:

```yaml
ini-values: opcache.enable_cli=1, opcache.jit=off, opcache.memory_consumption=512, opcache.interned_strings_buffer=64, opcache.max_accelerated_files=20000, opcache.revalidate_freq=0
```

Then remove the line from the installed package, after the Composer install:

```yaml
- name: Keep OPcache on in the tests (CI only)
  run: |
    file=vendor/dg/bypass-finals/src/BypassFinals.php
    line="ini_set('opcache.enable', '0');"
    if ! grep -qF "$line" "$file"; then
      echo "::error::$file no longer contains $line. Check how it handles OPcache now, then change or remove this step."
      exit 1
    fi
    sed -i "/$line/d" "$file"
```

- The check makes the job fail when an update of the package changes the line.
- **Do not set `opcache.file_cache`.** The processes share it, so one could get a class
  that is still `final`.
- **Do not set `opcache.file_update_protection=0`.** A test that writes a PHP file twice
  within a second then reads the first version back.
- Do not use this when the test process forks with `pcntl_fork()`: forked processes share
  the cache again.
- When `vendor/` comes from a cache, save the cache before this step. Otherwise the check
  fails on the next run, because the line is already gone.

## MySQL and Redis in the background

A service container starts before the first step, and the job waits for it. Start the
services as [background steps](https://docs.github.com/en/actions/reference/workflows-and-actions/workflow-syntax)
instead, before the checkout, so that they start while Composer installs:

```yaml
steps:
  - name: Start MySQL
    id: mysql
    background: true
    run: |
      sudo systemctl start mysql
      sudo mysqladmin -proot password ''
      mysql -uroot -e "CREATE DATABASE testing; SET GLOBAL innodb_flush_log_at_trx_commit = 0; SET GLOBAL sync_binlog = 0;"

  - name: Start Redis
    id: redis
    background: true
    run: |
      for _ in 1 2 3; do
        docker pull redis:8 && break
        sleep 5
      done
      docker run --detach --name redis --publish 6379:6379 redis:8
      if ! timeout 30 bash -c 'until docker exec redis redis-cli ping; do sleep 0.2; done'; then
        docker logs redis
        exit 1
      fi

  # Checkout, PHP and the Composer install go here.

  - name: Wait for MySQL and Redis
    wait: [mysql, redis]
```

- Put the wait before the first step that needs a service. Composer scripts can be that
  step, because they boot the app.
- This uses the MySQL of the runner image: 8.4 on `ubuntu-26.04`, which is also
  `ubuntu-latest`, and 8.0 on `ubuntu-24.04` and `ubuntu-22.04`. Check the
  [image list](https://github.com/actions/runner-images), and pin `runs-on` to the image
  with the version that production runs. When none has it, keep the service container.
- Use the Redis version that production runs.
- `actionlint` 1.7.12 does not know `background` and `wait` yet, and reports them as errors.
- The two `SET GLOBAL` options drop crash safety for speed. Use them only for a database
  that the job throws away.

## Shards

A pull request runs in shards, because somebody waits for it. A push runs on one runner:
nobody waits, and each extra shard pays for the setup again.

```yaml
jobs:
  test-shards:
    name: tests shard ${{ matrix.shard }}/${{ strategy.job-total }}
    runs-on: ubuntu-latest
    timeout-minutes: 20
    strategy:
      fail-fast: false
      matrix:
        shard: ${{ fromJSON(github.event_name == 'pull_request' && '[1, 2, 3]' || '[1]') }}
    steps:
      # Setup goes here.
      - name: Execute tests
        env:
          SHARD: ${{ matrix.shard }}
          SHARDS: ${{ strategy.job-total }}
        run: |
          shard=()
          if [ "$SHARDS" -gt 1 ]; then
            shard=(--shard="$SHARD/$SHARDS")
          fi
          php artisan test --parallel "${shard[@]}"

  tests:
    needs: test-shards
    if: ${{ always() }}
    runs-on: ubuntu-latest
    timeout-minutes: 2
    permissions: {}
    steps:
      - name: Fail unless every shard passed
        env:
          RESULT: ${{ needs.test-shards.result }}
        run: '[ "$RESULT" = "success" ]'
```

- ParaTest refuses a total of one shard, so pass `--shard` only above that.
- Set the time limit for the push, which runs the whole suite on one runner.
- **Require only the `tests` job in the branch protection.** The names of the shards change
  with their number.
- **Keep `always()` on that job.** GitHub counts a skipped required check as passed.
- **A required check and a `paths:` filter on `pull_request` do not go together.** A pull
  request outside the filter never gets the check, and cannot merge. Remove the filter, or
  replace it with a job that detects the changed files. The `tests` job must then also fail
  when that job failed, and accept skipped shards only when it reported no relevant change.
