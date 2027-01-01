<?php

declare(strict_types=1);

/**
 * Finds setup gaps in the sandermuller/* and hihaho/* packages that a repo uses, and
 * in an app also the Blade rule that repo-init added after the app was set up.
 *
 * Usage: php package-setup.php [repo]     (default: the current directory)
 *
 * Read-only. It reads files that git tracks plus composer metadata, runs no code
 * of the repo, boots no app and opens no environment file. Each line it prints has
 * an ID that `references/package-setup.md` explains: the fix, and when to ignore it.
 *
 * FIX = traced to a rule that holds in every repo. ASK = needs a decision by a person.
 */
$root = realpath($argv[1] ?? '.');

if ($root === false || ! is_file("{$root}/composer.json")) {
    fwrite(STDERR, "No composer.json in the given directory.\n");
    exit(2);
}

chdir($root);

/** @var list<array{string, string, string, string}> $findings */
$findings = [];
$report = static function (string $id, string $kind, string $severity, string $message) use (&$findings): void {
    $findings[] = [$id, $kind, $severity, $message];
};

// ── Helpers ────────────────────────────────────────────────────────────────

$json = static function (string $file): array {
    $data = is_file($file) ? json_decode((string) file_get_contents($file), true) : [];

    return is_array($data) ? $data : [];
};
$git = static function (string ...$args): array {
    // A search never opens an environment file, also not a tracked one.
    $args = $args[0] === 'grep' ? [...$args, ':(exclude,glob)**/.env*'] : $args;
    $command = 'git -c core.quotePath=false ' . implode(' ', array_map(escapeshellarg(...), $args)) . ' 2>/dev/null';

    return array_values(array_filter(explode("\n", (string) shell_exec($command)), static fn (string $line): bool => $line !== ''));
};
// Tracked files whose content matches an extended regex. Never use \b: git grep on macOS finds nothing with it.
$grep = static fn (string $pattern, string ...$paths): array => $git('grep', '-lE', '-e', $pattern, '--', ...$paths);
// Source without comments, so a commented-out call never counts.
$code = static function (string $file): string {
    if (! is_file($file)) {
        return '';
    }

    if (str_ends_with($file, '.php')) {
        return php_strip_whitespace($file);
    }

    return (string) preg_replace('/(^|\s)#.*$/m', '$1', (string) file_get_contents($file));
};
// The balanced [...] value of an array key, or null when the key is absent or holds no array.
$block = static function (string $source, string $key): ?string {
    if (preg_match('/[\'"]' . preg_quote($key, '/') . '[\'"]\s*=>\s*\[/', $source, $match, PREG_OFFSET_CAPTURE) !== 1) {
        return null;
    }

    $start = $match[0][1] + strlen($match[0][0]) - 1;
    $depth = 0;
    $quote = null;

    for ($i = $start, $length = strlen($source); $i < $length; $i++) {
        $char = $source[$i];

        if ($quote !== null) {
            if ($char === '\\') {
                $i++;
            } elseif ($char === $quote) {
                $quote = null;
            }

            continue;
        }

        if ($char === "'" || $char === '"') {
            $quote = $char;
        } elseif ($char === '[') {
            $depth++;
        } elseif ($char === ']' && --$depth === 0) {
            return substr($source, $start, $i - $start + 1);
        }
    }

    return null;
};
$strings = static function (?string $source): array {
    preg_match_all('/\'((?:[^\'\\\\]|\\\\.)*)\'|"((?:[^"\\\\]|\\\\.)*)"/', (string) $source, $matches);

    return array_values(array_map(stripslashes(...), array_filter(array_map(static fn (string $a, string $b): string => $a . $b, $matches[1], $matches[2]))));
};
// The string value of a key, also as the default of env(). Null when the key is there, but holds something else.
$value = static function (string $source, string $key, string $default): ?string {
    $name = '[\'"]' . preg_quote($key, '/') . '[\'"]\s*=>\s*';

    if (preg_match("/{$name}(?:env\(\s*['\"]\w+['\"]\s*,\s*)?['\"]([^'\"]+)['\"]\s*[,)\]]/", $source, $match) === 1) {
        return $match[1];
    }

    return preg_match("/{$name}/", $source) === 1 ? null : $default;
};
$some = static fn (array $items, int $max = 3): string => implode(', ', array_slice($items, 0, $max)) . (count($items) > $max ? ', …' : '');

$composer = $json('composer.json');
$lock = $json('composer.lock') ?: ['packages' => $json('vendor/composer/installed.json')['packages'] ?? []];
$direct = ($composer['require'] ?? []) + ($composer['require-dev'] ?? []);
$devLocked = array_column($lock['packages-dev'] ?? [], 'name');
$versions = [];

foreach ([...$lock['packages'] ?? [], ...$lock['packages-dev'] ?? []] as $package) {
    $versions[$package['name']] = ltrim((string) $package['version'], 'v');
}

$has = static fn (string $package): bool => isset($versions[$package]) || isset($direct[$package]);
// Unknown and dev-* versions count as new enough: the check then asks for a look instead of staying silent.
$atLeast = static fn (string $package, string $version): bool => $has($package)
    && (! isset($versions[$package]) || str_starts_with($versions[$package], 'dev-') || str_ends_with($versions[$package], '-dev') || version_compare($versions[$package], $version, '>='));
$tracked = $git('ls-files');
$trackedIn = static fn (string $prefix, string $suffix = ''): array => array_values(array_filter(
    $tracked,
    static fn (string $file): bool => str_starts_with($file, $prefix) && str_ends_with($file, $suffix),
));
$isApp = ($composer['type'] ?? '') === 'project' && $has('laravel/framework');
$originHead = preg_replace('#^origin/#', '', $git('symbolic-ref', '--short', 'refs/remotes/origin/HEAD')[0] ?? '');
$workflows = $trackedIn('.github/workflows/');

if ($versions === []) {
    $report('GEN1', 'ASK', 'LOW', 'No composer.lock and no vendor/: version checks used the constraints only. Install first for a full result.');
}

if ($tracked === []) {
    $report('GEN2', 'ASK', 'HIGH', 'Git lists no tracked files here, so every check that searches the source is wrong. Run `git status` first.');
}

// ── Boost: boost-core, boost-skills, project-boost-laravel, boost-pipeline ─

$boostFiles = array_values(array_filter(['.config/boost.php', 'boost.php'], is_file(...)));

if (count($boostFiles) === 2) {
    $report('BOOST1', 'FIX', 'HIGH', 'Both .config/boost.php and boost.php exist: every boost command stops.');
}

