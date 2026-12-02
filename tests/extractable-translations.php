<?php

declare(strict_types=1);

// Every source message must be a literal argument so normal Poedit/xgettext
// extraction works without evaluating PHP or maintaining a parallel text list.
$root = dirname(__DIR__);
$calls = 0;
$errors = [];
$next = static function (array $tokens, int $index): int {
    while (isset($tokens[$index]) && is_array($tokens[$index]) && in_array($tokens[$index][0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
        ++$index;
    }
    return $index;
};
foreach (['src', 'resources/views'] as $directory) {
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/' . $directory, FilesystemIterator::SKIP_DOTS)) as $file) {
        if (!in_array($file->getExtension(), ['php', 'phtml'], true)) {
            continue;
        }
        $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
        // This adapter deliberately forwards the core API. Its callers are checked.
        if ($relative === 'src/Internationalization/MoreI18N.php') {
            continue;
        }
        $tokens = token_get_all(file_get_contents($file->getPathname()));
        foreach ($tokens as $index => $token) {
            if (!is_array($token) || $token[0] !== T_STRING || !in_array($token[1], ['I18N', 'MoreI18N'], true)) {
                continue;
            }
            $separator = $next($tokens, $index + 1);
            $method = $next($tokens, $separator + 1);
            $open = $next($tokens, $method + 1);
            if (($tokens[$separator][0] ?? null) !== T_DOUBLE_COLON || ($tokens[$open] ?? null) !== '(') {
                continue;
            }
            $name = $tokens[$method][1] ?? '';
            $arguments = match ($name) {
                'translate', 'xlate', 'noop' => 1,
                'translateContext', 'xlateContext', 'plural' => 2,
                default => 0,
            };
            if ($arguments === 0) {
                continue;
            }
            ++$calls;
            $argument = $next($tokens, $open + 1);
            for ($n = 0; $n < $arguments; ++$n) {
                $end = $next($tokens, $argument + 1);
                if (!is_array($tokens[$argument] ?? null) || $tokens[$argument][0] !== T_CONSTANT_ENCAPSED_STRING || !in_array($tokens[$end] ?? null, [',', ')'], true)) {
                    $errors[] = $relative . ':' . $token[2] . ' ' . $token[1] . '::' . $name . ' requires literal source arguments';
                    break;
                }
                if ($n + 1 < $arguments && $tokens[$end] !== ',') {
                    $errors[] = $relative . ':' . $token[2] . ' missing plural/context argument';
                    break;
                }
                $argument = $next($tokens, $end + 1);
            }
        }
    }
}
if ($errors !== []) {
    throw new RuntimeException(implode("\n", $errors));
}
if ($calls === 0) {
    throw new RuntimeException('No translation calls were checked.');
}
echo 'Checked ' . $calls . " literal translation calls.\n";
