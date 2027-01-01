#!/usr/bin/env bash
# Package-setup check, in five parts:
# 1. checklists/package-setup.php and references/package-setup.md have the same IDs.
# 2. The script reports each planted problem in a fixture repo.
# 3. The script reports nothing of that kind in a clean fixture repo.
# 4. The script accepts valid config that is written in an unusual way.
# 5. A repo made from the stubs of each package category gets no FIX finding.

set -euo pipefail

REPO_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
SCRIPT="$REPO_ROOT/checklists/package-setup.php"
DOC="$REPO_ROOT/references/package-setup.md"
WORK="$(mktemp -d)"
trap 'rm -rf "$WORK"' EXIT
EXIT_CODE=0

grep -oE "report\('[A-Z]+[0-9]+'" "$SCRIPT" | grep -oE '[A-Z]+[0-9]+' | sort -u > "$WORK/script-ids"
grep -E '^\| `' "$DOC" | cut -d'|' -f2 | grep -oE '[A-Z]+[0-9]+' | sort -u > "$WORK/doc-ids"

echo "[check-package-setup] the script and the reference have the same IDs..."
if ! diff "$WORK/script-ids" "$WORK/doc-ids"; then
    echo "FAIL: '<' is only in the script, '>' is only in the reference"
    EXIT_CODE=1
fi

# new_repo <name> <fluent-validation version>
new_repo() {
    mkdir -p "$WORK/$1/"{.config,.github/workflows,app/Models,app/Http/Requests,app/Jobs,config,database/factories,routes,tests}
    cd "$WORK/$1"
    git init -q -b main .
    git remote add origin https://example.com/fixture.git
    git update-ref refs/remotes/origin/main "$(git -c user.name=ci -c user.email=ci@example.com -c commit.gpgsign=false commit-tree "$(git hash-object -t tree -w /dev/null)" -m fixture)"
    git symbolic-ref refs/remotes/origin/HEAD refs/remotes/origin/main
    cat > composer.json <<JSON
{"name": "acme/fixture", "type": "project",
 "require": {"laravel/framework": "^13.0", "sentry/sentry-laravel": "^4.20", "sandermuller/laravel-fluent-validation": "^1.0"},
 "require-dev": {"hihaho/phpstan-rules": "^4.4", "hihaho/rector-rules": "^1.8", "larastan/larastan": "^3.12", "sandermuller/boost-core": "^1.16",
  "sandermuller/boost-pipeline": "^0.24", "sandermuller/boost-skills": "^2.75", "sandermuller/phpstan-preset": "^2.4", "sandermuller/rector-preset": "^2.9", "sandermuller/richter": "^0.92", "tomasvotruba/type-coverage": "^2.4"}}
JSON
    cat > composer.lock <<JSON
{"packages": [{"name": "laravel/framework", "version": "v13.40.0"}, {"name": "sentry/sentry-laravel", "version": "4.20.0"}, {"name": "sandermuller/laravel-fluent-validation", "version": "$2"}],
 "packages-dev": [
  {"name": "hihaho/phpstan-rules", "version": "4.4.0"}, {"name": "hihaho/rector-rules", "version": "1.8.0"},
  {"name": "larastan/larastan", "version": "v3.16.0"}, {"name": "sandermuller/boost-core", "version": "1.16.0"},
  {"name": "sandermuller/boost-pipeline", "version": "0.24.2"}, {"name": "sandermuller/boost-skills", "version": "2.75.0"},
  {"name": "sandermuller/phpstan-preset", "version": "2.4.7"}, {"name": "sandermuller/rector-preset", "version": "2.9.6"},
  {"name": "sandermuller/richter", "version": "0.92.13"}, {"name": "tomasvotruba/type-coverage", "version": "2.5.1"}]}
JSON
    printf '<?php\nclass A { protected function casts(): array { return []; } }\n' > app/Models/A.php
    printf '<?php\nuse Illuminate\\Contracts\\Queue\\ShouldQueue;\nclass J implements ShouldQueue {}\n' > app/Jobs/J.php
    printf '<?php\n' | tee database/factories/F.php routes/web.php tests/T.php config/app.php > /dev/null
    printf '@AGENTS.md\n' > CLAUDE.md
    printf '# Agents\n' > AGENTS.md
}

