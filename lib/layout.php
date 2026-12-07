<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
boot();

function brand_html(): string
{
    $name = (string) APP_NAME;
    $prefix = 'spas1';
    $suffix = str_starts_with($name, $prefix) ? substr($name, strlen($prefix)) : $name;
    return '<span class="brand-text"><span class="brand-primary">' . e($prefix) . '</span>' . e($suffix) . '</span>';
}

function layout_header(string $title, array $user, bool $compact = false): void
{
    lang_boot();

    $lang = lang_current();
    $script = basename($_SERVER['SCRIPT_NAME'] ?? '');
    $active = static fn (string $page): string => $script === $page ? 'active' : '';
    $profileUser = e((string) ($user['username'] ?? ''));
    $displayName = e(user_display_name($user));
    $csrf = e(csrf_token());

    $langSwitch = static function () use ($lang): string {
        return '<div class="lang-switch">'
            . '<button type="button" class="lang-trigger" data-toggle aria-expanded="false" aria-controls="lang-dropdown" aria-label="' . e(t('lang.label')) . '">'
            . '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M3 12h18M12 3c2.5 2.7 3.8 6.1 3.8 9s-1.3 6.3-3.8 9c-2.5-2.7-3.8-6.1-3.8-9S9.5 5.7 12 3z"></path></svg>'
            . '<span>' . ($lang === 'en' ? 'EN' : 'ID') . '</span>'
            . '</button>'
            . '<div class="lang-dropdown" id="lang-dropdown" hidden>'
            . '<a href="' . e(lang_url('id')) . '">' . e(t('lang.id')) . '</a>'
            . '<a href="' . e(lang_url('en')) . '">' . e(t('lang.en')) . '</a>'
            . '</div>'
            . '</div>';
    };
    ?>
<!doctype html>
<html lang="<?= $lang === 'en' ? 'en' : 'id' ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> · <?= e(APP_NAME) ?></title>
<link rel="stylesheet" href="assets/style.css">
<link rel="stylesheet" href="assets/app.css">
</head>
<body>
<?php if ($compact): ?>
<header class="topbar topbar-compact">
  <div class="brand"><span class="brand-mark" aria-hidden="true"><img src="assets/cobra.svg" alt=""></span> <?= brand_html() ?></div>
  <?= $langSwitch() ?>
</header>
<?php else: ?>
<header class="topbar">
  <div class="brand"><span class="brand-mark" aria-hidden="true"><img src="assets/cobra.svg" alt=""></span> <?= brand_html() ?></div>
  <nav>
    <a href="index.php" class="<?= $active('index.php') ?>"><?= e(t('nav.dashboard')) ?></a>
    <a href="payloads.php" class="<?= $active('payloads.php') ?>"><?= e(t('nav.payloads')) ?></a>
    <a href="notes.php" class="<?= $active('notes.php') ?>"><?= e(t('nav.notes')) ?></a>
    <span class="spacer"></span>
    <?= $langSwitch() ?>
    <div class="profile-menu" id="profile-menu">
      <button type="button" class="profile-trigger" data-toggle aria-expanded="false" aria-controls="profile-dropdown">
        <?= avatar_html($user, 28) ?>
        <span class="profile-name"><?= e($user['username'] ?? '') ?></span>
        <span class="chevron" aria-hidden="true">▾</span>
      </button>
      <div class="profile-dropdown" id="profile-dropdown" hidden>
        <div class="profile-head">
          <?= avatar_html($user, 40) ?>
          <div class="profile-head-text">
            <div class="profile-name strong"><?= e($user['username'] ?? '') ?></div>
            <div class="muted small"><?= $displayName ?></div>
          </div>
        </div>
        <a href="profil.php"><?= e(t('nav.profile')) ?> <?= $profileUser ?></a>
        <a href="pengaturan.php"><?= e(t('nav.settings')) ?></a>
        <a href="notes.php"><?= e(t('nav.notes')) ?></a>
        <form method="post" action="logout.php">
          <input type="hidden" name="csrf" value="<?= $csrf ?>">
          <button class="dropdown-logout" type="submit"><?= e(t('nav.logout')) ?></button>
        </form>
      </div>
    </div>
  </nav>
</header>
<?php endif; ?>
<main>
    <?php
}

function layout_footer(array $scripts = []): void
{
    ?>
</main>
<?php foreach ($scripts as $script): ?>
<script src="<?= e($script) ?>"></script>
<?php endforeach; ?>
<script src="assets/app.js"></script>
</body>
</html>
    <?php
}

function flash(string $msg, string $type = 'ok'): void
{
    $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
}

function take_flash(): ?array
{
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}