if ($boostFiles !== []) {
    $boost = $code($boostFiles[0]);
    $call = static function (string $method) use ($boost, $block): string {
        // Reuse the array scanner: turn `->method([` into a key.
        return (string) $block((string) preg_replace('/->' . $method . '\(\s*\[/', "'{$method}' => [", $boost, 1), $method);
    };
    $vendors = $strings($call('withAllowedVendors'));
    $excluded = $strings($call('withExcludedSkills'));
    $tagSource = $call('withTags');
    $tags = $strings($tagSource);
    preg_match_all('/Tag::(\w+)/', $tagSource, $tagMatches);
    $tags = array_map(strtolower(...), [...$tags, ...$tagMatches[1]]);
    $hostSkill = static fn (string $skill): bool => is_dir(".ai/skills/{$skill}") || in_array("sandermuller/boost-skills:{$skill}", $excluded, true);
    $boostSkills = in_array('sandermuller/boost-skills', $vendors, true);

    if ($boostSkills && in_array('php', $tags, true) && is_file('rector.php') && ! $hostSkill('backend-quality')
        && preg_match('/[\'"]rector[\'"]\s*=>\s*true/', $boost) !== 1) {
        $report('BOOST2', 'FIX', 'MEDIUM', 'rector.php exists, but the convention quality.rector is not true: the synced backend-quality skill tells agents to skip Rector.');
    }

    $baseReaders = array_filter(['codex-review', 'final-verification-review', 'pull-requests', 'prune-tests'], static fn (string $skill): bool => ! $hostSkill($skill));
    $base = $value($boost, 'default_base_branch', 'main');

    if ($boostSkills && in_array('github', $tags, true) && $baseReaders !== [] && $originHead !== '' && $base !== null && $base !== $originHead) {
        $report('BOOST3', 'FIX', 'MEDIUM', "Skills use the base branch '{$base}', but the default branch is '{$originHead}': set the convention github.default_base_branch.");
    }

    if ($has('phpunit/phpunit') && isset($direct['phpunit/phpunit']) && ! isset($direct['pestphp/pest']) && $boostSkills && in_array('php', $tags, true)
        && ! $hostSkill('backend-quality') && ! str_contains($boost, 'backend_framework')) {
        $report('BOOST4', 'FIX', 'LOW', 'PHPUnit repo without the convention testing.backend_framework: the synced skills show Pest commands.');
    }

    $family = ['sandermuller/richter', 'sandermuller/laravel-fluent-validation', 'sandermuller/laravel-fluent-validation-rector', 'sandermuller/stopwatch', 'sandermuller/boost-skills'];
    $missing = array_values(array_filter($family, static fn (string $package): bool => isset($direct[$package]) && ! in_array($package, $vendors, true)));

    if ($missing !== []) {
        $report('BOOST5', 'FIX', 'MEDIUM', 'Installed, but not in withAllowedVendors(), so agents do not get their skills: ' . implode(', ', $missing));
    }

    $others = array_values(array_filter(array_keys($direct), static fn (string $package): bool => ! in_array($package, [...$family, ...$vendors, 'laravel/boost'], true)
        && (glob("vendor/{$package}/resources/boost/skills/*") ?: glob("vendor/{$package}/resources/boost/guidelines/*") ?: []) !== []));

    if ($isApp && $others !== []) {
        $report('BOOST6', 'ASK', 'LOW', count($others) . ' more direct dependencies ship skills or guidelines that do not sync: ' . $some($others, 8));
    }

    $dead = $versions === [] ? [] : array_values(array_filter($vendors, static fn (string $package): bool => $package !== 'laravel/boost' && $package !== ($composer['name'] ?? '') && ! $has($package)
        // The shared stub lists both umbrellas for every package on purpose.
        && ($isApp || ! str_starts_with($package, 'sandermuller/package-boost-'))));

    if ($dead !== []) {
        $report('BOOST7', 'FIX', 'LOW', 'withAllowedVendors() lists packages that are not installed: ' . implode(', ', $dead));
    }

    $wrapper = $has('sandermuller/project-boost-laravel');

    if ($wrapper && $atLeast('sandermuller/project-boost-laravel', '0.8.1') && preg_match('/withSkillRenderers\(\s*\[\s*new BladeRenderer\(\)\s*,?\s*\]/', $boost) === 1) {
        $report('BOOST8', 'FIX', 'LOW', 'withSkillRenderers([new BladeRenderer()]) is redundant, and it stops `boost doctor` from reading the drift.');
    }

    if (is_dir('app/Mcp') && ! in_array('mcp', $tags, true) && ! in_array('laravel/mcp', $vendors, true)) {
        $report('BOOST9', 'FIX', 'LOW', "app/Mcp exists, but the tag 'mcp' is not set: the mcp-development skill does not sync.");
    }

    if ($isApp && count($trackedIn('database/migrations/', '.php')) > 3 && ! in_array('database', $tags, true) && $boostSkills) {
        $report('BOOST10', 'FIX', 'LOW', "The app has migrations, but the tag 'database' is not set: the migration and database-safety guidance does not sync.");
    }

    if ($wrapper) {
        $absent = [];

        foreach (['livewire/flux' => ['fluxui-development', ['laravel', 'frontend']], 'livewire/volt' => ['volt-development', ['laravel', 'livewire', 'frontend']], 'laravel/wayfinder' => ['wayfinder-development', ['laravel', 'frontend']], 'livewire/livewire' => ['livewire-development', []]] as $package => [$skill, $needs]) {
            if (! $has($package) && array_diff($needs, $tags) === [] && ! in_array("laravel/boost:{$skill}", $excluded, true) && $versions !== []) {
                $absent[] = $skill;
            }
        }

        // One package, three skills: an app uses at most one of the frontends.
        if (! $has('inertiajs/inertia-laravel') && $versions !== []) {
            $absent = [...$absent, ...array_filter(['inertia-react-development', 'inertia-svelte-development', 'inertia-vue-development'], static fn (string $skill): bool => ! in_array("laravel/boost:{$skill}", $excluded, true))];
        }

        if ($absent !== []) {
            $report('BOOST11', 'FIX', 'LOW', 'laravel/boost skills sync for packages the app does not have; add them to withExcludedSkills(): ' . implode(', ', $absent));
        }
    }

    preg_match_all('/githubPath\(\s*[\'"]([^\'"]+)[\'"]\s*,\s*[\'"]([^\'"]+)[\'"]/', $boost, $remotes, PREG_SET_ORDER);

    foreach ($remotes as [, $source, $ref]) {
        if (preg_match('/^([0-9a-f]{40}|v?\d+\.\d+.*)$/', $ref) !== 1) {
            $report('BOOST12', 'FIX', 'MEDIUM', "Remote skill source {$source} follows the moving ref '{$ref}': pin it to a commit SHA.");
        }
    }

    if (! str_contains($boost, 'withGitignoreManagement(false)')) {
        $generated = $git('-c', 'core.excludesFile=/dev/null', 'ls-files', '-ci', '--exclude-standard', '--', '.claude/skills', '.claude/commands', '.claude/agents/boost', '.agents', '.github/skills', '.github/prompts', '.cursor', '.junie', '.codex', '.boost', '.config/boost');

        if ($generated !== []) {
            $report('BOOST13', 'FIX', 'MEDIUM', count($generated) . ' generated agent files are tracked although .gitignore lists them: ' . $some($generated));
        }
    }

    if ($atLeast('sandermuller/boost-core', '1.12.0') && isset($versions['sandermuller/boost-core']) && preg_match('/CLAUDE_CODE|claude-code/', $boost) === 1
        && is_file('CLAUDE.md') && is_file('AGENTS.md') && realpath('CLAUDE.md') !== realpath('AGENTS.md') && preg_match('/(^|\s)@(\.\/)?AGENTS\.md/m', (string) file_get_contents('CLAUDE.md')) !== 1) {
        $report('BOOST14', 'FIX', 'MEDIUM', 'CLAUDE.md has no @AGENTS.md import, so Claude Code does not read the synced guidelines.');
    }

    if ($has('sentry/sentry-laravel') && $boostSkills && $atLeast('sandermuller/boost-skills', '2.75.0') && $block($boost, 'sentry') === null) {
        $report('BOOST15', 'ASK', 'MEDIUM', 'The app reports to Sentry, but no convention names its project: an agent has to guess where to search.');
    }
}