# expect <repo> <present|absent> <ID>...
expect() {
    local repo="$1" mode="$2"
    shift 2
    git -C "$WORK/$repo" add -A
    php "$SCRIPT" "$WORK/$repo" > "$WORK/$repo.out" 2>&1 || { echo "FAIL: the script failed on '$repo'"; EXIT_CODE=1; }

    if grep -qE 'Warning|Notice|Deprecated|Fatal' "$WORK/$repo.out"; then
        echo "FAIL: PHP reported a problem on '$repo'"
        EXIT_CODE=1
    fi

    for id in "$@"; do
        if grep -qE "(FIX|ASK) $id " "$WORK/$repo.out"; then
            [[ "$mode" == present ]] || { echo "FAIL: $id must not fire in '$repo'"; EXIT_CODE=1; }
        else
            [[ "$mode" == absent ]] || { echo "FAIL: $id must fire in '$repo'"; EXIT_CODE=1; }
        fi
    done
}

IDS=(BOOST2 BOOST3 BOOST5 BOOST15 PIPE1 PIPE2 PIPE3 RICHTER2 RICHTER5 RICHTER12 RICHTER13 FLUENT1 FLUENT5 STAN1 STAN2 STAN3 STAN4 STAN5 STAN9 STAN10 STAN15 RECTOR1 RECTOR2 RECTOR5 RECTOR6 RECTOR7 RECTOR8 RECTOR9 BLADE1 BLADE2 BLADE3)

echo "[check-package-setup] each planted problem is reported..."
new_repo bad 1.55.0
cat > .config/boost.php <<'PHP'
<?php
// 'rector' => true in a comment does not count.
return BoostConfig::configure()
    ->withAllowedVendors(['sandermuller/boost-skills'])
    ->withTags(['php', 'github', 'sentry'])
    ->withConventions(['github' => ['default_base_branch' => 'develop']]);
PHP
cat > .config/pipeline.php <<'PHP'
<?php
function databaseName(): string { return 'x'; }
return ['a' => Pipeline::configure(), 'b' => Pipeline::configure()->withPurpose('b')];
PHP
echo '{"mcpServers": {"pipeline": {"command": "php", "args": ["artisan", "mcp:start", "pipeline"]}}}' > .mcp.json
cat > config/richter.php <<'PHP'
<?php
return ['default_base' => 'origin/master', 'risk_thresholds' => [], 'tests' => ['tooling_packages' => ['acme/gone']]];
PHP
cat > app/Http/Requests/R.php <<'PHP'
<?php
use Illuminate\Foundation\Http\FormRequest;
class R extends FormRequest { public function rules(): array { return ['items.*' => 'string']; } }
PHP
cat > phpstan.neon.dist <<'NEON'
parameters:
    paths:
        - app
    reportUnmatchedIgnoredErrors: false
    type_coverage:
        declare: 100
    ignoreErrors:
        - '#Call to an undefined method .*#'
NEON
printf 'parameters:\n' > phpstan-extra.stub
cat > .github/workflows/qa.yml <<'YML'
on:
  push:
    paths:
      - 'phpstan.neon.dist'
jobs:
  qa:
    steps:
      - with:
          key: phpstan-${{ hashFiles('composer.lock') }}
      - run: vendor/bin/phpstan analyse
      - run: vendor/bin/rector process --dry-run
      - name: Save Rector cache
        if: github.ref == 'refs/heads/main'
        uses: actions/cache/save@v6
        with:
          path: .cache/rector/
          key: rector-cache-${{ hashFiles('rector.php') }}
