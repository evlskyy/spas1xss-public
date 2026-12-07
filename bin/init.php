<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('CLI only');
}
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../lib/store.php';

function hiddenLine(string $prompt): string
{
    if (!function_exists('stream_isatty') || !stream_isatty(STDIN)) {
        return trim((string)fgets(STDIN));
    }

    fwrite(STDOUT, $prompt);
    shell_exec('stty -echo');
    $line = fgets(STDIN);
    shell_exec('stty echo');
    fwrite(STDOUT, "\n");
    return trim((string)$line);
}

$args = array_slice($argv, 1);
$update = in_array('--update', $args, true);
$args = array_values(array_filter($args, static fn (string $a): bool => $a !== '--update'));

$username = $args[0] ?? null;
$password = $args[1] ?? null;

if (!$username) {
    fwrite(STDERR, "Pemakaian: php bin/init.php <username> [password] [--update]\n");
    fwrite(STDERR, "  Tanpa password: diminta secara tersembunyi.\n");
    fwrite(STDERR, "  --update: reset sandi akun yang sudah ada.\n");
    exit(1);
}

if ($password === null) {
    $password = hiddenLine('Sandi: ');
}

if ($password === '') {
    fwrite(STDERR, "Sandi tidak boleh kosong.\n");
    exit(1);
}
if (strlen($password) < 8) {
    fwrite(STDERR, "Sandi minimal 8 karakter.\n");
    exit(1);
}

$users = new Store('users');
$existing = null;
foreach ($users->all() as $user) {
    if (hash_equals((string)$user['username'], $username)) {
        $existing = $user;
        break;
    }
}

if ($existing !== null && !$update) {
    fwrite(STDERR, "User sudah ada: $username\nPakai --update untuk mereset sandi.\n");
    exit(1);
}
if ($existing === null && $update) {
    fwrite(STDERR, "User tidak ditemukan: $username\n");
    exit(1);
}

$pass = password_hash($password, PASSWORD_DEFAULT);

if ($existing !== null) {
    $users->update((string)$existing['id'], ['pass' => $pass]);
    fwrite(STDOUT, "Sandi '$username' diperbarui.\n");
} else {
    $users->add(['username' => $username, 'pass' => $pass]);
    fwrite(STDOUT, "Admin '$username' dibuat.\n");
}