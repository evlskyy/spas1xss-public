<?php
declare(strict_types=1);
require_once __DIR__ . '/lib/auth.php';
require_once __DIR__ . '/lib/layout.php';
boot();

if (isset($_GET['cancel'])) {
    unset($_SESSION['pending_2fa']);
    header('Location: login.php');
    exit;
}

if (current_user()) {
    header('Location: index.php');
    exit;
}

$isAjax = (string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';
$step = (string)($_POST['step'] ?? '');
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    if ($step === '2fa') {
        $pendingBefore = $_SESSION['pending_2fa'] ?? null;
        $u = complete_2fa((string)($_POST['code'] ?? ''));
        if ($u) {
            security_alert('login_success_2fa', ['username' => (string) $u['username']]);
            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['ok' => true, 'redirect' => 'index.php']);
                exit;
            }
            header('Location: index.php');
            exit;
        }

        $alertUser = is_array($pendingBefore) ? (string) ($pendingBefore['username'] ?? '') : '';
        security_alert('login_2fa_failed', ['username' => $alertUser]);

        $error = t('login.invalid_2fa');
        if ($isAjax) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'error' => $error]);
            exit;
        }

        if (pending_2fa_user() === null) {
            header('Location: login.php');
            exit;
        }
    } else {
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $u = authenticate_user($username, $password);

        if ($u && !empty($u['totp_enabled'])) {
            begin_2fa($u);
            security_alert('login_pending_2fa', ['username' => (string) $u['username']]);
            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'ok' => true,
                    'requires_2fa' => true,
                    'message' => t('login.2fa_required'),
                ]);
                exit;
            }
            header('Location: login.php');
            exit;
        }

        if ($u) {
            start_session($u);
            security_alert('login_success', ['username' => (string) $u['username']]);
            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['ok' => true, 'redirect' => 'index.php']);
                exit;
            }
            header('Location: index.php');
            exit;
        }

        security_alert('login_failed', ['username' => $username]);
        $error = t('login.error');
        if ($isAjax) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'error' => $error]);
            exit;
        }
    }
}

$pending = !$isAjax ? pending_2fa_user() : null;
$show2fa = $pending !== null;

layout_header(t('login.title'), [], true);
?>
<div class="login-wrap">
  <div class="card login">
    <p class="login-kicker"><?= e(t('login.kicker')) ?></p>
    <h1><?= e($show2fa ? t('login.title_2fa') : t('login.title')) ?></h1>
    <p class="login-sub"><?= e($show2fa ? t('login.2fa_help') : t('login.subtitle')) ?></p>

    <?php if ($show2fa): ?>
      <form id="login-form-2fa" method="post" action="login.php" novalidate>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="step" value="2fa">
        <label for="login-code"><?= e(t('login.2fa_label')) ?></label>
        <input id="login-code" name="code" type="text" autocomplete="one-time-code"
               autocapitalize="characters" spellcheck="false" maxlength="32"
               placeholder="123456" required aria-describedby="login-code-hint">
        <p class="field-hint" id="login-code-hint"><?= e(t('login.2fa_help')) ?></p>

        <p class="message" id="login-message" role="status" aria-live="polite" aria-atomic="true"><?= e($error) ?></p>

        <button class="btn login-submit" type="submit" id="login-submit-2fa"><?= e(t('login.verify_2fa')) ?></button>
      </form>
      <p class="login-foot muted"><a href="login.php?cancel=1"><?= e(t('login.cancel')) ?></a></p>
    <?php else: ?>
      <?php if ($error !== '' && !$isAjax): ?>
        <div class="alert err" role="alert"><?= e($error) ?></div>
      <?php endif; ?>

      <form id="login-form" method="post" action="login.php" novalidate>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <label for="login-username"><?= e(t('login.username')) ?></label>
        <input id="login-username" name="username" type="text" autocomplete="username"
               autocapitalize="none" spellcheck="false" placeholder="<?= e(t('login.placeholder_username')) ?>"
               minlength="3" maxlength="50" required aria-describedby="login-username-hint">
        <p class="field-hint" id="login-username-hint"><?= e(t('login.username_hint')) ?></p>

        <label for="login-password"><?= e(t('login.password')) ?></label>
        <div class="password-wrap">
          <input id="login-password" name="password" type="password" autocomplete="current-password"
                 autocapitalize="off" placeholder="••••••••" minlength="8" required aria-describedby="login-password-hint">
          <button type="button" id="toggle-password" class="pw-toggle"
                  aria-pressed="false" aria-label="<?= e(t('login.show_label')) ?>"><?= e(t('login.show')) ?></button>
        </div>
        <p class="field-hint" id="login-password-hint"><?= e(t('login.password_hint')) ?></p>

        <p class="message" id="login-message" role="status" aria-live="polite" aria-atomic="true"></p>

        <button class="btn login-submit" type="submit" id="login-submit"><?= e(t('login.submit')) ?></button>
      </form>

      <p class="login-foot muted">
        <?= e(t('login.forgot')) ?>
      </p>
    <?php endif; ?>
  </div>
</div>
<?php
$loginStrings = [
    'requiredUsername' => t('login.required_username'),
    'usernameLength' => t('login.username_length'),
    'requiredPassword' => t('login.required_password'),
    'passwordLength' => t('login.password_length'),
    'checking' => t('login.checking'),
    'submit' => t('login.submit'),
    'failed' => t('login.failed'),
    'connection' => t('login.connection_error'),
    'show' => t('login.show'),
    'hide' => t('login.hide'),
    'showLabel' => t('login.show_label'),
    'hideLabel' => t('login.hide_label'),
    'invalid2fa' => t('login.invalid_2fa'),
    'verify2fa' => t('login.verify_2fa'),
    'checking2fa' => t('login.checking_2fa'),
    'required2fa' => t('login.required_2fa'),
];
?>
<script>window.LOGIN_STRINGS = <?= json_encode($loginStrings, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;</script>
<?php
layout_footer(['assets/login.js']);