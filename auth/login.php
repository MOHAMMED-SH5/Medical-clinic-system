<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/session.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/database.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/lang.php';

if (isLoggedIn()) { redirectByRole(); }

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']    ?? '');
    $password = $_POST['password']      ?? '';

    if ($email === '' || $password === '') {
        $error = t('fill_all_fields');
    } else {
        $db   = getDB();
        $stmt = $db->prepare("SELECT id,name,email,password,role FROM users WHERE email=? LIMIT 1");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['name']    = $user['name'];
            $_SESSION['email']   = $user['email'];
            $_SESSION['role']    = $user['role'];
            session_regenerate_id(true);
            redirectByRole();
        } else {
            $error = t('invalid_credentials');
        }
    }
}

$pageTitle = t('sign_in');
include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/header.php';
?>
<div class="auth-wrap">
    <div class="auth-card">

        <!-- Lang switcher -->
        <div class="text-end mb-3">
            <?php include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/lang_switcher.php'; ?>
        </div>

        <div class="brand">
            <i class="bi bi-hospital"></i>
            <h4><?= t('app_name') ?></h4>
            <p class="text-muted" style="font-size:.85rem;"><?= t('login_title') ?></p>
        </div>

        <?php if ($error): ?>
        <div class="alert alert-danger alert-neu"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" novalidate>
            <div class="mb-3">
                <label class="form-label fw-semibold"><?= t('email') ?></label>
                <div class="input-group">
                    <span class="input-group-text" style="background:var(--card-bg);border:none;box-shadow:var(--shadow-in);border-radius:12px 0 0 12px;">
                        <i class="bi bi-envelope" style="color:var(--primary);"></i>
                    </span>
                    <input type="email" name="email" class="form-control form-control-neu"
                           style="border-radius:0 12px 12px 0;"
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                           placeholder="<?= t('email_placeholder') ?>" required>
                </div>
            </div>
            <div class="mb-4">
                <label class="form-label fw-semibold"><?= t('password') ?></label>
                <div class="input-group">
                    <span class="input-group-text" style="background:var(--card-bg);border:none;box-shadow:var(--shadow-in);border-radius:12px 0 0 12px;">
                        <i class="bi bi-lock" style="color:var(--primary);"></i>
                    </span>
                    <input type="password" name="password" class="form-control form-control-neu"
                           style="border-radius:0 12px 12px 0;"
                           placeholder="<?= t('password_placeholder') ?>" required>
                </div>
            </div>
            <button type="submit" class="btn btn-primary-neu w-100">
                <i class="bi bi-box-arrow-in-<?= $DIR==='rtl'?'left':'right' ?> me-1"></i>
                <?= t('sign_in') ?>
            </button>
        </form>

        <hr class="my-3">
        <p class="text-center mb-0" style="font-size:.88rem;">
            <?= t('no_account') ?>
            <a href="/smart-clicnk/auth/register.php" style="color:var(--primary);font-weight:600;">
                <?= t('register') ?>
            </a>
        </p>
    </div>
</div>
<?php include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/footer.php'; ?>