if (is_file('.config/pipeline.php') && $has('sandermuller/boost-pipeline')) {
    $pipeline = $code('.config/pipeline.php');
    $server = $json('.mcp.json')['mcpServers']['pipeline'] ?? null;

    if ($server !== null && $atLeast('sandermuller/boost-pipeline', '0.24.0') && ! str_contains((string) json_encode($server, JSON_UNESCAPED_SLASHES), 'vendor/bin/boost-pipeline-mcp')) {
        $report('PIPE1', 'FIX', 'MEDIUM', 'The pipeline server in .mcp.json runs without the vendor/bin/boost-pipeline-mcp supervisor, so it keeps old code after a Composer change.');
    }

    // The server refuses to reload a config that a second run would declare twice. Tokens, because prose in a step can say "class".
    $tokens = array_values(array_filter(PhpToken::tokenize($pipeline), static fn (PhpToken $token): bool => ! $token->isIgnorable()));
    // A method of an anonymous class is no declaration, so named functions are not checked next to one.
    $anonymousClass = preg_match('/new (readonly )?class/', $pipeline) === 1;
    $declares = array_filter($tokens, static fn (PhpToken $token, int $i): bool => $token->is([T_INCLUDE, T_INCLUDE_ONCE, T_REQUIRE, T_REQUIRE_ONCE, ...$anonymousClass ? [] : [T_CONST]])
        || ($token->is([T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM, ...$anonymousClass ? [] : [T_FUNCTION]]) && ($tokens[$i + 1] ?? null)?->is(T_STRING) === true && ! ($tokens[$i - 1] ?? null)?->is([T_USE, T_DOUBLE_COLON]))
        || ($token->is(T_STRING) && $token->text === 'define' && ($tokens[$i + 1] ?? null)?->is('(') === true), ARRAY_FILTER_USE_BOTH) !== [];

    if ($atLeast('sandermuller/boost-pipeline', '0.21.0') && $declares) {
        $report('PIPE2', 'FIX', 'MEDIUM', '.config/pipeline.php declares a named function, class or constant, or includes a file: the server cannot reload it after an edit.');
    }

    $pipelines = substr_count($pipeline, 'Pipeline::configure(');

    if ($pipelines > 1 && substr_count($pipeline, '->withPurpose(') < $pipelines) {
        $report('PIPE3', 'FIX', 'LOW', ($pipelines - substr_count($pipeline, '->withPurpose(')) . " of {$pipelines} pipelines have no withPurpose(): an agent cannot see which one to run.");
    }

    if ($atLeast('sandermuller/boost-pipeline', '0.20.0') && ! str_contains($pipeline, 'withResponseWindow(')) {
        $report('PIPE4', 'ASK', 'LOW', 'No withResponseWindow(): a step of several minutes blocks the MCP call until it ends.');
    }
}

// ── richter ────────────────────────────────────────────────────────────────

if ($has('sandermuller/richter') && $isApp) {
    $richter = $code('config/richter.php');
    $listed = static fn (string $key): array => $strings($block($richter, $key));

    if ($richter === '') {
        $report('RICHTER1', 'FIX', 'MEDIUM', 'config/richter.php is missing: every key has its default, origin/main included.');
    }

    $richterBase = $value($richter, 'default_base', 'origin/main');

    if ($originHead !== '' && $richterBase !== null && $richterBase !== "origin/{$originHead}") {
        $report('RICHTER2', 'FIX', 'HIGH', "default_base is '{$richterBase}', but the default branch is 'origin/{$originHead}': reports use the wrong diff.");
    }

    if ($atLeast('sandermuller/richter', '0.63.0') && $grep('richter:task-slice', '.ai', '.config', 'tools') !== [] && $listed('hub_paths') === [] && $listed('hub_path_prefixes') === []) {
        $report('RICHTER3', 'ASK', 'MEDIUM', 'Agents run richter:task-slice, but task_slice has no hubs, so the list holds every surface a central model reaches.');
    }

    if ($atLeast('sandermuller/richter', '0.88.0') && $devLocked !== []) {
        $candidates = ['hihaho/rector-rules', 'laravel/pint', 'pestphp/pest-plugin-rector', 'sandermuller/boost-skills', 'sandermuller/laravel-fluent-validation-rector', 'sandermuller/phpstan-php-config', 'sandermuller/phpstan-preset', 'sandermuller/rector-preset', 'sandermuller/richter'];
        $tooling = $listed('tooling_packages');
        $locked = array_column($lock['packages-dev'], null, 'name');
        // richter ignores an entry that app code, config or tests name: by package, namespace or binary, or by the tool it extends.
        $add = array_values(array_filter(array_diff(array_intersect($candidates, $devLocked), $tooling), static function (string $name) use ($git, $locked): bool {
            $tool = ['phpstan-extension' => 'phpstan', 'rector-extension' => 'rector'][$locked[$name]['type'] ?? ''] ?? null;
            $needles = [$name, ...array_map(static fn (string $class): string => rtrim($class, '\\'), array_keys($locked[$name]['autoload']['psr-4'] ?? [])), ...array_map(basename(...), $locked[$name]['bin'] ?? []), ...$tool !== null ? [$tool] : [], ...$name === 'sandermuller/richter' ? ["'richter.", '"richter.', "'richter'", '"richter"', 'richter:'] : []];

            return $git('grep', '-liF', ...array_merge(...array_map(static fn (string $needle): array => ['-e', $needle], $needles)), ...['--', 'app', 'bootstrap', 'config', 'database', 'routes', 'tests', ':!config/richter.php']) === [];
        }));

        if ($add !== []) {
            $report('RICHTER4', 'FIX', 'LOW', 'tests.tooling_packages can also hold: ' . implode(', ', $add) . '. An update of only these then skips the full suite.');
        }

        $gone = array_values(array_diff($tooling, $devLocked));

        if ($gone !== []) {
            $report('RICHTER5', 'FIX', 'LOW', 'tests.tooling_packages lists packages that are not in packages-dev, so the entries do nothing: ' . implode(', ', $gone));
        }
    }

    $browserTests = array_values(array_filter($trackedIn('tests/Browser/', 'Test.php')));

    if ($atLeast('sandermuller/richter', '0.67.0') && $browserTests !== [] && isset($direct['laravel/dusk']) && ! str_contains(implode(' ', $listed('unrunnable_paths')), 'tests/Browser')) {
        $report('RICHTER6', 'FIX', 'MEDIUM', count($browserTests) . ' Dusk tests are not in tests.unrunnable_paths: affected-tests selects tests that `artisan test` cannot run.');
    }

    if (isset($direct['inertiajs/inertia-laravel'])) {
        $pages = $value($richter, 'pages_path', 'resources/js/Pages');

        // git, not is_dir(): macOS hides a wrong upper or lower case.
        if ($pages !== null && $trackedIn(trim($pages, '/') . '/') === []) {
            $report('RICHTER7', 'FIX', 'MEDIUM', "No tracked Inertia page below frontend.pages_path '{$pages}' (case-sensitive).");
        }
    }

    $defaults = ['Jobs', 'Listeners', 'Console/Commands', 'Filament', 'Helpers', 'Http/Middleware', 'Livewire', 'Observers'];

    if ($block($richter, 'entry_point_roots') !== null) {
        $dropped = array_values(array_filter(array_diff($defaults, $listed('entry_point_roots')), static fn (string $folder): bool => is_dir("app/{$folder}")));

        if ($dropped !== []) {
            $report('RICHTER8', 'FIX', 'MEDIUM', 'entry_point_roots replaces the default list and leaves out folders that exist: ' . implode(', ', $dropped));
        }
    }

    // `'editor' => null` in the config removes the links as well.
    foreach (preg_match('/[\'"]editor[\'"]\s*=>\s*null/', $richter) === 1 ? [] : $grep('richter:detect-changes.*--html', '.github/workflows') as $workflow) {
        if (preg_match('/(CODE_EDITOR|IGNITION_EDITOR):/', (string) file_get_contents($workflow)) !== 1) {
            $report('RICHTER9', 'FIX', 'LOW', "{$workflow} uploads an HTML report with editor links to a path on the runner.");
        }
    }

    if (isset($composer['require']['sandermuller/richter'])) {
        $use = $git('grep', '-lF', 'SanderMuller\\Richter', '--', 'app', 'bootstrap', 'config', 'database', 'routes', ':!config/richter.php');

        if ($use === []) {
            $report('RICHTER10', 'FIX', 'MEDIUM', 'richter is in require, but no code of the app uses it: move it to require-dev.');
        } elseif ($grep('richter:warm', '.', ':!*.md') === []) {
            $report('RICHTER11', 'ASK', 'HIGH', 'The app uses richter at runtime, but no deploy step runs richter:warm: the first call builds the whole graph (' . $some($use) . ').');
        }
    }

    if (str_contains($richter, 'risk_thresholds')) {
        $report('RICHTER12', 'FIX', 'LOW', 'risk_thresholds is set, but richter does not read it.');
    }

    if (! isset($json('.mcp.json')['mcpServers']['richter'])) {
        $report('RICHTER13', 'FIX', 'LOW', '.mcp.json has no richter server.');
    }

    if (($block($richter, 'benchmark_cases') ?? '[]') !== '[]' && $grep('richter:benchmark', '.github', '.config', 'tools', 'composer.json') === []) {
        $report('RICHTER14', 'ASK', 'LOW', 'benchmark_cases holds fixtures, but nothing runs richter:benchmark.');
    }
}

