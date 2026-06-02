<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/session.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/database.php';
requireRole('admin');

$db     = getDB();
$search = trim($_GET['search'] ?? '');

$hasProfiles     = $db->query("SHOW TABLES LIKE 'doctor_profiles'")->num_rows > 0;
$hasAppointments = $db->query("SHOW TABLES LIKE 'appointments'")->num_rows > 0;

if ($hasProfiles && $hasAppointments) {
    $sql = "SELECT u.id, u.name, u.email, u.is_active, u.created_at,
               dp.specialization, dp.phone, dp.license_number, dp.experience_years, dp.consultation_fee,
               COUNT(a.id) AS total_appts
        FROM users u
        LEFT JOIN doctor_profiles dp ON dp.user_id = u.id
        LEFT JOIN appointments a ON a.doctor_id = u.id
        WHERE u.role = 'doctor'";
} elseif ($hasProfiles) {
    $sql = "SELECT u.id, u.name, u.email, u.is_active, u.created_at,
               dp.specialization, dp.phone, dp.license_number, dp.experience_years, dp.consultation_fee,
               0 AS total_appts
        FROM users u
        LEFT JOIN doctor_profiles dp ON dp.user_id = u.id
        WHERE u.role = 'doctor'";
} else {
    $sql = "SELECT u.id, u.name, u.email, u.is_active, u.created_at,
               '' AS specialization, '' AS phone, '' AS license_number,
               0 AS experience_years, 0 AS consultation_fee, 0 AS total_appts
        FROM users u WHERE u.role = 'doctor'";
}

$params = []; $types = '';
if ($search !== '') {
    $sql .= " AND (u.name LIKE ? OR u.email LIKE ?)";
    $like = "%$search%";
    $params[] = $like; $params[] = $like; $types .= 'ss';
}
$sql .= " GROUP BY u.id ORDER BY u.created_at DESC";

$stmt = $db->prepare($sql);
if ($types !== '') $stmt->bind_param($types, ...$params);
$stmt->execute();
$doctors = $stmt->get_result();
$stmt->close();

$pageTitle = t('manage_doctors');
include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/header.php';
?>

<div class="d-flex">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <div class="main-content w-100">
        <div class="topbar">
            <div>
                <h5 class="mb-0 fw-bold" style="color:var(--primary);">
                    <i class="bi bi-heart-pulse me-2"></i><?= t('manage_doctors') ?>
                </h5>
                <small class="text-muted"><?= t('welcome_back') ?>, <?= htmlspecialchars($_SESSION['name']) ?></small>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <?php include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/lang_switcher.php'; ?>
                <span class="role-badge role-admin"><?= t('admin_panel') ?></span>
            </div>
        </div>

        <div class="neu-card p-3 mb-4">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-9">
                    <label class="form-label fw-semibold"><?= t('search') ?></label>
                    <input type="text" name="search" class="form-control form-control-neu"
                           value="<?= htmlspecialchars($search) ?>" placeholder="<?= t('name') ?>, <?= t('email') ?>...">
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary-neu w-100">
                        <i class="bi bi-search me-1"></i><?= t('search') ?>
                    </button>
                    <a href="/smart-clicnk/modules/admin/doctors.php" class="btn btn-secondary-neu w-100">
                        <i class="bi bi-x-lg"></i>
                    </a>
                </div>
            </form>
        </div>

        <?php if ($doctors->num_rows === 0): ?>
        <div class="neu-card p-5 text-center">
            <i class="bi bi-heart-pulse" style="font-size:3rem;color:#94a3b8;"></i>
            <p class="text-muted mt-3"><?= t('no_records') ?></p>
        </div>
        <?php else: ?>
        <div class="row g-4">
            <?php while ($d = $doctors->fetch_assoc()): ?>
            <div class="col-md-6 col-xl-4">
                <div class="neu-card p-4">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div style="width:56px;height:56px;border-radius:50%;background:linear-gradient(135deg,var(--secondary),#34d399);display:flex;align-items:center;justify-content:center;box-shadow:var(--shadow-out);flex-shrink:0;">
                            <i class="bi bi-person-fill" style="font-size:1.5rem;color:#fff;"></i>
                        </div>
                        <div>
                            <div class="fw-bold">Dr. <?= htmlspecialchars($d['name']) ?></div>
                            <div class="text-muted" style="font-size:.8rem;"><?= htmlspecialchars($d['email']) ?></div>
                        </div>
                        <div class="ms-auto">
                            <?php if ($d['is_active'] ?? 1): ?>
                                <span class="badge" style="background:#d1fae5;color:#065f46;border-radius:20px;"><?= t('active') ?></span>
                            <?php else: ?>
                                <span class="badge" style="background:#fee2e2;color:#991b1b;border-radius:20px;"><?= t('inactive') ?></span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="row g-2 text-center mb-3">
                        <div class="col-4">
                            <div class="neu-card-inset p-2">
                                <div class="fw-bold" style="color:var(--primary);"><?= $d['total_appts'] ?></div>
                                <div style="font-size:.72rem;color:#64748b;"><?= t('appointments') ?></div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="neu-card-inset p-2">
                                <div class="fw-bold" style="color:var(--secondary);"><?= (int)$d['experience_years'] ?></div>
                                <div style="font-size:.72rem;color:#64748b;"><?= t('experience') ?></div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="neu-card-inset p-2">
                                <div class="fw-bold" style="color:#f59e0b;"><?= number_format((float)$d['consultation_fee'], 0) ?></div>
                                <div style="font-size:.72rem;color:#64748b;"><?= t('fee') ?></div>
                            </div>
                        </div>
                    </div>

                    <div style="font-size:.83rem;" class="mb-2">
                        <?php if ($d['specialization']): ?>
                        <div class="mb-1">
                            <i class="bi bi-mortarboard me-1" style="color:var(--secondary);"></i>
                            <?= htmlspecialchars($d['specialization']) ?>
                        </div>
                        <?php endif; ?>
                        <?php if ($d['phone']): ?>
                        <div class="mb-1">
                            <i class="bi bi-telephone me-1" style="color:var(--primary);"></i>
                            <?= htmlspecialchars($d['phone']) ?>
                        </div>
                        <?php endif; ?>
                        <?php if ($d['license_number']): ?>
                        <div>
                            <i class="bi bi-card-text me-1" style="color:#f59e0b;"></i>
                            <?= htmlspecialchars($d['license_number']) ?>
                        </div>
                        <?php endif; ?>
                    </div>

                    <a href="/smart-clicnk/modules/admin/appointments.php?doctor_id=<?= $d['id'] ?>"
                       class="btn btn-primary-neu btn-sm w-100 mt-2">
                        <i class="bi bi-calendar-check me-1"></i><?= t('view_appointments') ?>
                    </a>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/footer.php'; ?>