YML
cat > rector.php <<'PHP'
<?php
return Preset::app()
    ->withPaths([__DIR__ . '/app'])
    ->withConfiguredRule(NativeFunctionFlagArgumentToNamedRector::class, [
        NativeFunctionFlagArgumentToNamedRector::FUNCTION_FLAG_ARGUMENTS => [
            'in_array' => [2 => 'strict'],
            'array_search' => [2 => 'strict'],
            'json_decode' => [1 => 'associative'],
        ],
    ])
    ->withSkip([
        RenameClassRector::class,
        __DIR__ . '/bootstrap/cache',
        SomeRector::class => [__DIR__ . '/app/Gone', __DIR__ . '/app/Lost/*'],
    ]);
PHP
# The rule file is there, but the index names only another file. A test with a @phpstan tag is no guard.
mkdir -p resources/views .ai/rules
printf '@php($a = 1)\n@php ($b = 2)\n@php\n    $c = 3;\n@endphp\n' > resources/views/a.blade.php
cp "$REPO_ROOT/stubs/laravel-project/.ai/rules/views.md" .ai/rules/views.md
printf '| app/** | .ai/rules/reviews.md |\n' > .ai/rules/index.md
printf "<?php\n/** @phpstan-type A array{} */\n\$view = 'a.blade.php';\n" > tests/T.php
expect bad present "${IDS[@]}"

if ! grep -q 'BLADE1 .* 2 inline .* in 1 views' "$WORK/bad.out"; then
    echo "FAIL: BLADE1 must count 2 directives in 1 view"
    EXIT_CODE=1
fi

if ! grep -q 'RECTOR5 .* app/Gone, app/Lost/\*' "$WORK/bad.out"; then
    echo "FAIL: RECTOR5 must name the lost folder and the pattern in a lost folder"
    EXIT_CODE=1
fi

# A combined cache step saves only after success, whatever its own condition says.
perl -pi -e 's/cache\/save\@/cache\@/; s/if: github\.ref.*/if: always()/' .github/workflows/qa.yml
expect bad present RECTOR9

echo "[check-package-setup] a clean repo gets none of them..."
new_repo good 1.61.1
cat > .config/boost.php <<'PHP'
<?php
return BoostConfig::configure()
    ->withAllowedVendors(['sandermuller/boost-skills', 'sandermuller/laravel-fluent-validation', 'sandermuller/richter'])
    ->withTags(['php', Tag::Github])
    ->withConventions(['quality' => ['rector' => true], 'sentry' => ['organization' => 'acme', 'project' => 'fixture']]);
PHP
cat > .config/pipeline.php <<'PHP'
<?php
use function base_path;
$name = static fn (): string => 'a new class or function name, and one more require of the task';
return ['a' => Pipeline::configure()->withPurpose('a'), 'b' => Pipeline::configure()->withPurpose('b')];
PHP
echo '{"mcpServers": {"pipeline": {"args": ["vendor/bin/boost-pipeline-mcp", "php", "artisan", "mcp:start", "pipeline"]}, "richter": {}}}' > .mcp.json
cat > config/richter.php <<'PHP'
<?php
return ['default_base' => 'origin/main', 'tests' => ['tooling_packages' => ['sandermuller/rector-preset']]];
PHP
cat > app/Http/Requests/R.php <<'PHP'
<?php
use Illuminate\Foundation\Http\FormRequest;
class R extends FormRequest { use HasFluentRules; public function rules(): array { return ['items.*' => 'string']; } }
PHP
printf 'includes:\n    - phpstan.php\n' > phpstan.neon.dist
printf 'parameters:\n' > phpstan-extra.stub
cp "$REPO_ROOT/stubs/laravel-project/phpstan.php" phpstan.php
cp "$REPO_ROOT/stubs/shared/.github/workflows/phpstan.yml" "$REPO_ROOT/stubs/shared/.github/workflows/rector-check.yml" .github/workflows/
sed 's/php__PHP_VERSION_NEON__/php85/' "$REPO_ROOT/stubs/laravel-project/rector.php" > rector.php
mkdir -p resources/views .ai/rules tests/Unit/Blade
printf '@php\n    $a = 1;\n@endphp\n' > resources/views/a.blade.php
cp "$REPO_ROOT/stubs/laravel-project/.ai/rules/views.md" .ai/rules/views.md
cp "$REPO_ROOT/stubs/laravel-project/tests/Unit/Blade/InlinePhpDirectiveTest.php" tests/Unit/Blade/
printf '| resources/views/**/*.blade.php | .ai/rules/views.md |\n' > .ai/rules/index.md
expect good absent "${IDS[@]}"
printf -- '- [Blade views](views.md)\n' > .ai/rules/index.md
expect good absent BLADE3

