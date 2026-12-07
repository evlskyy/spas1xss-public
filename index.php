<?php
declare(strict_types=1);
require_once __DIR__ . '/lib/auth.php';
require_once __DIR__ . '/lib/layout.php';
boot();

$user = require_login();
$reports = reports_store()->all();
uasort($reports, fn($a, $b) => ($b['at'] <=> $a['at']));
$first = $reports ? reset($reports) : null;

$total = count($reports);
$recent24 = count(array_filter($reports, fn($r) => ($r['at'] ?? '') >= date('c', strtotime('-24 hours'))));

$domains = [];
$byPayload = [];
$byHour = array_fill(0, 24, 0);

foreach ($reports as $r) {
    $d = parse_url($r['url'] ?? '', PHP_URL_HOST) ?: '-';
    $domains[$d] = ($domains[$d] ?? 0) + 1;
    $byPayload[$r['pid'] ?? '?'] = ($byPayload[$r['pid']] ?? 0) + 1;
    $t = strtotime((string)($r['at'] ?? ''));
    if ($t !== false) {
        $h = (int)date('H', $t);
        $byHour[$h] = ($byHour[$h] ?? 0) + 1;
    }
}
arsort($domains);
arsort($byPayload);

$pstore = payloads_store();
$label = static function (string $slug) use ($pstore): string {
    foreach ($pstore->all() as $p) {
        if (($p['slug'] ?? '') === $slug) {
            return (string) $p['name'];
        }
    }
    return $slug !== '' ? $slug : '-';
};

function rel_time(string $iso): string
{
    $t = strtotime($iso);
    if ($t === false) {
        return '-';
    }
    $s = time() - $t;
    if ($s < 60) return t('dashboard.just_now');
    if ($s < 3600) return floor($s / 60) . ' ' . t('dashboard.minutes');
    if ($s < 86400) return floor($s / 3600) . ' ' . t('dashboard.hours');
    if ($s < 172800) return t('dashboard.one_day');
    return floor($s / 86400) . ' ' . t('dashboard.days');
}

layout_header(t('dashboard.title'), $user);

if ($f = take_flash()) {
    echo '<div class="alert ' . e($f['type']) . '">' . e($f['msg']) . '</div>';
}
?>
<div class="page-head">
  <div>
    <h1><?= e(t('dashboard.title')) ?></h1>
    <p class="muted small">
      <?= t('dashboard.subtitle', ['total' => $total, 'last' => e(rel_time((string)($first['at'] ?? ''))) ]) ?>
    </p>
  </div>
  <a class="btn" href="payloads.php"><?= e(t('dashboard.new_payload')) ?></a>
</div>

<div class="kpi-row">
  <div class="kpi">
    <div class="kpi-label"><?= e(t('dashboard.total_reports')) ?></div>
    <div class="kpi-num"><?= $total ?></div>
    <div class="kpi-foot"><?= e(t('dashboard.all_time')) ?></div>
  </div>
  <div class="kpi">
    <div class="kpi-label"><?= e(t('dashboard.last24')) ?></div>
    <div class="kpi-num"><?= $recent24 ?></div>
    <div class="kpi-foot"><?= $total ? (int)round($recent24 / $total * 100) . '% ' . e(t('dashboard.of_total')) : e(t('dashboard.no_data')) ?></div>
  </div>
  <div class="kpi">
    <div class="kpi-label"><?= e(t('dashboard.domains')) ?></div>
    <div class="kpi-num"><?= count($domains) ?></div>
    <div class="kpi-foot"><?= e(t('dashboard.unique_hosts')) ?></div>
  </div>
  <div class="kpi">
    <div class="kpi-label"><?= e(t('dashboard.active_payloads')) ?></div>
    <div class="kpi-num"><?= count($pstore->all()) ?></div>
    <div class="kpi-foot"><?= count($byPayload) ?> <?= e(t('dashboard.used')) ?></div>
  </div>
</div>

