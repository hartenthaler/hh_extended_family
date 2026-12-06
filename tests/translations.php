<?php

declare(strict_types=1);

// php tests/translations.php modern /path/to/webtrees/app /path/to/msgfmt
// php tests/translations.php legacy /path/to/localization/src /path/to/msgfmt
[$script, $mode, $parserRoot, $msgfmt] = $argv + [null, null, null, 'msgfmt'];
if (!in_array($mode, ['modern', 'legacy'], true) || $parserRoot === null) {
    throw new InvalidArgumentException('Specify modern (webtrees app) or legacy (localization src), and optionally msgfmt.');
}
if ($mode === 'modern') {
    require $parserRoot . '/Enums/ByteOrder.php';
    require $parserRoot . '/I18N/Translation.php';
} else {
    require $parserRoot . '/Translation.php';
}
$root = dirname(__DIR__);
$temporary = sys_get_temp_dir() . '/hh-translation-test-' . bin2hex(random_bytes(6));
mkdir($temporary . '/src', 0777, true);
mkdir($temporary . '/resources/lang', 0777, true);
$checks = 0;
$check = static function (bool $condition, string $message) use (&$checks): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
    ++$checks;
};
try {
    // Exercise the production method without bootstrapping unrelated module/UI
    // dependencies. Keep its file-relative catalog lookup intact in the fixture.
    $tokens = token_get_all(file_get_contents($root . '/src/ExtendedFamilyTabModule.php'));
    $method = '';
    $capturing = false;
    $depth = 0;
    foreach ($tokens as $index => $token) {
        if (is_array($token) && $token[0] === T_FUNCTION) {
            $next = $index + 1;
            while (is_array($tokens[$next]) && $tokens[$next][0] === T_WHITESPACE) {
                ++$next;
            }
            if (is_array($tokens[$next]) && $tokens[$next][1] === 'customTranslations') {
                $capturing = true;
            }
        }
        if (!$capturing) {
            continue;
        }
        $method .= is_array($token) ? $token[1] : $token;
        if ($token === '{') {
            ++$depth;
        } elseif ($token === '}' && --$depth === 0) {
            break;
        }
    }
    $check($method !== '', 'Production translation method found');
    file_put_contents($temporary . '/src/Fixture.php', "<?php\nclass TranslationFixture { public " . $method . "\n}\n");
    require $temporary . '/src/Fixture.php';
    $module = new TranslationFixture();
    $po = <<<'PO'
msgid ""
msgstr ""
"Content-Type: text/plain; charset=UTF-8\n"
"Language: sv\n"
"Plural-Forms: nplurals=2; plural=(n != 1);\n"

msgid "confirmed"
msgstr "bekräftad"

#, fuzzy
#| msgid "old unrelated text"
msgid "unsafe"
msgstr "wrong suggestion"

msgid "untranslated"
msgstr ""

msgctxt "test context"
msgid "confirmed"
msgstr "sammanhang"

#, php-format
msgid "%d person"
msgid_plural "%d people"
msgstr[0] "%d person"
msgstr[1] "%d personer"
PO;
    file_put_contents($temporary . '/resources/lang/sv.po', $po . "\n");
    $process = proc_open([$msgfmt, '--check-format', '-o', $temporary . '/resources/lang/sv.mo', $temporary . '/resources/lang/sv.po'], [STDIN, STDOUT, STDERR], $pipes);
    $check(is_resource($process) && proc_close($process) === 0, 'Fixture compiles without --use-fuzzy');
    $translations = $module->customTranslations('sv');
    $check(($translations['confirmed'] ?? null) === 'bekräftad', 'Confirmed UTF-8 translation loaded');
    $check(!isset($translations['unsafe']), 'Fuzzy suggestion excluded despite PO being present');
    $check(!isset($translations['untranslated']), 'Untranslated text omitted for core fallback');
    $check(($translations["test context\x04confirmed"] ?? null) === 'sammanhang', 'Context retained');
    $check(($translations["%d person\x00%d people"] ?? null) === "%d person\x00%d personer", 'Plural forms retained');
    $check($module->customTranslations('unsupported') === [], 'Unsupported language returns no overrides');
    $validMo = file_get_contents($temporary . '/resources/lang/sv.mo');
    // webtrees converts PHP warnings (including unpack() on an incomplete MO) into exceptions.
    set_error_handler(static function (int $severity, string $message, string $file, int $line): never {
        throw new ErrorException($message, 0, $severity, $file, $line);
    });
    try {
        foreach (['empty' => '', 'truncated header' => substr($validMo, 0, 8),
            'truncated tables' => substr($validMo, 0, 28), 'invalid magic' => 'not a translation file'] as $case => $data) {
            file_put_contents($temporary . '/resources/lang/sv.mo', $data);
            $check($module->customTranslations('sv') === [], $case . ': invalid MO uses core fallback');
        }
        file_put_contents($temporary . '/resources/lang/sv.mo', $validMo);
        $check(($module->customTranslations('sv')['confirmed'] ?? null) === 'bekräftad',
            'A completed update restores translations without a cached failure');
    } finally {
        restore_error_handler();
    }
    unlink($temporary . '/resources/lang/sv.mo');
    $check($module->customTranslations('sv') === [], 'Missing MO does not fall back to unsafe PO');

    $hashes = [];
    foreach (glob($root . '/resources/lang/*.mo') as $mo) {
        $language = basename($mo, '.mo');
        copy($mo, $temporary . '/resources/lang/' . basename($mo));
        $translations = $module->customTranslations($language);
        $check($translations !== [], $language . ': real catalog loads');
        ksort($translations);
        $hashes[$language] = hash('sha256', serialize($translations));
        if ($language === 'sv') {
            $check(!isset($translations['Show relationship']), 'Swedish incorrect fuzzy relationship label excluded');
        }
    }
    foreach (['ca-ES' => 'ca', 'fr-CA' => 'fr'] as $alias => $language) {
        $check($module->customTranslations($alias) === $module->customTranslations($language), 'Locale alias: ' . $alias);
    }
    echo $mode . ': ' . $checks . " checks passed\n";
    echo json_encode($hashes, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . "\n";
} finally {
    foreach (glob($temporary . '/resources/lang/*') as $file) {
        unlink($file);
    }
    unlink($temporary . '/src/Fixture.php');
    rmdir($temporary . '/src');
    rmdir($temporary . '/resources/lang');
    rmdir($temporary . '/resources');
    rmdir($temporary);
}
