<?php

declare(strict_types=1);

// Small, dependency-free orchestrator. Each suite runs in a separate PHP process.
$root = dirname(__DIR__);
chdir($root);
$options = getopt('', ['profile:', 'core:', 'msgfmt:', 'output:', 'timeout:', 'suite:', 'help']);
if (isset($options['help'])) {
    echo "php scripts/test.php [--profile=quick|core] [--core=/path/to/webtrees]\n"
        . "  [--msgfmt=/path/to/msgfmt] [--output=/path/to/results] [--timeout=60]\n"
        . "  [--suite=name] (repeat to select core suites; otherwise run all)\n"
        . "Quick: syntax, suite inventory, literal translations, all catalogs/MOs and pedigree math.\n"
        . "Core: quick checks plus isolated core suites and the matching translation loader.\n";
    exit(0);
}
if (PHP_VERSION_ID < 80300) {
    fwrite(STDERR, "The test runner requires PHP 8.3 or later (multi-file syntax checks).\n");
    exit(2);
}
$profile = $options['profile'] ?? 'quick';
$core = isset($options['core']) ? realpath($options['core']) : false;
$timeout = filter_var($options['timeout'] ?? 60, FILTER_VALIDATE_INT);
if (!in_array($profile, ['quick', 'core'], true) || $timeout === false || $timeout < 1
    || ($profile === 'core' && ($core === false || !is_file($core . '/vendor/autoload.php')))) {
    fwrite(STDERR, "Invalid options. Core profile requires a webtrees directory with vendor/autoload.php. See --help.\n");
    exit(2);
}
$manifest = json_decode(file_get_contents($root . '/tests/suites.json'), true, flags: JSON_THROW_ON_ERROR);
$selected = (array) ($options['suite'] ?? []);
if ($selected !== [] && ($profile !== 'core' || array_diff($selected, $manifest['core']) !== [])) {
    fwrite(STDERR, "--suite requires the core profile and names listed in tests/suites.json.\n");
    exit(2);
}
if ($profile === 'core' && !extension_loaded('pdo_sqlite')) {
    fwrite(STDERR, "Enable PDO SQLite for the core profile (for example php -d extension=pdo_sqlite).\n");
    exit(2);
}
$output = $options['output'] ?? $root . '/build/test-results/' . date('Ymd-His') . '-' . getmypid();
if (!is_dir($output) && !mkdir($output, 0777, true)) {
    throw new RuntimeException('Cannot create result directory');
}
$output = realpath($output);
$report = ['profile' => $profile, 'php' => PHP_VERSION, 'platform' => PHP_OS_FAMILY,
    'core' => $core ?: null, 'started' => gmdate(DATE_ATOM), 'results' => []];
$record = static function (string $name, bool $passed, string $log, float $seconds = 0.0) use (&$report): void {
    $report['results'][] = ['name' => $name, 'passed' => $passed, 'seconds' => round($seconds, 3), 'log' => $log];
    echo ($passed ? 'PASS ' : 'FAIL ') . $name . "\n";
};
$run = static function (string $name, array $command) use ($output, $timeout, $record, $root): bool {
    $log = $output . '/' . preg_replace('/[^a-zA-Z0-9._-]/', '-', $name) . '.log';
    $started = microtime(true);
    $process = proc_open($command, [0 => ['pipe', 'r'], 1 => ['file', $log, 'w'], 2 => ['redirect', 1]], $pipes, $root);
    if (!is_resource($process)) {
        file_put_contents($log, 'Cannot start: ' . json_encode($command));
        $record($name, false, $log);
        return false;
    }
    fclose($pipes[0]);
    do {
        $status = proc_get_status($process);
        if (!$status['running']) {
            break;
        }
        if (microtime(true) - $started > $timeout) {
            proc_terminate($process);
            proc_close($process);
            file_put_contents($log, "\nTimeout after $timeout seconds\n", FILE_APPEND);
            $record($name, false, $log, microtime(true) - $started);
            return false;
        }
        usleep(20000);
    } while (true);
    $closed = proc_close($process);
    $code = $status['exitcode'] >= 0 ? $status['exitcode'] : $closed;
    $record($name, $code === 0, $log, microtime(true) - $started);
    return $code === 0;
};

// No third-party/vendor/build trees, and no shell-expanded file arguments.
$sources = ['module.php', 'autoload.php'];
foreach (['src', 'resources/views', 'tests', 'scripts'] as $directory) {
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory,
        FilesystemIterator::SKIP_DOTS)) as $file) {
        if (in_array($file->getExtension(), ['php', 'phtml'], true)) {
            $sources[] = $file->getPathname();
        }
    }
}
sort($sources);
// Keep command lines below Windows limits; PHP >= 8.3 lints multiple files per call.
foreach (array_chunk($sources, 20) as $index => $batch) {
    $run('syntax-' . ($index + 1), [PHP_BINARY, '-l', ...$batch]);
}
$registered = array_merge(...array_values($manifest));
$actual = array_map(static fn (string $file): string => basename($file, '.php'), glob('tests/*.php'));
$inventoryErrors = array_merge(array_diff($actual, $registered), array_diff($registered, $actual));
$inventoryLog = $output . '/inventory.log';
file_put_contents($inventoryLog, $inventoryErrors === [] ? 'Every PHP suite is registered.' : implode("\n", $inventoryErrors));
$record('suite-inventory', $inventoryErrors === [], $inventoryLog);
$msgfmt = $options['msgfmt'] ?? 'msgfmt';
if ($run('gettext-available', [$msgfmt, '--version'])) {
    foreach (glob('resources/lang/*.po') as $po) {
        $name = basename($po, '.po');
        $mo = $output . '/' . $name . '.mo';
        if ($run('catalog-' . $name, [$msgfmt, '--check', '--check-format', '--check-header', '-o', $mo, $po])) {
            $log = $output . '/catalog-' . $name . '.log';
            $same = hash_file('sha256', $mo) === hash_file('sha256', substr($po, 0, -3) . '.mo');
            file_put_contents($log, "\nCompiled catalog matches tracked MO: " . ($same ? 'yes' : 'no'), FILE_APPEND);
            $record('compiled-' . $name, $same, $log);
        }
    }
}
foreach ($manifest['standalone'] as $suite) {
    $run($suite, [PHP_BINARY, 'tests/' . $suite . '.php']);
}
if ($profile === 'core') {
    // Command-line -d options are not inherited, unlike the usual php.ini.
    $run('sqlite-default-mode', [PHP_BINARY, '-r', 'echo (int) extension_loaded("pdo_sqlite");']);
    $php = trim(file_get_contents($output . '/sqlite-default-mode.log')) === '1'
        ? [PHP_BINARY] : [PHP_BINARY, '-d', 'extension=pdo_sqlite'];
    foreach ($selected ?: $manifest['core'] as $suite) {
        $run($suite, [...$php, 'tests/' . $suite . '.php', $core]);
    }
    $modern = is_file($core . '/app/I18N/Translation.php');
    $parser = $modern ? $core . '/app' : $core . '/vendor/fisharebest/localization/src';
    $run('translation-loader', [PHP_BINARY, 'tests/translations.php', $modern ? 'modern' : 'legacy', $parser, $msgfmt]);
}
$report['finished'] = gmdate(DATE_ATOM);
$report['failed'] = count(array_filter($report['results'], static fn (array $result): bool => !$result['passed']));
file_put_contents($output . '/results.json', json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
echo count($report['results']) . ' checks, ' . $report['failed'] . " failed. Report: $output/results.json\n";
exit($report['failed'] === 0 ? 0 : 1);