// ── laravel-fluent-validation, -phpstan, -rector ───────────────────────────

if ($has('sandermuller/laravel-fluent-validation') && $isApp) {
    if (! $atLeast('sandermuller/laravel-fluent-validation', '1.60.0')) {
        $report('FLUENT1', 'FIX', 'HIGH', "Security: laravel-fluent-validation {$versions['sandermuller/laravel-fluent-validation']} can skip wildcard rules such as items.*.price for a crafted key. Fixed in 1.60.0.");
    }

    $rector = $code('rector.php');

    if ($has('sandermuller/laravel-fluent-validation-rector') && $rector !== '') {
        $sets = array_values(array_filter(['RULE_SET', 'SCHEMA', 'VALIDATED_INPUT'], static fn (string $set): bool => ! str_contains($rector, "FluentValidationSetList::{$set}")));

        if ($sets !== []) {
            $old = ! $atLeast('sandermuller/laravel-fluent-validation-rector', '1.21.1') ? ' Raise laravel-fluent-validation-rector to ^1.21.1 first.' : '';
            $report('FLUENT2', 'FIX', 'LOW', 'rector.php leaves out the opt-in sets ' . implode(', ', $sets) . '.' . $old);
        }

        if (str_contains($rector, 'ALLOW_CHAIN_TAIL_ON_ALLOWLISTED') && ! str_contains($rector, 'TREAT_AS_FLUENT_COMPATIBLE')) {
            $report('FLUENT3', 'FIX', 'LOW', 'ALLOW_CHAIN_TAIL_ON_ALLOWLISTED does nothing without TREAT_AS_FLUENT_COMPATIBLE.');
        }
    }

    $suppressed = array_values(array_filter(
        $grep('noUnboundedArrayEach', '*.php', '*.neon', '*.neon.dist'),
        static fn (string $file): bool => str_contains($code($file) . (str_contains((string) file_get_contents($file), '@phpstan-ignore') ? 'noUnboundedArrayEach' : ''), 'noUnboundedArrayEach'),
    ));

    if ($suppressed !== []) {
        $report('FLUENT4', 'ASK', 'MEDIUM', 'The rule against arrays without a maximum is suppressed in ' . $some($suppressed) . ': a request can then send any number of items.');
    }

    $without = [];
    $wildcard = 0;

    foreach ($grep('^use Illuminate.Foundation.Http.FormRequest( as [A-Za-z]+)?;', 'app/*.php') as $file) {
        $source = $code($file);

        if (preg_match('/class \w+ extends /', $source) === 1 && preg_match('/function (rules|schema)\(/', $source) === 1 && preg_match('/\{[^{}]*?\buse [^;]*HasFluentRules/', $source) !== 1
            && preg_match('/function rules\([^)]*\)[^{]*\{\s*return \[\s*\];/', $source) !== 1) {
            // A `*` in an array key, not in a regex rule.
            $arrays = preg_match('/[\'"][\w.*-]*\*[\w.*-]*[\'"]\s*=>/', $source) === 1 || (str_contains($source, 'FluentRule') && str_contains($source, '->each('));

            // Plain rules without an array gain nothing from the trait.
            if ($arrays || str_contains($source, 'FluentRule')) {
                $without[] = $file;
                $wildcard += (int) $arrays;
            }
        }
    }

    if ($without !== []) {
        $report('FLUENT5', 'FIX', $wildcard > 0 ? 'MEDIUM' : 'LOW', count($without) . " form requests with fluent or array rules lack the HasFluentRules trait ({$wildcard} with array rules): " . $some($without));
    }
}

// ── PHPStan: phpstan-rules, phpstan-preset, phpstan-php-config ─────────────

$phpstanFiles = array_values(array_filter(['phpstan.php', 'phpstan.neon', 'phpstan.neon.dist', 'phpstan.dist.neon'], is_file(...)));

