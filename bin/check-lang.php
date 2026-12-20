<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

$root = dirname(__DIR__);
$errors = [];

$en = require $root . '/src/lang/en.php';
$pl = require $root . '/src/lang/pl.php';

$en = is_array($en) ? $en : [];
$pl = is_array($pl) ? $pl : [];

$enKeys = array_keys($en);
$plKeys = array_keys($pl);

foreach (array_diff($enKeys, $plKeys) as $key) {
    $errors[] = 'Missing in pl: ' . $key;
}

foreach (array_diff($plKeys, $enKeys) as $key) {
    $errors[] = 'Missing in en: ' . $key;
}

function placeholders(mixed $value): array
{
    $texts = is_array($value) ? array_values($value) : [$value];
    $set = [];

    foreach ($texts as $text) {
        if (is_string($text) && preg_match_all('/\{([A-Za-z0-9_]+)\}/', $text, $matches) > 0) {
            foreach ($matches[1] as $name) {
                $set[$name] = true;
            }
        }
    }

    $names = array_keys($set);
    sort($names);

    return $names;
}

function containsHtml(mixed $value): bool
{
    $texts = is_array($value) ? array_values($value) : [$value];

    foreach ($texts as $text) {
        if (is_string($text) && (str_contains($text, '<') || str_contains($text, '>'))) {
            return true;
        }
    }

    return false;
}

foreach (array_intersect($enKeys, $plKeys) as $key) {
    if (is_array($en[$key]) !== is_array($pl[$key])) {
        $errors[] = 'Plural mismatch for ' . $key;
        continue;
    }

    if (placeholders($en[$key]) !== placeholders($pl[$key])) {
        $errors[] = 'Placeholder mismatch for ' . $key;
    }
}

$expectedEn = ['one', 'other'];
$expectedPl = ['one', 'few', 'many', 'other'];
sort($expectedEn);
sort($expectedPl);

foreach (array_intersect($enKeys, $plKeys) as $key) {
    if (is_array($en[$key])) {
        $categories = array_keys($en[$key]);
        sort($categories);

        if ($categories !== $expectedEn) {
            $errors[] = 'Plural categories mismatch in en for ' . $key;
        }
    }

    if (is_array($pl[$key])) {
        $categories = array_keys($pl[$key]);
        sort($categories);

        if ($categories !== $expectedPl) {
            $errors[] = 'Plural categories mismatch in pl for ' . $key;
        }
    }
}

foreach (['en' => $en, 'pl' => $pl] as $lang => $catalog) {
    foreach ($catalog as $key => $value) {
        if (containsHtml($value)) {
            $errors[] = 'HTML characters in ' . $lang . ' key ' . $key;
        }
    }
}

function collectFiles(string $dir): array
{
    if (!is_dir($dir)) {
        return [];
    }

    $files = [];
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));

    foreach ($iterator as $file) {
        if ($file->isFile()) {
            $files[] = $file->getPathname();
        }
    }

    sort($files);

    return $files;
}

function scanFile(string $path, array &$literals, int &$dynamic): void
{
    $source = file_get_contents($path);

    if ($source === false) {
        return;
    }

    $length = strlen($source);
    $offset = 0;

    if (preg_match_all('/Session::flashKey\((.*?)\);/s', $source, $flashCalls) > 0) {
        foreach ($flashCalls[1] as $call) {
            if (preg_match_all('/[\'"]([^\'"]+\.[^\'"]+)[\'"]/', $call, $flashKeys) > 0) {
                foreach ($flashKeys[1] as $key) {
                    $literals[] = $key;
                }
            }
        }
    }

    while (preg_match('/(?<![A-Za-z0-9_$:])t[n]?\s*\(/', $source, $match, PREG_OFFSET_CAPTURE, $offset) === 1) {
        $matchStart = $match[0][1];
        $pos = $matchStart + strlen($match[0][0]);
        $offset = $pos;

        $prefix = substr($source, max(0, $matchStart - 20), min(20, $matchStart));

        if (preg_match('/\bfunction\s+$/', $prefix) === 1) {
            continue;
        }

        while ($pos < $length && ctype_space($source[$pos])) {
            $pos++;
        }

        $quote = $source[$pos] ?? '';

        if ($quote !== "'" && $quote !== '"') {
            $dynamic++;
            continue;
        }

        $i = $pos + 1;
        $value = '';

        while ($i < $length && $source[$i] !== $quote) {
            if ($source[$i] === '\\' && $i + 1 < $length) {
                $value .= $source[$i + 1];
                $i += 2;
                continue;
            }

            $value .= $source[$i];
            $i++;
        }

        $after = $i + 1;

        while ($after < $length && ctype_space($source[$after])) {
            $after++;
        }

        $next = $source[$after] ?? '';

        if ($next === ',' || $next === ')') {
            $literals[] = $value;
        } else {
            $dynamic++;
        }
    }
}

$literals = [];
$dynamic = 0;

foreach (array_merge(collectFiles($root . '/src'), collectFiles($root . '/public/views'), collectFiles($root . '/public/js')) as $file) {
    scanFile($file, $literals, $dynamic);
}

foreach ($literals as $key) {
    if (!array_key_exists($key, $en)) {
        $errors[] = 'Unknown key in source: ' . $key;
    }
}

$dynamicKeyPrefixes = [
    'format.month.',
    'format.datetime.',
    'auth.error.',
    'api.validation.current_password.',
    'api.validation.new_password.',
    'api.validation.new_password_confirm.',
];
$usedKeys = array_fill_keys($literals, true);
$unusedKeys = [];

foreach ($enKeys as $key) {
    if (isset($usedKeys[$key])) {
        continue;
    }

    foreach ($dynamicKeyPrefixes as $prefix) {
        if (str_starts_with($key, $prefix)) {
            continue 2;
        }
    }

    $unusedKeys[] = $key;
}

foreach ($unusedKeys as $key) {
    fwrite(STDOUT, 'Unused key: ' . $key . PHP_EOL);
}

$pluralTests = [
    ['pl', 0, 'many'],
    ['pl', 1, 'one'],
    ['pl', 2, 'few'],
    ['pl', 4, 'few'],
    ['pl', 5, 'many'],
    ['pl', 12, 'many'],
    ['pl', 14, 'many'],
    ['pl', 22, 'few'],
    ['pl', 112, 'many'],
    ['pl', 122, 'few'],
    ['en', 0, 'other'],
    ['en', 1, 'one'],
    ['en', 2, 'other'],
];

foreach ($pluralTests as [$lang, $number, $expected]) {
    $actual = (new \App\Translator($lang, [], []))->pluralCategory($number);

    if ($actual !== $expected) {
        $errors[] = 'Plural rule ' . $lang . ' ' . $number . ': expected ' . $expected . ', got ' . $actual;
    }
}

if ($errors !== []) {
    foreach ($errors as $error) {
        fwrite(STDERR, $error . PHP_EOL);
    }

    fwrite(STDERR, 'FAILED: ' . count($errors) . ' error(s)' . PHP_EOL);
    exit(1);
}

fwrite(STDOUT, 'OK: ' . count($en) . ' keys, ' . count($literals) . ' literal keys, ' . $dynamic . ' dynamic call(s)' . PHP_EOL);
exit(0);
