<?php
declare(strict_types=1);

// Konfigurasi dasar. Untuk produksi ganti ke MySQL di lib/db.php nanti.
define('APP_NAME', 'spas1XSS⁵');
// URL publik clone (opsional). Isi kalau dipakai di balik proxy/domain khusus.
// Contoh: define('APP_URL', 'https://spas1.my.id/spas1xss');
define('APP_URL', '');
define('DATA_DIR', dirname(__DIR__) . '/spas1xss-data');
const MAX_DOM    = 400000;   // byte maks DOM yang disimpan
const MAX_BODY   = 600000;   // byte maks request beacon

date_default_timezone_set('Asia/Jakarta');

if (!is_dir(DATA_DIR)) {
    mkdir(DATA_DIR, 0700, true);
}

function e($v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function json_response($data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}