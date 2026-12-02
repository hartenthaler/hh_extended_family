<?php

declare(strict_types=1);

// Run from any directory: php scripts/update-translations.php [gettext-bin-directory]
// GNU gettext is required. Never compile with --use-fuzzy.
$root = dirname(__DIR__);
chdir($root);
$bin = rtrim($argv[1] ?? '', '/\\');
$tool = static fn(string $name): string => $bin === '' ? $name : $bin . '/' . $name . (PHP_OS_FAMILY === 'Windows' ? '.exe' : '');
$run = static function (array $command): void {
    $process = proc_open($command, [STDIN, STDOUT, STDERR], $pipes);
    if (!is_resource($process) || proc_close($process) !== 0) {
        throw new RuntimeException('Command failed: ' . implode(' ', $command));
    }
};
// Refuse catalogs whose source messages ordinary extractors cannot discover.
$run([PHP_BINARY, $root . '/tests/extractable-translations.php']);
$temporary = sys_get_temp_dir() . '/hh-extended-family-i18n-' . bin2hex(random_bytes(6));
mkdir($temporary);
try {
    $files = [];
    foreach (['src', 'resources/views'] as $directory) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS)) as $file) {
            if (in_array($file->getExtension(), ['php', 'phtml'], true)) {
                $files[] = str_replace('\\', '/', $file->getPathname());
            }
        }
    }
    sort($files);
    file_put_contents($temporary . '/sources.txt', implode("\n", $files) . "\n");
    $run([$tool('xgettext'), '--language=PHP', '--from-code=UTF-8', '--keyword=', '--keyword=translate:1', '--keyword=noop:1', '--keyword=plural:1,2', '--keyword=translateContext:1c,2', '--add-comments=TRANSLATORS:', '--sort-by-file', '--no-wrap', '--package-name=Extended Family', '--copyright-holder=Hermann Hartenthaler', '--msgid-bugs-address=hermann@hartenthaler.de', '--files-from=' . $temporary . '/sources.txt', '--output=' . $temporary . '/direct.pot']);

    $pot = file_get_contents($temporary . '/direct.pot');
    // A template has no language-specific plural rule and is not a fuzzy translation.
    $pot = str_replace(["#, fuzzy\n", '"Plural-Forms: nplurals=INTEGER; plural=EXPRESSION;\\n"' . "\n"], '', $pot);
    file_put_contents('resources/lang/default.pot', $pot);

    foreach (glob('resources/lang/*.po') as $po) {
        // The archive retains obsolete entries and previous suggestions. It is
        // documentation only, outside the runtime catalog directory.
        $archive = 'docs/translation-archive/' . basename($po);
        if (!is_dir(dirname($archive))) {
            mkdir(dirname($archive), 0777, true);
        }
        if (!file_exists($archive)) {
            copy($po, $archive);
        }
        $run([$tool('msgmerge'), '--no-fuzzy-matching', '--previous', '--no-wrap', '--quiet', '--output-file=' . $temporary . '/merged.po', $po, 'resources/lang/default.pot']);
        $run([$tool('msgattrib'), '--no-obsolete', '--no-wrap', '--output-file=' . $po, $temporary . '/merged.po']);
        $run([$tool('msgfmt'), '--check', '--check-format', '--check-header', '--output-file=' . substr($po, 0, -3) . '.mo', $po]);
    }
} finally {
    foreach (glob($temporary . '/*') as $file) {
        unlink($file);
    }
    rmdir($temporary);
}
