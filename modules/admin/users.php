<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/session.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/database.php';
requireRole('admin');

$db      = getDB();
$message = '';
$msgType = 'success';

if (isset($_GET['toggle']) && is_numeric($_GET['toggle'])) {
    $uid  = (int)$_GET['toggle'];
    $stmt = $db->prepare("UPDATE users SET is_active = NOT is_active WHERE id = ? AND role != 'admin'");
    $stmt->bind_param('i', $uid); $stmt->execute(); $stmt->close();
    $message = t('status_updated');
}

if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $uid  = (int)$_GET['delete'];
    $stmt = $db->prepare("DELETE FROM users WHERE id = ? AND role != 'admin'");
    $stmt->bind_param('i', $uid); $stmt->execute(); $stmt->close();
    $message = t('deleted_success');
}

$filterRole = $_GET['role'] ?? '';
$search     = trim($_GET['search'] ?? '');

$sql    = "SELECT * FROM users WHERE 1=1";
$params = [];
$types  = '';

if ($filterRole !== '') {
    $sql .= " AND role = ?";
    $params[] = $filterRole; $types .= 's';
}
if ($search !== '') {
    $sql .= " AND (name LIKE ? OR email LIKE ?)";
    $like = "%$search%";
    $params[] = $like; $params[] = $like; $types .= 'ss';
}
$sql .= " ORDER BY created_at DESC";

$stmt = $db->prepare($sql);
if ($types !== '') $stmt->bind_param($types, ...$params);
$stmt->execute();
$users = $stmt->get_result();
$stmt->close();

$pageTitle = t('manage_users');
include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/header.php';
?>

<div class="d-flex">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <div class="main-content w-100">
        <div class="topbar">
            <div>
                <h5 class="mb-0 fw-bold" style="color:var(--primary);">
                    <i class="bi bi-people me-2"></i><?= t('manage_users') ?>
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

        <div class="neu-card p-3 mb-4">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label class="form-label fw-semibold"><?= t('search') ?></label>
                    <input type="text" name="search" class="form-control form-control-neu"
                           value="<?= htmlspecialchars($search) ?>" placeholder="<?= t('name') ?> / <?= t('email') ?>...">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold"><?= t('filter_role') ?></label>
                    <select name="role" class="form-control form-control-neu">
                        <option value=""><?= t('all_roles') ?></option>
                        <?php foreach (['admin','doctor','patient','receptionist','insurance','pharmacy'] as $r): ?>
                            <option value="<?= $r ?>" <?= $filterRole === $r ? 'selected' : '' ?>><?= t($r) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary-neu w-100">
                        <i class="bi bi-search me-1"></i><?= t('search') ?>
                    </button>
                    <a href="/smart-clicnk/modules/admin/users.php" class="btn btn-secondary-neu w-100">
                        <i class="bi bi-x-lg"></i>
                    </a>
                </div>
            </form>
        </div>

        <div class="neu-card p-4">
            <div class="table-responsive">
                <table class="table neu-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th><?= t('name') ?></th>
                            <th><?= t('email') ?></th>
                            <th><?= t('role') ?></th>
                            <th><?= t('status') ?></th>
                            <th><?= t('joined') ?></th>
                            <th><?= t('actions') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php $i = 1; while ($u = $users->fetch_assoc()): ?>
                        <tr>
                            <td><?= $i++ ?></td>
                            <td><?= htmlspecialchars($u['name']) ?></td>
                            <td><?= htmlspecialchars($u['email']) ?></td>
                            <td><span class="role-badge role-<?= $u['role'] ?>"><?= t($u['role']) ?></span></td>
                            <td>
                                <?php if ($u['is_active'] ?? 1): ?>
                                    <span class="badge" style="background:#d1fae5;color:#065f46;border-radius:20px;"><?= t('active') ?></span>
                                <?php else: ?>
                                    <span class="badge" style="background:#fee2e2;color:#991b1b;border-radius:20px;"><?= t('inactive') ?></span>
                                <?php endif; ?>
                            </td>
                            <td style="font-size:.83rem;"><?= date('d M Y', strtotime($u['created_at'])) ?></td>
                            <td>
                                <?php if ($u['role'] !== 'admin'): ?>
                                <div class="d-flex gap-1">
                                    <a href="?toggle=<?= $u['id'] ?><?= $filterRole ? '&role='.$filterRole : '' ?>"
                                       class="btn btn-sm"
                                       style="background:<?= $u['is_active'] ? '#fef3c7' : '#d1fae5' ?>;color:<?= $u['is_active'] ? '#92400e' : '#065f46' ?>;border-radius:8px;"
                                       title="<?= $u['is_active'] ? t('deactivate') : t('activate') ?>">
                                        <i class="bi bi-<?= $u['is_active'] ? 'toggle-on' : 'toggle-off' ?>"></i>
                                    </a>
                                    <a href="?delete=<?= $u['id'] ?>"
                                       class="btn btn-sm"
                                       style="background:#fee2e2;color:#991b1b;border-radius:8px;"
                                       onclick="return confirm('<?= t('confirm_delete') ?>')">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                </div>
                                <?php else: ?>
                                    <span class="text-muted" style="font-size:.8rem;"><?= t('protected') ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/footer.php'; ?>
