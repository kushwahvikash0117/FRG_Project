<?php

$projectRoot = dirname(__DIR__);
$envFile = $projectRoot . DIRECTORY_SEPARATOR . '.env';

if (is_file($envFile) && is_readable($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    foreach ($lines as $line) {
        $line = trim($line);

        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }

        $separator = strpos($line, '=');

        if ($separator === false) {
            continue;
        }

        $key = trim(substr($line, 0, $separator));
        $value = trim(substr($line, $separator + 1));

        if ($key === '') {
            continue;
        }

        if (strlen($value) >= 2) {
            $first = $value[0];
            $last = $value[strlen($value) - 1];

            if (
                ($first === '"' && $last === '"') ||
                ($first === "'" && $last === "'")
            ) {
                $value = substr($value, 1, -1);
            }
        }

        putenv($key . '=' . $value);
        $_ENV[$key] = $value;
    }
}

return [
    'db' => [
        'host' => getenv('APAR_DB_HOST') ?: '127.0.0.1',
        'port' => getenv('APAR_DB_PORT') ?: '3306',
        'name' => getenv('APAR_DB_NAME') ?: 'nitj_apar',
        'user' => getenv('APAR_DB_USER') ?: 'root',
        'pass' => getenv('APAR_DB_PASS') !== false
            ? getenv('APAR_DB_PASS')
            : '',
        'charset' => 'utf8mb4',
    ],
];