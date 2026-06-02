<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/session.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/database.php';
requireRole('admin');

$db      = getDB();
$message = '';
$msgType = 'success';

$stmt = $db->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
$stmt->bind_param('i', $_SESSION['user_id']);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['name'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $newPass = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm'] ?? '';

    if ($name === '' || $email === '') {
        $message = t('required_fields'); $msgType = 'danger';
    } elseif ($newPass !== '' && strlen($newPass) < 6) {
        $message = t('password_min'); $msgType = 'danger';
    } elseif ($newPass !== '' && $newPass !== $confirm) {
        $message = t('password_mismatch'); $msgType = 'danger';
    } else {
        if ($newPass !== '') {
            $hash = password_hash($newPass, PASSWORD_DEFAULT);
            $upd  = $db->prepare("UPDATE users SET name=?, email=?, password=? WHERE id=?");
            $upd->bind_param('sssi', $name, $email, $hash, $_SESSION['user_id']);
        } else {
            $upd = $db->prepare("UPDATE users SET name=?, email=? WHERE id=?");
            $upd->bind_param('ssi', $name, $email, $_SESSION['user_id']);
        }
        $upd->execute(); $upd->close();
        $_SESSION['name'] = $name; $_SESSION['email'] = $email;
        $message = t('profile_updated');
        $stmt = $db->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
        $stmt->bind_param('i', $_SESSION['user_id']);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }
}

$pageTitle = t('my_profile');
include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/header.php';
?>

<div class="d-flex">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <div class="main-content w-100">
        <div class="topbar">
            <div>
                <h5 class="mb-0 fw-bold" style="color:var(--primary);">
                    <i class="bi bi-person-circle me-2"></i><?= t('my_profile') ?>
                </h5>
                <small class="text-muted"><?= t('welcome_back') ?>, <?= htmlspecialchars($_SESSION['name']) ?></small>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <?php include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/lang_switcher.php'; ?>
                <span class="role-badge role-admin"><?= t('admin_panel') ?></span>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?= $msgType ?> alert-neu"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-md-4">
                <div class="neu-card p-4 text-center">
                    <div style="width:90px;height:90px;border-radius:50%;background:linear-gradient(135deg,var(--primary),#38bdf8);display:flex;align-items:center;justify-content:center;margin:0 auto 1rem;box-shadow:var(--shadow-out);">
                        <i class="bi bi-person-fill" style="font-size:2.5rem;color:#fff;"></i>
                    </div>
                    <h5 class="fw-bold"><?= htmlspecialchars($user['name']) ?></h5>
                    <p class="text-muted mb-1"><?= htmlspecialchars($user['email']) ?></p>
                    <span class="role-badge role-admin"><?= t('admin') ?></span>
                    <hr>
                    <p class="text-muted" style="font-size:.83rem;">
                        <i class="bi bi-calendar3 me-1"></i><?= t('joined') ?>: <?= date('d M Y', strtotime($user['created_at'])) ?>
                    </p>
                </div>
            </div>

            <div class="col-md-8">
                <div class="neu-card p-4">
                    <h6 class="fw-bold mb-3"><?= t('edit_profile') ?></h6>
                    <form method="POST" novalidate>
                        <div class="mb-3">
                            <label class="form-label fw-semibold"><?= t('full_name') ?></label>
                            <input type="text" name="name" class="form-control form-control-neu"
                                   value="<?= htmlspecialchars($user['name']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold"><?= t('email') ?></label>
                            <input type="email" name="email" class="form-control form-control-neu"
                                   value="<?= htmlspecialchars($user['email']) ?>" required>
                        </div>
                        <hr>
                        <p class="text-muted" style="font-size:.85rem;"><?= t('password_hint') ?></p>
                        <div class="mb-3">
                            <label class="form-label fw-semibold"><?= t('new_password') ?></label>
                            <input type="password" name="new_password" class="form-control form-control-neu"
                                   placeholder="<?= t('password_min') ?>">
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-semibold"><?= t('confirm_password') ?></label>
                            <input type="password" name="confirm" class="form-control form-control-neu">
                        </div>
                        <button type="submit" class="btn btn-primary-neu">
                            <i class="bi bi-save me-1"></i><?= t('save_changes') ?>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/footer.php'; ?>
