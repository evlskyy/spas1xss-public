<?php
declare(strict_types=1);
require_once __DIR__ . '/lib/auth.php';
require_once __DIR__ . '/lib/layout.php';
boot();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    logout_user();
    header('Location: login.php');
    exit;
}

$u = current_user();
layout_header('Logout', $u ?? ['username' => '']);
?>
<div class="card login">
  <h1>Keluar?</h1>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <button class="btn" type="submit">Ya, keluar</button>
  </form>
</div>
<?php layout_footer();