if ($phpstanFiles !== []) {
    $phpstan = implode("\n", array_map($code(...), $phpstanFiles));
    $larastan = $has('larastan/larastan') && ! $has('calebdw/phpstan-laravel');

    if ($larastan && $isApp && $atLeast('larastan/larastan', '3.10.0') && ! str_contains($phpstan, 'parseModelCastsMethod') && $grep('function casts\(\)', 'app/*.php') !== []) {
        $report('STAN1', 'FIX', 'MEDIUM', 'parseModelCastsMethod is not set: larastan ignores the casts() methods, so a cast date is typed as string.');
    }

    $queueKey = $larastan ? 'checkUniqueJobUniqueFor' : 'uniqueJobUniqueFor';

    if ($isApp && ($larastan ? $atLeast('larastan/larastan', '3.12.0') : $has('calebdw/phpstan-laravel')) && ! str_contains($phpstan, $queueKey) && $grep('ShouldQueue|Bus::batch', 'app/*.php') !== []) {
        $report('STAN2', 'FIX', 'MEDIUM', 'The queue job rules are off (unique lock without a time limit, unserialized models, cancelled batches).');
    }

    $paths = preg_match('/->withPaths\(\s*\[(.*?)\]/s', $phpstan, $match) === 1 ? $strings($match[1]) : null;

    // The paths of the analysis are one level below `parameters:`; an ignore entry has its paths deeper.
    if ($paths === null && preg_match('/^parameters:[ \t]*\n(?:[ \t]*\n)*([ \t]+)/m', $phpstan, $indent) === 1) {
        if (preg_match('/^' . $indent[1] . 'paths:[ \t]*\[([^\]]*)\]/m', $phpstan, $match) === 1) {
            $paths = array_map(static fn (string $path): string => trim($path, " \t\n\"'"), explode(',', $match[1]));
        } elseif (preg_match('/^' . $indent[1] . 'paths:[ \t]*\n((?:[ \t]+- .+\n?)+)/m', $phpstan, $match) === 1) {
            preg_match_all('/- (.+)/', $match[1], $items);
            $paths = array_map(static fn (string $path): string => trim($path, " \t\"'"), $items[1]);
        }
    }

    if ($paths !== null && preg_match_all('/->withAdditionalPaths\(\s*\[(.*?)\]/s', $phpstan, $more) > 0) {
        $paths = [...$paths, ...$strings(implode(',', $more[1]))];
    }

    if ($paths !== null) {
        $paths = array_map(static fn (string $path): string => trim((string) preg_replace('#^(\./|%currentWorkingDirectory%/)#', '', $path), '/'), $paths);
        $notes = [];
        $folders = array_values(array_filter($isApp ? ['.config', 'app', 'bootstrap', 'config', 'database', 'routes', 'tests'] : ['src', 'tests'], static function (string $folder) use ($paths, $trackedIn, &$notes): bool {
            $files = array_filter($trackedIn("{$folder}/", '.php'), static fn (string $file): bool => ! str_ends_with($file, '.blade.php'));
            $open = array_filter($files, static function (string $file) use ($paths): bool {
                foreach ($paths as $path) {
                    if ($file === $path || str_starts_with($file, "{$path}/")) {
                        return false;
                    }
                }

                return true;
            });

            $notes[$folder] = $folder . ' (' . count($open) . ' of ' . count($files) . ' files)';

            // A few files left out are a choice, not a gap.
            return $open !== [] && (count($open) * 2 > count($files) || count($open) >= 50);
        }));

        if ($folders !== []) {
            $report('STAN3', 'ASK', in_array('tests', $folders, true) || in_array('app', $folders, true) ? 'MEDIUM' : 'LOW', 'PHPStan does not analyse: ' . implode(', ', array_intersect_key($notes, array_flip($folders))));
        }
    }

    foreach (['reportUnmatchedIgnoredErrors' => 'dead ignores stay unseen', 'checkConfigTypes' => 'config() values are mixed'] as $parameter => $effect) {
        if (preg_match("/{$parameter}['\"]?\s*(=>|:)\s*false/", $phpstan) === 1) {
            $report('STAN4', 'ASK', 'MEDIUM', "{$parameter} is false: {$effect}.");
        }
    }

    // Each pattern with the text after it, up to the next pattern.
    preg_match_all('/#\^?(?:Call to an undefined (?:static )?method|Access to an undefined property) (?:\[a-zA-Z|\(?\.\*)[^#\n]*#(?=((?:(?!#\^?[A-Z]).){0,300}))/s', $phpstan, $wide, PREG_SET_ORDER);
    $blanket = array_filter($wide, static fn (array $match): bool => preg_match('/::(?:\\\\{1,2}\$)?\w+(?:\\\\{1,2}\(\\\\{1,2}\))?[.\\\\]*\$?#$/', $match[0]) !== 1
        // An entry with a path does not hide the rest of the code.
        && preg_match('/^[\'"]?\s*,?\s*(?:[\'"]?(?:identifier|count|reportUnmatched)[\'"]?\s*(?:=>|:)[^\n]*\n?\s*)*[\'"]?paths?[\'"]?\s*(?:=>|:)/', $match[1]) !== 1);

    if ($blanket !== []) {
        $report('STAN5', 'ASK', 'MEDIUM', count($blanket) . ' ignores hide every undefined method or property, a typo included.');
    }

    $baselines = $trackedIn('phpstan-baseline-', '.neon');
    $empty = array_values(array_filter($baselines, static fn (string $file): bool => preg_match('/^\s+(message|rawMessage|messages|identifiers?):/m', (string) file_get_contents($file)) !== 1));

    if ($empty !== []) {
        $report('STAN6', 'FIX', 'LOW', 'Empty extra baselines: ' . implode(', ', $empty));
    }

    foreach ([...$baselines, ...$trackedIn('phpstan-baseline.neon')] as $file) {
        if (preg_match('/possible [a-z]+ types, only/', (string) file_get_contents($file)) === 1) {
            $report('STAN7', 'FIX', 'MEDIUM', "{$file} holds a type-coverage total, which breaks with each new function: lower the number in type_coverage instead.");
        }
    }

    // Composer scripts that run PHPStan, directly or through another script.
    $stanScripts = [];

    do {
        $before = count($stanScripts);

        foreach ($composer['scripts'] ?? [] as $name => $commands) {
            $source = implode("\n", (array) $commands);

            if (! in_array($name, $stanScripts, true) && (str_contains($source, 'phpstan') || array_filter($stanScripts, static fn (string $script): bool => preg_match('/@(composer )?' . preg_quote($script, '/') . '(?![\w:-])/', $source) === 1) !== [])) {
                $stanScripts[] = $name;
            }
        }
    } while (count($stanScripts) > $before);

    $stanCalls = implode('|', array_map(static fn (string $script): string => preg_quote($script), $stanScripts));
    $stanWorkflows = $grep('bin/phpstan|phpstan analy' . ($stanCalls === '' ? '' : "|composer (run |run-script )?({$stanCalls})([^a-zA-Z0-9:_-]|$)"), '.github/workflows');

    if ($stanWorkflows === []) {
        $report('STAN8', 'ASK', 'MEDIUM', 'No workflow runs PHPStan.');
    }

    foreach ($stanWorkflows as $workflow) {
        $source = (string) file_get_contents($workflow);
        preg_match_all('/^\s+key:.*phpstan.*$/mi', $source, $keys);
        // A vendor cache in the same job is another cache.
        $resultKeys = array_filter($keys[0], static fn (string $key): bool => preg_match('/vendor|composer-/', (string) preg_replace('/hashFiles\([^)]*\)/', '', $key)) !== 1);
        // A hash of the source files changes with each commit as well.
        $frozen = array_filter($resultKeys, static fn (string $key): bool => preg_match('/github\.(sha|run_id)|\*\.php/', $key) !== 1);

        if ($frozen !== [] && count($frozen) === count($resultKeys)) {
            $report('STAN9', 'FIX', 'MEDIUM', "{$workflow}: the PHPStan cache key has no commit, so the cache stays as it was at the last change of the lock file or config.");
        }

        // One workflow file with a paths filter that names PHPStan files, but not all of them.
        if (preg_match('/^\s+(paths|filters):/m', $source) === 1 && preg_match('/[\'"]\*\*?[\'"]/', $source) !== 1 && preg_match('/phpstan(-baseline)?\.neon/', $source) === 1) {
            $uncovered = array_values(array_filter($trackedIn('phpstan'), static fn (string $file): bool => preg_match('/\.(neon|dist|stub)$/', $file) === 1 && ! str_contains($file, '/')
                && ! str_contains($source, $file) && preg_match('/[\'"\s](\*\*\/?)?phpstan(-baseline)?-?\*/', $source) !== 1 && ! (str_ends_with($file, '.stub') && str_contains($source, '.stub')) && ! (str_ends_with($file, '.neon') && preg_match('/\*\.neon/', $source) === 1)));

            if ($uncovered !== []) {
                $report('STAN10', 'FIX', 'LOW', "{$workflow}: a change to only these files does not run PHPStan: " . $some($uncovered, 6));
            }
        }
    }

    if ($has('hihaho/phpstan-rules') && $atLeast('hihaho/phpstan-rules', '4.2.0')) {
        $analysesTests = $paths === null || array_filter($paths, static fn (string $path): bool => str_starts_with($path, 'tests')) !== [];
        $artisan = $grep('(->|[^a-zA-Z_>:$])artisan\(', 'tests/*.php');

        if ($analysesTests && $artisan !== [] && ! str_contains($phpstan, 'artisan-pending-command.neon')) {
            $report('STAN11', 'FIX', 'LOW', count($artisan) . ' test files call artisan(), but the artisan-pending-command preset is not included.');
        }

        if ($analysesTests && ($grep('BypassFinals', 'tests', 'phpunit.xml', 'phpunit.xml.dist') !== [] || $has('nunomaduro/mock-final-classes')) && ! str_contains($phpstan, 'final-class-mocks.neon')) {
            $report('STAN12', 'FIX', 'LOW', 'The test run mocks final classes, but the final-class-mocks preset is not included.');
        }

        if (is_file('vapor.yml') && ! str_contains($phpstan, 'disallowed-file-responses.neon')) {
            $report('STAN13', 'FIX', 'MEDIUM', 'The app runs on Vapor, but the disallowed-file-responses preset is not included. It also needs the parameter fileResponsePaths.');
        }

        $inherits = array_sum(array_map(static fn (string $file): int => preg_match_all('/\$this->[a-z_]+ \?\?= ?\$this->/', $code($file)), $grep('\?\?= \$this->', 'app/Models')));

        if ($inherits > 3 && ! str_contains($phpstan, 'inheritableSettings')) {
            $report('STAN14', 'ASK', 'MEDIUM', "Models fill {$inherits} settings from a parent when they are null, but inheritableSettings is empty: a direct read of such a column gets no warning.");
        }
    }

    if ($atLeast('tomasvotruba/type-coverage', '2.4.1') && $has('tomasvotruba/type-coverage') && preg_match('/[\'"\s]declare[\'"]?\s*(=>|:)\s*\d+/', $phpstan) === 1) {
        $report('STAN15', 'FIX', 'LOW', 'type_coverage.declare does nothing since type-coverage 2.4.1.');
    }

    if (preg_match('/withBootstrapFiles\(\s*(\[[^\]]*\])/', $phpstan, $match) === 1) {
        $loaded = array_values(array_intersect($strings($match[1]), $composer['autoload-dev']['files'] ?? []));

        if ($loaded !== []) {
            $report('STAN16', 'FIX', 'LOW', 'withBootstrapFiles() repeats a file that autoload-dev already loads: ' . implode(', ', $loaded));
        }
    }
}