<div class="dash-grid">
  <section class="card span2">
    <div class="card-head">
      <h2><?= e(t('dashboard.recent')) ?></h2>
      <a class="small" href="payloads.php"><?= e(t('dashboard.manage_payloads')) ?></a>
    </div>

    <?php if (!$reports): ?>
      <div class="empty">
        <div class="empty-icon">🐞</div>
        <div class="strong"><?= e(t('dashboard.empty_title')) ?></div>
        <p class="muted small"><?= e(t('dashboard.empty_text')) ?></p>
        <a class="btn small" href="payloads.php"><?= e(t('dashboard.create_payload')) ?></a>
      </div>
    <?php else: ?>
      <table class="tbl reports">
        <thead>
          <tr>
            <th><?= e(t('report.time')) ?></th>
            <th><?= e(t('dashboard.domain')) ?></th>
            <th><?= e(t('report.page')) ?></th>
            <th><?= e(t('dashboard.payload')) ?></th>
            <th><?= e(t('report.ip')) ?></th>
            <th class="right"><?= e(t('dashboard.detail')) ?></th>
          </tr>
        </thead>
        <tbody>
        <?php foreach (array_slice($reports, 0, 25) as $r):
            $host = parse_url($r['url'] ?? '', PHP_URL_HOST) ?: '-';
            $path = parse_url($r['url'] ?? '', PHP_URL_PATH) ?: '/';
        ?>
          <tr>
            <td class="nowrap muted small"><?= e(rel_time((string)($r['at'] ?? ''))) ?></td>
            <td><span class="host"><?= e($host) ?></span></td>
            <td class="path" title="<?= e($r['url'] ?? '') ?>"><?= e(mb_strimwidth($path, 0, 48, '…')) ?></td>
            <td><span class="pill"><?= e($label((string)($r['pid'] ?? ''))) ?></span></td>
            <td class="mono small muted"><?= e($r['ip'] ?? '-') ?></td>
            <td class="right"><a class="icon-btn" href="report.php?id=<?= e($r['id']) ?>" title="<?= e(t('dashboard.detail')) ?>">→</a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </section>

  <section class="card">
    <div class="card-head"><h2><?= e(t('dashboard.domain')) ?></h2><span class="muted small"><?= count($domains) ?></span></div>
    <?php if (!$domains): ?>
      <p class="muted small"><?= e(t('dashboard.none')) ?></p>
    <?php else:
        $max = reset($domains);
        foreach (array_slice($domains, 0, 8, true) as $d => $c):
    ?>
      <div class="bar-row">
        <div class="bar-top"><span><?= e(mb_strimwidth($d, 0, 26, '…')) ?></span><span><?= (int)$c ?></span></div>
        <div class="track"><div class="fill" style="width:<?= (int)round($c / max(1, $max) * 100) ?>%"></div></div>
      </div>
    <?php endforeach;
    endif; ?>
  </section>

  <section class="card">
    <div class="card-head"><h2><?= e(t('dashboard.last_24h')) ?></h2></div>
    <?php if ($total === 0): ?>
      <p class="muted small"><?= e(t('dashboard.none')) ?></p>
    <?php else:
        $hMax = max(1, max($byHour));
    ?>
      <div class="hour-chart">
        <?php for ($h = 0; $h < 24; $h++):
            $v = (int)($byHour[$h] ?? 0);
        ?>
          <div class="hour-col">
            <div class="hour-bar"><i style="height:<?= (int)round($v / $hMax * 100) ?>%"></i></div>
            <div class="hour-tick"><?= $h % 6 === 0 ? $h . 'ᴏ' : '' ?></div>
          </div>
        <?php endfor; ?>
      </div>
    <?php endif; ?>
  </section>

  <section class="card">
    <div class="card-head"><h2><?= e(t('dashboard.payload')) ?></h2><span class="muted small"><?= count($byPayload) ?> <?= e(t('dashboard.used')) ?></span></div>
    <?php if (!$byPayload): ?>
      <p class="muted small"><?= e(t('dashboard.no_payload_data')) ?></p>
    <?php else:
        $max = reset($byPayload);
        foreach (array_slice($byPayload, 0, 8, true) as $pid => $c):
    ?>
      <div class="bar-row">
        <div class="bar-top"><span><?= e($label((string)$pid)) ?></span><span><?= (int)$c ?></span></div>
        <div class="track"><div class="fill alt" style="width:<?= (int)round($c / max(1, $max) * 100) ?>%"></div></div>
      </div>
    <?php endforeach;
    endif; ?>
  </section>
</div>

<?php layout_footer(); ?>