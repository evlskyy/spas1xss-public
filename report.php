<?php
declare(strict_types=1);
require_once __DIR__ . '/lib/auth.php';
require_once __DIR__ . '/lib/layout.php';
boot();

$user = require_login();
$report = reports_store()->find((string)($_GET['id'] ?? ''));

if (!$report) {
    http_response_code(404);
    layout_header(t('report.not_found'), $user);
    echo '<main><h1>' . e(t('report.not_found')) . '</h1><p><a href="index.php">' . e(t('report.back')) . '</a></p></main>';
    layout_footer();
    exit;
}

$p = payloads_store()->find((string)($report['pid'] ?? ''));
$host = parse_url((string)($report['url'] ?? ''), PHP_URL_HOST) ?: '-';


layout_header(t('report.heading'), $user);
?>
<p><a href="index.php"><?= e(t('report.back')) ?></a></p>
<h1><?= e(t('report.heading')) ?> #<?= e(substr((string)$report['id'], 0, 8)) ?></h1>

<div class="stats">
  <div class="card stat"><div class="num mono" style="font-size:18px"><?= e($host) ?></div><div class="lbl"><?= e(t('report.domain')) ?></div></div>
  <div class="card stat"><div class="num mono" style="font-size:18px"><?= e(substr((string)($report['at'] ?? ''), 0, 19)) ?></div><div class="lbl"><?= e(t('report.time')) ?></div></div>
  <div class="card stat"><div class="num mono" style="font-size:18px"><?= e($report['ip'] ?? '-') ?></div><div class="lbl"><?= e(t('report.ip')) ?></div></div>
  <div class="card stat"><div class="num mono" style="font-size:18px"><?= e($p['name'] ?? ($report['pid'] ?? '-')) ?></div><div class="lbl"><?= e(t('report.payload')) ?></div></div>
</div>

<div class="card">
  <h2><?= e(t('report.page')) ?></h2>
  <p><a href="<?= e($report['url'] ?? '#') ?>" target="_blank" rel="noopener"><?= e($report['url'] ?? '-') ?></a></p>
  <div class="grid2">
    <div><div class="lbl"><?= e(t('report.referer')) ?></div><div class="small"><?= e($report['referer'] ?? '-') ?></div></div>
    <div><div class="lbl"><?= e(t('report.user_agent')) ?></div><div class="small"><?= e($report['ua'] ?? '-') ?></div></div>
    <div><div class="lbl"><?= e(t('report.title')) ?></div><div class="small"><?= e($report['title'] ?? '-') ?></div></div>
  </div>
</div>


<div class="card">
  <h2><?= e(t('report.dom')) ?></h2>
  <pre class="code dom"><?= e((string)($report['dom'] ?? '')) ?></pre>
</div>

<?php layout_footer(); ?>