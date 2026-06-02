<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/session.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/database.php';
requireRole('pharmacy');

$db     = getDB();
$search = trim($_GET['search'] ?? '');

$sql = "SELECT u.id, u.name, u.email,
               pp.blood_type, pp.allergies,
               COUNT(pr.id) AS total_rx,
               SUM(CASE WHEN pr.status='pending'   THEN 1 ELSE 0 END) AS pending_rx,
               SUM(CASE WHEN pr.status='dispensed' THEN 1 ELSE 0 END) AS dispensed_rx
        FROM users u
        LEFT JOIN patient_profiles pp ON pp.user_id = u.id
        LEFT JOIN prescriptions pr    ON pr.patient_id = u.id
        WHERE u.role = 'patient'";

if ($search !== '') {
    $like = "%$search%";
    $sql .= " AND (u.name LIKE ? OR u.email LIKE ?)";
}
$sql .= " GROUP BY u.id ORDER BY pending_rx DESC, u.name";

$stmt = $db->prepare($sql);
if ($search !== '') { $stmt->bind_param('ss', $like, $like); }
$stmt->execute(); $patients = $stmt->get_result(); $stmt->close();

$pageTitle = 'Patients';
include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/header.php';
?>
<div class="d-flex">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <div class="main-content w-100">

        <div class="topbar">
            <h5 class="mb-0 fw-bold" style="color:#10b981;"><i class="bi bi-people me-2"></i>Patients</h5>
            <form method="GET" class="d-flex gap-2">
                <input type="text" name="search" class="form-control form-control-neu"
                       style="font-size:.83rem;padding:.4rem .8rem;min-width:220px;"
                       value="<?= htmlspecialchars($search) ?>" placeholder="Search by name or email...">
                <button type="submit" class="btn btn-primary-neu btn-sm"><i class="bi bi-search"></i></button>
                <?php if ($search): ?>
                <a href="?" class="btn btn-secondary-neu btn-sm"><i class="bi bi-x"></i></a>
                <?php endif; ?>
            </form>
        </div>

        <div class="neu-card p-4">
            <div class="table-responsive">
                <table class="table neu-table align-middle mb-0">
                    <thead>
                        <tr><th>#</th><th>Patient</th><th>Medical Info</th><th class="text-center">Total Rx</th><th class="text-center">Pending</th><th class="text-center">Dispensed</th><th>Action</th></tr>
                    </thead>
                    <tbody>
                    <?php $i = 1; while ($p = $patients->fetch_assoc()): ?>
                    <tr>
                        <td class="text-muted" style="font-size:.82rem;"><?= $i++ ?></td>
                        <td>
                            <div class="fw-semibold"><?= htmlspecialchars($p['name']) ?></div>
                            <div style="font-size:.78rem;color:#64748b;"><?= htmlspecialchars($p['email']) ?></div>
                        </td>
                        <td>
                            <?php if ($p['blood_type']): ?>
                            <span class="badge" style="background:#fee2e2;color:#991b1b;border-radius:10px;"><?= htmlspecialchars($p['blood_type']) ?></span>
                            <?php endif; ?>
                            <?php if ($p['allergies']): ?>
                            <div style="font-size:.75rem;color:#b45309;margin-top:3px;">
                                <i class="bi bi-exclamation-triangle me-1"></i><?= htmlspecialchars(mb_strimwidth($p['allergies'], 0, 35, '…')) ?>
                            </div>
                            <?php endif; ?>
                            <?php if (!$p['blood_type'] && !$p['allergies']): ?>
                            <span class="text-muted" style="font-size:.8rem;">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <span class="fw-bold" style="color:#10b981;font-size:1.1rem;"><?= (int)$p['total_rx'] ?></span>
                        </td>
                        <td class="text-center">
                            <?php if ($p['pending_rx'] > 0): ?>
                            <span class="badge" style="background:#fef3c7;color:#92400e;border-radius:12px;"><?= $p['pending_rx'] ?></span>
                            <?php else: ?><span class="text-muted">—</span><?php endif; ?>
                        </td>
                        <td class="text-center">
                            <?php if ($p['dispensed_rx'] > 0): ?>
                            <span class="badge" style="background:#d1fae5;color:#065f46;border-radius:12px;"><?= $p['dispensed_rx'] ?></span>
                            <?php else: ?><span class="text-muted">—</span><?php endif; ?>
                        </td>
                        <td>
                            <a href="/smart-clicnk/modules/pharmacy/prescriptions.php?search=<?= urlencode($p['name']) ?>"
                               class="btn btn-sm" style="background:#d1fae5;color:#065f46;border-radius:8px;" title="View Prescriptions">
                                <i class="bi bi-file-earmark-medical"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    <?php if ($i === 1): ?>
                    <tr><td colspan="7" class="text-center py-4 text-muted">No patients found.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>
<?php include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/footer.php'; ?>