echo "[check-package-setup] valid but unusual config gets none of them..."
new_repo odd 1.x-dev
# Another default branch, that the config reads from the environment.
git update-ref refs/remotes/origin/develop refs/remotes/origin/main
git symbolic-ref refs/remotes/origin/HEAD refs/remotes/origin/develop
perl -pi -e 's/"require": \{/"require": {"sandermuller\/laravel-queue-insights": "^0.25", "sandermuller\/json": "^1.0", /' composer.json
cat > .config/boost.php <<'PHP'
<?php
return BoostConfig::configure()
    ->withAgents([Agent::CLAUDE_CODE])
    ->withAllowedVendors(['sandermuller/boost-skills', 'sandermuller/laravel-fluent-validation', 'sandermuller/richter'])
    ->withTags(['php', 'github'])
    ->withConventions(['quality' => ['rector' => true], 'github' => ['default_base_branch' => $base]]);
PHP
rm CLAUDE.md
ln -s AGENTS.md CLAUDE.md
printf "<?php\nreturn ['a' => Pipeline::configure()];\n" > .config/pipeline.php
echo '{"mcpServers": {"pipeline": {"command": "php", "args": "./vendor/bin/boost-pipeline-mcp php artisan mcp:start pipeline"}}}' > .mcp.json
printf "<?php\nreturn ['default_base' => env('RICHTER_BASE', 'origin/develop')];\n" > config/richter.php
cat > config/queue-insights.php <<'PHP'
<?php
return ['capture' => ['payloads' => 'metadata', 'other' => 'full']];
PHP
cat > routes/web.php <<'PHP'
<?php
// Schedule::command('queue-insights:snapshot');
Gate::define('viewQueueInsights', fn () => true);
PHP
printf "<?php\n\$json = (string) json_encode(\$data, JSON_INVALID_UTF8_SUBSTITUTE);\n" > app/Export.php
cat > app/Http/Requests/R.php <<'PHP'
<?php
use Illuminate\Foundation\Http\FormRequest;
class R extends FormRequest { public function rules(): array { return ['name' => ['regex:/^[a-z].*$/']]; } }
PHP
printf 'parameters:\n    paths:\n        - app\n        - tests\n' > phpstan.dist.neon
cat > .github/workflows/qa.yml <<'YML'
on:
  push:
    paths: ['**', '!docs/**', '!phpstan.neon']
jobs:
  qa:
    steps:
      - with:
          key: phpstan-vendor-${{ hashFiles('composer.lock') }}
      - with:
          key: phpstan-${{ hashFiles('composer.lock', 'app/**/*.php') }}
      - run: vendor/bin/phpstan analyse
      - uses: actions/cache/restore@v6
        with:
          path: .cache/rector/
          key: rector-${{ hashFiles('composer.lock') }}-${{ github.sha }}
      - run: vendor/bin/rector process --dry-run
      - if: always() && github.ref == 'refs/heads/develop'
        uses: "actions/cache/save@v6"
        with:
          path: .cache/rector/
          key: rector-${{ hashFiles('composer.lock') }}-${{ github.sha }}
      - uses: actions/cache@v6
        with:
          path: vendor
          key: vendor-${{ hashFiles('composer.lock', 'rector.php') }}
      - uses: actions/cache@v6
        with:
          path: vendor
          key: rector-vendor-${{ hashFiles('composer.lock') }}
