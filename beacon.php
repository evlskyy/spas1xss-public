<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/lib/store.php';
require_once __DIR__ . '/lib/auth.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit;
}

$raw = file_get_contents('php://input');
if ($raw === false || strlen($raw) > MAX_BODY) {
    http_response_code(413);
    exit;
}

$d = json_decode($raw, true);
if (!is_array($d)) {
    http_response_code(400);
    exit('bad json');
}

$pid = preg_replace('/[^a-z0-9]/', '', substr((string)($d['pid'] ?? ''), 0, 32));
$payload = null;
foreach (payloads_store()->all() as $p) {
    if (($p['slug'] ?? '') === $pid) {
        $payload = $p;
        break;
    }
}
if (!$payload) {
    http_response_code(404);
    exit('unknown payload');
}

$str = fn($v, int $max): string => mb_substr((string)$v, 0, $max);


$report = [
    'id'       => bin2hex(random_bytes(8)),
    'pid'      => $pid,
    'url'      => $str($d['url'] ?? '', 2000),
    'referer'  => $str($d['referer'] ?? '', 2000),
    'ua'       => $str($d['ua'] ?? ($_SERVER['HTTP_USER_AGENT'] ?? ''), 1000),
    'ip'       => $str($_SERVER['HTTP_CF_CONNECTING_IP'] ?? ($_SERVER['REMOTE_ADDR'] ?? ''), 64),
    'at'       => date('c'),
    'title'    => $str($d['title'] ?? '', 300),
    'dom'      => $str($d['dom'] ?? '', MAX_DOM),
    'screen'   => $str($d['screen'] ?? '', 32),
];

reports_store()->add($report);

http_response_code(204);