// ── Rector: rector-rules, rector-preset ────────────────────────────────────

if (is_file('rector.php')) {
    $rector = implode("\n", array_map($code(...), ['rector.php', ...$trackedIn('rector/', '.php')]));
    $profile = preg_match('/Preset::(app|package)\(/', $rector, $match) === 1 ? $match[1] : null;
    $naming = $has('hihaho/rector-rules') && preg_match('/withoutSets:[^)]*HihahoSetList::ALL/', $rector) !== 1
        && ($profile !== null || preg_match('/HihahoSetList::(ALL|NAMING)/', $rector) === 1);
    $suffixRules = array_filter(['AddCommandSuffixRector', 'AddMailSuffixRector', 'AddNotificationSuffixRector', 'AddResourceSuffixRector'], static fn (string $rule): bool => ! str_contains($rector, $rule));

    if ($naming && $suffixRules !== [] && preg_match('/[\[,]\s*RenameClassRector::class\s*[,\]]/', $rector) === 1) {
        $report('RECTOR1', 'FIX', 'HIGH', 'rector.php skips RenameClassRector everywhere, but the hihaho naming rules need it: they rename a new class and leave its imports, types and `new` calls on the old name.');
    }

    foreach ($grep('rector', '.github/workflows') as $workflow) {
        // Without a status function in its condition, a step runs only after success. The save of a combined actions/cache step always does.
        foreach (preg_split('/^\s*- (?=[\w-]+:)/m', $code($workflow)) ?: [] as $step) {
            // A vendor cache can name Rector in its key as well.
            $names = (string) preg_replace('/hashFiles\([^)]*\)/', '', $step);

            if (preg_match('/uses:\s*[\'"]?actions\/cache(\/save)?@/', $step, $match) === 1 && preg_match('/^\s+key:(?!.*vendor).*rector|\.cache\/rector/mi', $names) === 1
                && (! isset($match[1]) || preg_match('/\b(cancelled|always|failure)\(\)/', $step) !== 1)) {
                $report('RECTOR9', 'FIX', 'LOW', "{$workflow}: a failed run does not save the Rector cache, so after a package or config change every run is slow until one passes.");

                break;
            }
        }

        preg_match_all('/^\s+key:.*rector.*$/mi', (string) file_get_contents($workflow), $keys);

        if ($keys[0] === []) {
            continue;
        }

        $key = implode("\n", $keys[0]);

        if (preg_match('/composer\.lock|vendor|steps\.|env\./', $key) !== 1) {
            $report('RECTOR2', 'FIX', 'MEDIUM', "{$workflow}: the Rector cache key has no composer.lock, so files that passed are not checked again after an update of a rule package.");

            continue;
        }

        $inputs = array_keys(array_filter([
            'the route files' => str_contains($rector, 'TestFieldStringToConstantRector::ROUTE_FILES') && ! str_contains($key, 'routes'),
            'the named-argument manifest' => str_contains($rector, 'NamedArgumentFromManifestRector::MANIFEST') && ! str_contains($key, 'manifest'),
        ]));

        if ($inputs !== []) {
            $report('RECTOR3', 'FIX', 'LOW', "{$workflow}: the Rector cache key leaves out " . implode(' and ', $inputs) . ', which a rule reads.');
        }
    }

    if (preg_match('/MANIFEST\s*=>\s*__DIR__\s*\.\s*\'\/([^\']+)\'/', $rector, $match) === 1 && $git('check-ignore', $match[1]) !== []) {
        $report('RECTOR4', 'FIX', 'MEDIUM', ".gitignore lists {$match[1]}, so NamedArgumentFromManifestRector finds nothing in CI.");
    }

    // Only rector.php: in rector/*.php, __DIR__ is another folder. A fresh clone has no ignored folder, such as node_modules.
    // Of a pattern, only the folder before the first `*` has to exist.
    preg_match_all('/__DIR__\s*\.\s*\'\/([^\']+)\'/', $code('rector.php'), $matches);
    $absent = array_values(array_filter(array_unique($matches[1]), static fn (string $path): bool => ! file_exists(str_contains($path, '*') ? dirname(strstr($path, '*', true) . 'x') : $path) && preg_match('/cache|manifest|^vendor/', $path) !== 1
        && $git('check-ignore', $path, rtrim($path, '/') . '/') === []));

    if ($absent !== []) {
        $report('RECTOR5', 'FIX', 'LOW', 'rector.php names paths that do not exist: ' . $some($absent, 6));
    }

    if ($profile !== null) {
        $own = ['ApplyDefaultInsteadOfNullCoalesceRector', 'ArgumentAdderRector', 'PreferPHPUnitThisCallRector', 'ReplaceServiceContainerCallArgRector', 'RestoreDefaultNullToNullableTypePropertyRector'];
        $repeated = array_values(array_filter(
            [...['TernaryToNullsafeCoalesceRector', 'ExplicitNullableObjectInstanceRector'], ...$profile === 'app' ? $own : [], ...$atLeast('sandermuller/rector-preset', '2.9.3') && $profile === 'app' ? ['EloquentQueryToModelStaticMethodRector'] : []],
            static fn (string $rule): bool => preg_match("/[\[,]\s*{$rule}::class\s*[,\]]/", $rector) === 1 && ! str_contains($rector, 'unskip:'),
        ));
        $repeatedPaths = array_values(array_filter(['bootstrap/cache', '.cache'], static fn (string $path): bool => preg_match('/[\[,]\s*__DIR__\s*\.\s*\'\/' . preg_quote($path, '/') . '\'\s*[,\]]/', $rector) === 1));

        if ([...$repeated, ...$repeatedPaths] !== []) {
            $report('RECTOR6', 'FIX', 'LOW', 'rector.php skips what the preset already handles: ' . implode(', ', [...$repeated, ...$repeatedPaths]));
        }

        // A bare __DIR__ covers the whole repo, and a list without strings cannot be read here.
        if ($profile === 'app' && preg_match('/->withPaths\(\s*(\[.*?\])/s', $rector, $match) === 1 && preg_match('/__DIR__\s*[,\]]/', $match[1]) !== 1 && $strings($match[1]) !== []) {
            $scanned = array_map(static fn (string $path): string => trim($path, './'), $strings($match[1]));
            $left = array_values(array_filter(['app', 'bootstrap', 'config', 'database/factories', 'database/seeders', 'routes', 'tests'], static fn (string $path): bool => $trackedIn("{$path}/", '.php') !== [] && array_intersect([$path, dirname($path)], $scanned) === []));

            if ($left !== []) {
                $report('RECTOR7', 'FIX', 'MEDIUM', 'withPaths() replaces the paths of the preset and leaves out: ' . implode(', ', $left));
            }
        }
    }

    if (preg_match('/FUNCTION_FLAG_ARGUMENTS\s*=>\s*(\[(?:[^\[\]]|\[[^\]]*\])*\])/', $rector, $match) === 1) {
        $map = explode(',', substr((string) preg_replace(['/\s+/', '/,\]/'], ['', ']'], $match[1]), 1, -1));
        sort($map);

        if ($map === ["'array_search'=>[2=>'strict']", "'in_array'=>[2=>'strict']", "'json_decode'=>[1=>'associative']"]) {
            $report('RECTOR8', 'FIX', 'LOW', 'FUNCTION_FLAG_ARGUMENTS repeats the default of the rule, so a function that a later version adds is missed.');
        }
    }
}