YML
printf '/node_modules/\n' > .gitignore
mkdir -p rector
printf "<?php\nreturn __DIR__ . '/names.php';\n" > rector/extra.php
cat > rector.php <<'PHP'
<?php
return Preset::app()
    ->withPaths(['app', 'config/', './database', 'routes', 'tests'])
    ->withSkip([__DIR__ . '/node_modules', __DIR__ . '/app/**/Generated/*']);
PHP
expect odd absent BOOST3 BOOST14 PIPE1 RICHTER2 FLUENT1 FLUENT5 STAN9 STAN10 RECTOR5 RECTOR7 RECTOR9 QUEUE2 QUEUE8 JSON1 GEN2
perl -pi -e 's/\[\x27app\x27.*tests\x27\]/[__DIR__]/' rector.php
expect odd absent RECTOR7

# A search does not open an environment file, also not a tracked example.
printf "<?php\nuse SanderMuller\\\\Richter\\\\Graph;\n" | perl -pe 's/\\\\/\\/g' > app/Impact.php
perl -pi -e 's/"require": \{/"require": {"sandermuller\/richter": "^0.92", /' composer.json
expect odd present RICHTER11
printf 'X=richter:warm\n' > .env.example
expect odd present RICHTER11

rm -rf .git
php "$SCRIPT" . > "$WORK/nogit.out" 2>&1 || true
grep -q ' GEN2 ' "$WORK/nogit.out" || { echo "FAIL: GEN2 must fire without git"; EXIT_CODE=1; }

echo "[check-package-setup] a repo made from the stubs gets no FIX finding..."
for category in php-package composer-plugin phpstan-extension rector-extension laravel-package laravel-package-spatie filament-plugin nova-tool; do
    mkdir -p "$WORK/stub-$category"
    cd "$WORK/stub-$category"
    cp -R "$REPO_ROOT/stubs/shared/." .
    cp -R "$REPO_ROOT/stubs/$category/." .
    find . -type f -exec perl -pi -e "s/php__PHP_VERSION_NEON__/php84/g; s/__SKILL_TAGS__/, 'php'/g; s/__PHP_VERSION__/^8.4/g; s/__(VENDOR|PACKAGE|PACKAGE_STUDLY)__/acme/g" {} +

    # The bootstrap phases add this line in a PHPUnit repo.
    if ! grep -q '"pestphp/pest"' composer.json; then
        perl -pi -e "s/^(\s*)'quality' => \[/\$1'testing' => ['backend_framework' => 'phpunit'],\n\$1'quality' => [/" .config/boost.php
    fi

    # A lock with the lowest version that each constraint accepts.
    php -r '
        $composer = json_decode(file_get_contents("composer.json"), true);
        $lock = static fn (array $packages): array => array_map(
            static fn (string $name, string $constraint): array => ["name" => $name, "version" => preg_match("/\d+(\.\d+)*/", $constraint, $match) === 1 ? implode(".", array_pad(explode(".", $match[0]), 3, "0")) : "dev-main"],
            array_keys($packages),
            $packages,
        );
        file_put_contents("composer.lock", json_encode(["packages" => $lock($composer["require"] ?? []), "packages-dev" => $lock($composer["require-dev"] ?? [])]));
    '
    git init -q -b main .
    git add -A
    php "$SCRIPT" . > "$WORK/$category.out" 2>&1 || { echo "FAIL: the script failed on the $category stubs"; EXIT_CODE=1; }

    if grep -E ' FIX |Warning|Deprecated|Fatal' "$WORK/$category.out"; then
        echo "FAIL: a new $category repo gets the lines above. Change the stub, the bootstrap phase or the check"
        EXIT_CODE=1
    fi
done

if [[ $EXIT_CODE -eq 0 ]]; then
    echo "[check-package-setup] OK"
fi

exit $EXIT_CODE
