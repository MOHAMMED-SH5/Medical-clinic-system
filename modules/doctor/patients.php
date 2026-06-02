<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/session.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/database.php';
requireRole('doctor');

$db  = getDB();
$uid = (int)$_SESSION['user_id'];
$search = trim($_GET['search'] ?? '');

$sql    = "SELECT u.id, u.name, u.email, u.created_at,
           COUNT(a.id) AS total_appts,
           MAX(a.appointment_date) AS last_visit,
           SUM(CASE WHEN a.status='completed' THEN 1 ELSE 0 END) AS completed_appts
    FROM appointments a JOIN users u ON u.id = a.patient_id WHERE a.doctor_id = ?";
$params = [$uid]; $types = 'i';

if ($search !== '') {
    $sql .= " AND (u.name LIKE ? OR u.email LIKE ?)";
    $like = "%$search%";
    $params[] = $like; $params[] = $like; $types .= 'ss';
}
$sql .= " GROUP BY u.id ORDER BY last_visit DESC";

$stmt = $db->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$patients = $stmt->get_result();
$stmt->close();

$pageTitle = t('my_patients');
include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/header.php';
?>

<div class="d-flex">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <div class="main-content w-100">
        <div class="topbar">
            <div>
                <h5 class="mb-0 fw-bold" style="color:var(--secondary);">
                    <i class="bi bi-people me-2"></i><?= t('my_patients') ?>
                </h5>
                <small class="text-muted"><?= t('welcome_back') ?>, Dr. <?= htmlspecialchars($_SESSION['name']) ?></small>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <?php include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/lang_switcher.php'; ?>
                <span class="role-badge role-doctor"><?= t('doctor') ?></span>
            </div>
        </div>

        <div class="neu-card p-3 mb-4">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-8">
                    <label class="form-label fw-semibold"><?= t('search') ?></label>
                    <input type="text" name="search" class="form-control form-control-neu"
                           value="<?= htmlspecialchars($search) ?>" placeholder="<?= t('name') ?>, <?= t('email') ?>...">
                </div>
                <div class="col-md-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary-neu w-100"><i class="bi bi-search me-1"></i><?= t('search') ?></button>
                    <a href="/smart-clicnk/modules/doctor/patients.php" class="btn btn-secondary-neu w-100"><i class="bi bi-x-lg"></i></a>
                </div>
            </form>
        </div>

        <?php if ($patients->num_rows === 0): ?>
            <div class="neu-card p-5 text-center">
                <i class="bi bi-people" style="font-size:3rem;color:#94a3b8;"></i>
                <p class="text-muted mt-3"><?= t('no_records') ?></p>
            </div>
        <?php else: ?>
        <div class="row g-4">
            <?php while ($p = $patients->fetch_assoc()): ?>
            <div class="col-md-6 col-xl-4">
                <div class="neu-card p-4">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div style="width:52px;height:52px;border-radius:50%;background:linear-gradient(135deg,#f59e0b,#fbbf24);display:flex;align-items:center;justify-content:center;box-shadow:var(--shadow-out);flex-shrink:0;">
                            <i class="bi bi-person-fill" style="font-size:1.4rem;color:#fff;"></i>
                        </div>
                        <div>
                            <div class="fw-bold"><?= htmlspecialchars($p['name']) ?></div>
                            <div class="text-muted" style="font-size:.82rem;"><?= htmlspecialchars($p['email']) ?></div>
                        </div>
                    </div>
                    <div class="row g-2 text-center mb-3">
                        <div class="col-4">
                            <div class="neu-card-inset p-2">
                                <div class="fw-bold" style="color:var(--primary);"><?= $p['total_appts'] ?></div>
                                <div style="font-size:.72rem;color:#64748b;"><?= t('total') ?></div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="neu-card-inset p-2">
                                <div class="fw-bold" style="color:var(--secondary);"><?= $p['completed_appts'] ?></div>
                                <div style="font-size:.72rem;color:#64748b;"><?= t('completed') ?></div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="neu-card-inset p-2">
                                <div class="fw-bold" style="color:#f59e0b;"><?= $p['total_appts'] - $p['completed_appts'] ?></div>
                                <div style="font-size:.72rem;color:#64748b;"><?= t('pending') ?></div>
                            </div>
                        </div>
                    </div>
                    <?php if ($p['last_visit']): ?>
                    <div style="font-size:.8rem;color:#64748b;" class="mb-3">
                        <i class="bi bi-calendar-check me-1" style="color:var(--secondary);"></i>
                        <?= t('recent_visits') ?>: <?= date('d M Y', strtotime($p['last_visit'])) ?>
                    </div>
                    <?php endif; ?>
                    <a href="/smart-clicnk/modules/doctor/appointments.php?search=<?= urlencode($p['email']) ?>"
                       class="btn btn-primary-neu btn-sm w-100">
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
