# Dependabot: updates, cooldown and security fixes

Two risks need opposite timing. A hacked release is dangerous in its first hours or
days, so a normal update waits. A known vulnerability is dangerous until it is fixed,
so a security update does not wait. Dependabot has a separate path for each.

Applies to every category. Checked against the GitHub, zizmor and Composer docs on 2026-12-23.

## The setup

| Path | Setting | Where |
|---|---|---|
| Version updates | 7-day cooldown, weekly | `.github/dependabot.yml` |
| Security updates | Dependabot alerts and security updates on, not paused | repository settings |
| Both | Dependabot's own jobs succeed | "Check that it works" below |

The cooldown applies to version updates only. A security update ignores it, and also
ignores `open-pull-requests-limit`. Without the repository settings, a vulnerable
version waits for the next version update, so the file alone is not enough.

The settings are not proof either. In a check of real repos, every setting was on while
the jobs failed or waited for a runner for months, and no pull request came.

## `.github/dependabot.yml`

Start from `stubs/shared/.github/dependabot.yml`. It covers Composer and GitHub Actions.

- **`cooldown.default-days: 7`** on every ecosystem. Most malicious releases are found
  within hours, so 7 days leaves a margin for the slow cases (see "Why 7 days"). 3 days,
  the GitHub default, is the accepted minimum. The zizmor job reports a value below 7, so
  a repo that chooses 3 also adds this rule to the `rules:` in `.github/zizmor.yml`:

  ```yaml
  rules:
    dependabot-cooldown:
      config:
        days: 3
  ```

- **`interval: "weekly"`**. An update then arrives 7 to 14 days after its release. An
  application may use `daily`, which makes that 7 to 8 days.
- **An `npm` entry** when the repo has a `package.json` with dependencies. Use one entry
  for each directory that has one. Dependabot uses the `npm` name for pnpm and Yarn too.

  ```yaml
    - package-ecosystem: "npm"
      directory: "/"
      schedule:
        interval: "weekly"
      open-pull-requests-limit: 10
      cooldown:
        default-days: 7
      groups:
        npm-minor-and-patch:
          update-types: ["minor", "patch"]
  ```

  The group puts all minor and patch updates in one pull request, because each pull request
  costs a CI run, and another one after the merge. A major update still gets its own. When
  one package in the group breaks the build, take that one out by hand. Offer the group to a
  repo whose `npm` entry has none.

- **`registries`** for every other package source in `composer.json` or `package.json`, for
  example Laravel Nova or Flux. Dependabot blocks each host that is not declared, so
  without it the Composer jobs fail, also for public packages. Declare a public
  source too. Dependabot rejects a `composer-repository` without a `username` and a
  `password`, and the password must come from a Dependabot secret, not an Actions secret.

  ```yaml
  registries:
    nova:
      type: composer-repository
      url: https://nova.laravel.com
      username: public
      password: ${{secrets.NOVA_PASSWORD}}
    flux-pro:
      type: composer-repository
      url: https://composer.fluxui.dev
      username: ${{secrets.FLUX_USERNAME}}
      password: ${{secrets.FLUX_LICENSE_KEY}}
  ```

  The package list of Nova is public and accepts any login, so `NOVA_PASSWORD` can hold any
  text. Flux answers `401` without a login. Add the secrets before the merge, because a
  missing one fails the job with `Secret Not Found`. Without an active Nova subscription,
  add an `ignore` rule for `laravel/nova` too: a newer version cannot be installed.

  Add `registries: "*"` to the `composer` entry too. A private package on GitHub Packages
  needs no entry: give the repo read access in the settings of that package.