// ── Runtime packages ───────────────────────────────────────────────────────

if ($has('sandermuller/laravel-queue-insights') && $isApp) {
    $queue = $code('config/queue-insights.php');
    $redact = $block($queue, 'redact_keys');

    if ($redact !== null && array_filter($strings($redact), static fn (string $key): bool => in_array($key, ['token', 'password', 'secret'], true)) !== []) {
        $report('QUEUE1', 'FIX', 'MEDIUM', 'capture.redact_keys is the old list: whole-name patterns let access_token, client_secret and db_password through. Copy the package default.');
    }

    if (preg_match('/[\'"]payloads[\'"]\s*=>(?:[^,]*?env\([^,]*,)?[^,]*?(CaptureMode::Full|[\'"]full[\'"])/', $queue) === 1 && $grep('PayloadSanitizer', 'app') === []) {
        $report('QUEUE2', 'ASK', 'MEDIUM', 'Full payload capture without a PayloadSanitizer: the serialized command passes the key redaction.');
    }

    $context = $grep('(Context::|context\(\)->)(add|push)(If)?\(', 'app/*.php');

    if ($context !== [] && preg_match('/[\'"]enabled[\'"]\s*=>\s*false/', (string) $block($queue, 'failure_context')) !== 1 && $strings($block($queue, 'context_keys')) === [] && preg_match('/capture_app_context[\'"]\s*=>\s*false/', $queue) !== 1 && $atLeast('sandermuller/laravel-queue-insights', '0.25.0')) {
        $report('QUEUE3', 'ASK', 'HIGH', 'A failed job stores all visible Context for 7 days, and context_keys is not set. Check for personal data in: ' . $some($context, 5));
    }

    if (($queue === '' || str_contains($queue, 'viewQueueInsights')) && $git('grep', '-lF', 'viewQueueInsights', '--', 'app', 'routes') === []) {
        $report('QUEUE4', 'FIX', 'MEDIUM', 'No viewQueueInsights gate: the dashboard answers 403 to everyone.');
    }

    if ($has('spatie/laravel-failed-job-monitor') && preg_match('/[\'"]enabled[\'"]\s*=>\s*(true|env\()/', (string) $block($queue, 'job_failed')) === 1) {
        $report('QUEUE5', 'ASK', 'LOW', 'Both queue-insights (job_failed) and spatie/laravel-failed-job-monitor report each failed job.');
    }

    $slow = (string) $block($queue, 'slow_p95');

    if (preg_match('/[\'"]enabled[\'"]\s*=>\s*true/', $slow) === 1 && preg_match('/class_threshold_ms[\'"]\s*=>\s*\[\s*\]/', $slow) === 1) {
        $report('QUEUE6', 'FIX', 'LOW', 'The slow_p95 alert is on without thresholds, so it never fires.');
    }

    if (is_file('config/sentry.php') && ! str_contains($queue, 'release_resolver') && $git('grep', '-lF', 'APP_VERSION', '--', '*.yml', '*.yaml') === [] && $atLeast('sandermuller/laravel-queue-insights', '0.25.0')) {
        $report('QUEUE7', 'FIX', 'LOW', "failure_context.release_resolver is not set: use 'sentry.release', so a failed job shows its release.");
    }

    $scheduled = array_filter($grep('queue-insights:(snapshot|schedule:sweep)', 'routes', 'app/Console', 'bootstrap'), static fn (string $file): bool => preg_match('/queue-insights:(snapshot|schedule:sweep)/', $code($file)) === 1);

    if ($scheduled !== [] && preg_match('/[\'"]enabled[\'"]\s*=>\s*false/', (string) $block($queue, 'schedule')) !== 1) {
        $report('QUEUE8', 'FIX', 'MEDIUM', 'The app schedules a queue-insights command that the package already schedules itself.');
    }

    if (preg_match('/[\'"](intern|reap_drained_orphans)[\'"]\s*=>/', $queue, $match) === 1) {
        $report('QUEUE9', 'FIX', 'LOW', "config/queue-insights.php sets '{$match[1]}', which the package no longer reads.");
    }
}

