<?php

// Dipanggil setelah Composer memasang semua dependensi.
chdir(dirname(__DIR__));
if (!is_file('.env') && !copy('.env.example', '.env')) {
    exit(1);
}
if (!is_file('database/database.sqlite') && !touch('database/database.sqlite')) {
    exit(1);
}
$env = file_get_contents('.env');
if (!preg_match('/^APP_KEY\s*=\s*\S[^\r\n]*$/m', $env) || preg_match('/^APP_KEY[ \t]*=[ \t]*$/m', $env)) {
    passthru(escapeshellarg(PHP_BINARY) . ' artisan key:generate --no-interaction', $status);
    if ($status !== 0) {
        exit($status);
    }
}
passthru(escapeshellarg(PHP_BINARY) . ' artisan migrate --seed --no-interaction', $status);
exit($status);