- **No `groups` for Composer.** In a group, a direct dependency can skip the cooldown
  ([dependabot-core#16891](https://github.com/dependabot/dependabot-core/issues/16891)).
  Groups for npm and GitHub Actions are fine.
- **An `ignore` rule with `versions`, or without `update-types`, also stops security
  updates.** A rule with only `update-types` does not. Give each one a comment with the
  reason, and check it at every audit.
- **No `versioning-strategy`** as a rule. Keep one that the repo sets on purpose.
- **No `cooldown.exclude`** as a rule. A repo may exclude its owner's own packages
  (`exclude: ["acme/*"]`) when it needs them on the release day. Those packages then have
  no protection against a hacked release. Keep `default-days` next to it: `exclude` alone
  turns the cooldown off for every package
  ([dependabot-core#16991](https://github.com/dependabot/dependabot-core/issues/16991)).

Keep every extra entry, directory, group and `ignore` rule that the repo has. Add only
what is missing.

## Repository settings

Both need admin access. A `404` on the first command means off, or no access.

```bash
gh api repos/<owner>/<repo>/vulnerability-alerts -i | head -1    # 204 = on, 404 = off
gh api repos/<owner>/<repo>/automated-security-fixes             # "enabled": true, "paused": false
```

To turn them on, ask the user first, because this changes the repository on GitHub:

```bash
gh api -X PUT repos/<owner>/<repo>/vulnerability-alerts
gh api -X PUT repos/<owner>/<repo>/automated-security-fixes
```

GitHub pauses Dependabot when a pull request of it stays open for 90 days and nobody
acts on any of them. Merge or close one to start it again.

Dependabot **malware alerts** are a separate setting, under Settings, "Advanced Security".
They warn when a package that is already installed turns out to be malicious. They support
Composer and npm. The GitHub docs name no API for it, so ask the user to turn it on.

## Check that it works

```bash
gh run list -R <owner>/<repo> -w "Dependabot Updates" -L 20
gh api --paginate "repos/<owner>/<repo>/dependabot/alerts?state=open&severity=critical,high&per_page=100" \
  --jq '.[] | [.security_advisory.severity, .dependency.package.name, .security_vulnerability.first_patched_version.identifier, .created_at] | @tsv'
```

An open critical or high alert that has a fixed version and is older than a week means
that the security path does not work. Find the cause in the job log:

| Job result | Cause | Fix |
|---|---|---|
| `cancelled` after 24 hours, no runner | "Runner type" is a labeled runner, and no runner has that label | Settings, "Advanced Security", "Runner type": "Standard GitHub runner". It uses no Actions minutes |
| `private_source_authentication_failure`, with `egress not allowlisted <host>` in the log | `dependabot.yml` does not declare that host | add it to `registries` |
| `private_source_authentication_failure`, without that line | no login, or a wrong one | add the Dependabot secrets |
| `Secret Not Found` in the log | `dependabot.yml` names a Dependabot secret that does not exist | add the secret under Settings, "Secrets and variables", "Dependabot" |
| `git_dependencies_not_reachable` | a private Git repo in `repositories` or `uses:` | give Dependabot access to that repo in the organization settings |
| `security_update_not_possible` | a parent package blocks the fixed version | update or replace the parent by hand |
| no new jobs for an ecosystem | GitHub pauses its schedule after 15 failures in a row | fix the cause, then start it again: change `dependabot.yml`, or use "Check for updates" on GitHub |
| jobs pass, pull requests stay open | nobody merges them | agree with the user who merges security updates, and how fast |

## What this does not cover

- **Actions pinned to a commit SHA get no alerts.** GitHub sends alerts only for actions
  that use a version tag. A fix for a pinned action arrives with the weekly update, after
  the cooldown. Update it by hand when you hear of a hacked action.
- **The Composer cooldown covers only the package in the title of the pull request.** Its
  dependencies move to their newest version, whatever their age (#16891). One real pull
  request, with a 7-day cooldown and no group, contained four packages of 0 to 5 days old.
  Read the `composer.lock` diff, not only the title.
- **A new tag on an old commit passes the Composer cooldown.** Dependabot reads the date of
  the commit ([dependabot-core#16890](https://github.com/dependabot/dependabot-core/issues/16890)).
- **An indirect dependency can stay vulnerable.** Dependabot cannot fix one when its
  parent package must change too. Run `composer audit` and update by hand.

## Why 7 days

How fast a malicious release is found, in 21 npm and PyPI attacks from 2025 and 2026:

| Within | First public alert (21) | Removed from the registry (17 with a known time) |
|---|---|---|
| 1 hour | 52% | 6% |
| 24 hours | 95% | 94% |
| 3 days | 95% | 100% |

The sample favours attacks that were found quickly. We found no such data for Composer. So
3 days stops nearly as many attacks as 7. The extra days cover a few slower cases, for
example PyTorch `torchtriton` (about 5 days). No cooldown of this size stops a backdoor
that stays hidden for weeks, such as xz-utils.

The extra days cost little. A cooldown costs something only when a fix is released and its advisory is not public yet,
because after that the security path takes over. Measured on 2026-12-23, for the newest
advisories with a known fix:

| Ecosystem | Advisories | Median time from fix to advisory | Advisory within 7 days of the fix |
|---|---|---|---|
| Composer | 201 | 46 days | 2% |
| npm | 256 | 39 days | 12% |

So a weekly update with a 7-day cooldown usually installs the fix before the advisory
exists. That works only when somebody merges the normal updates too.

## Composer's own cooldown (optional, per developer)

Dependabot does not protect a `composer update` that a person or an agent runs. Composer
2.11 can, and its cooldown covers indirect dependencies:

```bash
composer config -g policy.cooldown.period "1 day"
```

- **Set it globally, not in `composer.json`.** A `config.policy` block changes the lock
  hash, and Dependabot runs an older Composer that computes another hash. `composer
  validate` then fails on its pull requests
  ([dependabot-core#17308](https://github.com/dependabot/dependabot-core/issues/17308)).
- **Keep it short.** Composer does not exempt security fixes. With 7 days, a test could
  not install `laravel/framework`: every older `guzzlehttp/guzzle` had an advisory, and
  the fixed release was still in its cooldown.
- **For an urgent fix**, add `--no-cooldown` to that one command.

This is advice for the user's own machine. Do not set it without a request.

## Sources

- [Dependabot options reference](https://docs.github.com/en/code-security/reference/supply-chain-security/dependabot-options-reference)
- [GitHub: the case for a cooldown](https://blog.github.com/security/supply-chain-security/the-case-for-a-cooldown-why-dependabot-now-waits-before-issuing-version-updates/)
- [GitHub: Dependabot runner types](https://docs.github.com/en/code-security/how-tos/secure-your-supply-chain/manage-your-dependency-security/configure-on-github-hosted-runners)
- [GitHub: blocked hosts](https://docs.github.com/en/code-security/how-tos/secure-your-supply-chain/manage-your-dependency-security/resolve-a-blocked-host)
- [GitHub: pause after 15 failures](https://github.blog/changelog/2024-03-15-dependabot-will-now-pause-scheduled-jobs-after-15-failures/)
- [GitHub: private registries](https://docs.github.com/en/code-security/how-tos/secure-your-supply-chain/manage-your-dependency-security/configure-access-to-private-registries)
- [GitHub: malware alerts](https://docs.github.com/en/code-security/concepts/supply-chain-security/dependabot-malware-alerts)
- [GitHub: Dependabot updates stopped](https://docs.github.com/en/code-security/reference/supply-chain-security/troubleshoot-dependabot/dependabot-updates-stopped)
- [cooldowns.dev](https://cooldowns.dev/)
- [RavenStash: detection and removal times](https://ravenstash.com/blog/minimum-release-age/)
- [Dani Akash: 21 incidents and their exposure](https://daniakash.com/posts/simplest-supply-chain-defense/)
- [zizmor audits](https://docs.zizmor.sh/audits/)
- [Composer `policy` config](https://getcomposer.org/doc/06-config.md#policy)