if ($has('sandermuller/stopwatch') && $isApp) {
    $endless = array_values(array_filter($grep('stopwatch\(\)->checkpoint', 'app/*.php'), static fn (string $file): bool => preg_match('/stopwatch\(\)->(start|restart)|Stopwatch::(start|new)/', $code($file)) !== 1));

    if ($endless !== []) {
        $report('WATCH1', 'ASK', 'MEDIUM', count($endless) . ' files call stopwatch()->checkpoint() without start(). In a queue worker the checkpoints then pile up: ' . $some($endless));
    }

    if (! $atLeast('sandermuller/stopwatch', '0.7.0')) {
        $report('WATCH2', 'FIX', 'LOW', "stopwatch {$versions['sandermuller/stopwatch']} has no run log, toolbar or agent skills: raise it to ^0.16.");
    }
}

if (isset($direct['sandermuller/json'])) {
    $casts = 0;
    $castFiles = [];

    foreach ($grep('json_encode', 'app/*.php', 'src/*.php') as $file) {
        $count = preg_match_all('/\(string\) ?\\\\?json_encode\((?:(?!JSON_THROW_ON_ERROR|JSON_INVALID_UTF8)[^;])*;/', $code($file));
        $casts += $count;
        $castFiles = $count > 0 ? [...$castFiles, $file] : $castFiles;
    }

    if ($casts > 0) {
        $report('JSON1', 'FIX', 'LOW', "{$casts} `(string) json_encode(...)` calls give '' for invalid UTF-8, without an error. Use Json::encode(): " . $some($castFiles));
    }
}

if ($has('hihaho/laravel-js-store') && is_file('config/octane.php') && ! str_contains($code('config/octane.php'), 'PrepareStoreForNextOperation')) {
    $report('STORE1', 'FIX', 'HIGH', 'Octane runs without the PrepareStoreForNextOperation listener: js-store data can reach the next request.');
}

// ── Blade rule (repo-init 1.16) ────────────────────────────────────────────

if ($isApp && $trackedIn('resources/views/', '.blade.php') !== []) {
    $inline = $git('grep', '-nE', '-e', '@php[[:blank:]]*\\(', '--', 'resources/views/*.blade.php');

    if ($inline !== []) {
        $files = array_values(array_unique(array_map(static fn (string $line): string => explode(':', $line)[0], $inline)));
        $report('BLADE1', 'FIX', 'LOW', count($inline) . ' inline @php(...) directives in ' . count($files) . ' views. Use a @php ... @endphp block: ' . $some($files));
    }

    // A repo may name the test differently, so look for one that reads Blade files and matches the directive.
    $guards = array_filter($grep('@php[^[:alnum:]_-]', 'tests/*.php'), static fn (string $file): bool => str_contains($code($file), '.blade.php') && str_contains($code($file), '@php'));

    if ($guards === []) {
        $report('BLADE2', 'FIX', 'LOW', 'No test stops an inline @php(...) directive, and Pint does not format Blade.');
    }

    $rules = $grep('@endphp', '.ai/rules/*.md', '.ai/guidelines/*.md');
    $index = is_file('.ai/rules/index.md') ? (string) file_get_contents('.ai/rules/index.md') : '';
    // Agents read a guideline always, but a rule file only through the index. The index names it by its full path or relative to itself.
    $indexed = static fn (string $file): bool => preg_match('#(?<![\\w-])' . preg_quote(substr($file, strlen('.ai/rules/')), '#') . '#', $index) === 1;
    $reachable = array_filter($rules, static fn (string $file): bool => str_starts_with($file, '.ai/guidelines/') || $indexed($file));

    if ($reachable === []) {
        $report('BLADE3', 'FIX', 'LOW', $rules === []
            ? 'No rule tells agents to use a @php ... @endphp block in Blade.'
            : "{$some($rules)} is not in .ai/rules/index.md, so agents do not read it.");
    }
}

// ── Output ─────────────────────────────────────────────────────────────────

$rank = ['HIGH' => 0, 'MEDIUM' => 1, 'LOW' => 2];
usort($findings, static fn (array $a, array $b): int => [$rank[$a[2]], $a[1] === 'ASK', $a[0]] <=> [$rank[$b[2]], $b[1] === 'ASK', $b[0]]);

echo '# Package setup: ', basename($root), "\n";

foreach ($findings as [$id, $kind, $severity, $message]) {
    printf("%-6s %-3s %-10s %s\n", $severity, $kind, $id, $message);
}

$checked = array_values(array_filter(
    ['boost-core', 'boost-pipeline', 'richter', 'laravel-fluent-validation', 'phpstan-rules', 'phpstan-preset', 'rector-rules', 'rector-preset', 'laravel-queue-insights', 'stopwatch', 'json', 'laravel-js-store'],
    static fn (string $name): bool => $has("sandermuller/{$name}") || $has("hihaho/{$name}"),
));
echo count($findings), ' findings. Packages in use: ', $checked === [] ? 'none' : implode(', ', $checked), "\n";
