<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/session.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/database.php';
requireRole('admin');

$db = getDB();

$hasAppointments = $db->query("SHOW TABLES LIKE 'appointments'")->num_rows > 0;

$filterStatus   = $_GET['status'] ?? '';
$filterDoctorId = (int)($_GET['doctor_id'] ?? 0);
$filterDate     = $_GET['date'] ?? '';
$search         = trim($_GET['search'] ?? '');
$appointments   = null;

if ($hasAppointments) {
    $sql    = "SELECT a.*, p.name AS patient_name, p.email AS patient_email,
                      d.name AS doctor_name, d.email AS doctor_email
               FROM appointments a
               JOIN users p ON p.id = a.patient_id
               JOIN users d ON d.id = a.doctor_id
               WHERE 1=1";
    $params = []; $types = '';

    if ($filterStatus !== '') { $sql .= " AND a.status = ?"; $params[] = $filterStatus; $types .= 's'; }
    if ($filterDoctorId > 0)  { $sql .= " AND a.doctor_id = ?"; $params[] = $filterDoctorId; $types .= 'i'; }
    if ($filterDate !== '')   { $sql .= " AND a.appointment_date = ?"; $params[] = $filterDate; $types .= 's'; }
    if ($search !== '') {
        $sql .= " AND (p.name LIKE ? OR d.name LIKE ? OR a.reason LIKE ?)";
        $like = "%$search%";
        $params[] = $like; $params[] = $like; $params[] = $like; $types .= 'sss';
    }
    $sql .= " ORDER BY a.appointment_date DESC, a.time_slot ASC";

    $stmt = $db->prepare($sql);
    if ($types !== '') $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $appointments = $stmt->get_result();
    $stmt->close();
}

$docRes = $db->query("SELECT id, name FROM users WHERE role='doctor' ORDER BY name");

$statusColors = [
    'pending'   => ['bg'=>'#fef3c7','color'=>'#92400e'],
    'confirmed' => ['bg'=>'#dbeafe','color'=>'#1d4ed8'],
    'completed' => ['bg'=>'#d1fae5','color'=>'#065f46'],
    'cancelled' => ['bg'=>'#fee2e2','color'=>'#991b1b'],
    'no_show'   => ['bg'=>'#f3f4f6','color'=>'#374151'],
];

$pageTitle = t('all_appointments');
include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/header.php';
?>

<div class="d-flex">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <div class="main-content w-100">
        <div class="topbar">
            <div>
                <h5 class="mb-0 fw-bold" style="color:var(--primary);">
                    <i class="bi bi-calendar-check me-2"></i><?= t('all_appointments') ?>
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
                <div class="col-md-3">
                    <label class="form-label fw-semibold"><?= t('search') ?></label>
                    <input type="text" name="search" class="form-control form-control-neu"
                           value="<?= htmlspecialchars($search) ?>" placeholder="<?= t('patient') ?>, <?= t('doctor') ?>...">
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold"><?= t('status') ?></label>
                    <select name="status" class="form-control form-control-neu">
                        <option value=""><?= t('all') ?></option>
                        <?php foreach (['pending','confirmed','completed','cancelled','no_show'] as $st): ?>
                            <option value="<?= $st ?>" <?= $filterStatus===$st?'selected':'' ?>>
                                <?= t('status_'.$st) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold"><?= t('doctor') ?></label>
                    <select name="doctor_id" class="form-control form-control-neu">
                        <option value="0"><?= t('all_doctors') ?></option>
                        <?php while ($doc = $docRes->fetch_assoc()): ?>
                            <option value="<?= $doc['id'] ?>" <?= $filterDoctorId===$doc['id']?'selected':'' ?>>
                                Dr. <?= htmlspecialchars($doc['name']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold"><?= t('date') ?></label>
                    <input type="date" name="date" class="form-control form-control-neu"
                           value="<?= htmlspecialchars($filterDate) ?>">
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary-neu w-100"><i class="bi bi-search"></i></button>
                    <a href="/smart-clicnk/modules/admin/appointments.php" class="btn btn-secondary-neu w-100"><i class="bi bi-x-lg"></i></a>
                </div>
            </form>
        </div>

        <div class="neu-card p-4">
        <?php if (!$hasAppointments): ?>
            <div class="text-center py-5">
                <i class="bi bi-calendar-x" style="font-size:3rem;color:#94a3b8;"></i>
                <p class="text-muted mt-3"><?= t('no_records') ?></p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table neu-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th><?= t('patient') ?></th>
                            <th><?= t('doctor') ?></th>
                            <th><?= t('date') ?></th>
                            <th><?= t('time') ?></th>
                            <th><?= t('reason') ?></th>
                            <th><?= t('status') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php $i = 1; while ($a = $appointments->fetch_assoc()):
                        $sc = $statusColors[$a['status']] ?? ['bg'=>'#f1f5f9','color'=>'#475569'];
                    ?>
                        <tr>
                            <td><?= $i++ ?></td>
                            <td>
                                <span class="role-badge role-patient" style="font-size:.75rem;">P</span>
                                <?= htmlspecialchars($a['patient_name']) ?>
                            </td>
                            <td>
                                <span class="role-badge role-doctor" style="font-size:.75rem;">D</span>
                                <?= htmlspecialchars($a['doctor_name']) ?>
                            </td>
                            <td style="font-size:.87rem;"><?= date('d M Y', strtotime($a['appointment_date'])) ?></td>
                            <td style="color:var(--primary);font-weight:600;font-size:.87rem;">
                                <?= htmlspecialchars($a['time_slot']) ?>
                            </td>
                            <td style="font-size:.85rem;color:#64748b;max-width:140px;">
                                <?= htmlspecialchars($a['reason'] ?: '—') ?>
                            </td>
                            <td>
                                <span class="badge" style="background:<?= $sc['bg'] ?>;color:<?= $sc['color'] ?>;border-radius:20px;">
                                    <?= t('status_'.$a['status']) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    <?php if ($i === 1): ?>
                        <tr><td colspan="7" class="text-center py-4 text-muted"><?= t('no_records') ?></td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
        </div>
    </div>
</div>
<?php include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/footer.php'; ?>
