<?php
declare(strict_types=1);
require_once __DIR__ . '/lib/auth.php';
require_once __DIR__ . '/lib/layout.php';
boot();

$user = require_login();
$store = payloads_store();

$appUrl = defined('APP_URL') && trim((string) APP_URL) !== ''
    ? rtrim((string) APP_URL, '/')
    : ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? '') . rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    if (($_POST['action'] ?? '') === 'delete') {
        $store->delete((string)($_POST['id'] ?? ''));
        flash(t('payloads.deleted'));
        header('Location: payloads.php');
        exit;
    }

    $name = trim((string)($_POST['name'] ?? ''));
    $desc = trim((string)($_POST['description'] ?? ''));
    if ($name === '') {
        flash(t('payloads.name_required'), 'err');
    } else {
        $slug = bin2hex(random_bytes(4));
        $store->add([
            'name' => $name,
            'description' => $desc,
            'slug' => $slug,
            'active' => true,
        ]);
        flash(t('payloads.created') . $slug);
    }
    header('Location: payloads.php');
    exit;
}

$payloads = $store->all();
uasort($payloads, fn($a, $b) => ($b['created_at'] <=> $a['created_at']));
$reports = reports_store()->all();
$counts = [];
foreach ($reports as $r) {
    $counts[$r['pid'] ?? ''] = ($counts[$r['pid']] ?? 0) + 1;
}

layout_header(t('payloads.title'), $user);
?>
<h1><?= e(t('payloads.title')) ?></h1>

<div class="card">
  <h2><?= e(t('payloads.create_title')) ?></h2>
  <form method="post" class="form">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="create">
    <label><?= e(t('payloads.name')) ?><input name="name" placeholder="<?= e(t('payloads.placeholder_name')) ?>" required></label>
    <label><?= e(t('payloads.description')) ?><input name="description" placeholder="<?= e(t('payloads.placeholder_desc')) ?>"></label>
    <button class="btn" type="submit"><?= e(t('payloads.create_btn')) ?></button>
  </form>
  <p class="muted"><?= e(t('payloads.inject_hint')) ?></p>
  <pre class="code" id="snippet-template">&lt;script src="<?= e($appUrl . '/p.php?slug=SLUG') ?>"&gt;&lt;/script&gt;</pre>
</div>

<div class="card">
  <h2><?= e(t('payloads.list_title')) ?></h2>
  <?php if (!$payloads): ?>
    <p class="muted"><?= e(t('payloads.empty')) ?></p>
  <?php else: ?>
    <?php foreach ($payloads as $p): ?>
      <div class="rowline">
        <div class="grow">
          <div class="strong"><?= e($p['name']) ?> <span class="muted">(<?= e($p['slug']) ?>)</span></div>
          <div class="muted small"><?= e($p['description'] ?? t('common.none')) ?> · <?= e(t('payloads.report_count', ['count' => (int)($counts[$p['slug']] ?? 0)])) ?></div>
          <pre class="code small">&lt;script src="<?= e($appUrl . '/p.php?slug=' . $p['slug']) ?>"&gt;&lt;/script&gt;</pre>
        </div>
        <form method="post" onsubmit="return confirm('<?= e(t('payloads.delete_confirm')) ?>')">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" value="<?= e($p['id']) ?>">
          <button class="btn ghost small" type="submit"><?= e(t('payloads.delete')) ?></button>
        </form>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<?php layout_footer(); ?>