<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/session.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/database.php';
requireRole('doctor');

$db  = getDB();
$uid = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $apptId    = (int)$_POST['appt_id'];
    $newStatus = $_POST['status'];
    $allowed   = ['pending','confirmed','completed','cancelled','no_show'];
    if (in_array($newStatus, $allowed, true)) {
        $stmt = $db->prepare("UPDATE appointments SET status=? WHERE id=? AND doctor_id=?");
        $stmt->bind_param('sii', $newStatus, $apptId, $uid);
        $stmt->execute(); $stmt->close();
    }
    header('Location: /smart-clicnk/modules/doctor/appointments.php?updated=1');
    exit;
}

$filterStatus = $_GET['status'] ?? '';
$filterDate   = $_GET['date'] ?? '';
$search       = trim($_GET['search'] ?? '');

$sql    = "SELECT a.*, u.name AS patient_name, u.email AS patient_email
    FROM appointments a JOIN users u ON u.id = a.patient_id WHERE a.doctor_id = ?";
$params = [$uid]; $types = 'i';

if ($filterStatus !== '') { $sql .= " AND a.status = ?"; $params[] = $filterStatus; $types .= 's'; }
if ($filterDate !== '')   { $sql .= " AND a.appointment_date = ?"; $params[] = $filterDate; $types .= 's'; }
if ($search !== '') {
    $sql .= " AND (u.name LIKE ? OR u.email LIKE ? OR a.reason LIKE ?)";
    $like = "%$search%";
    $params[] = $like; $params[] = $like; $params[] = $like; $types .= 'sss';
}
$sql .= " ORDER BY a.appointment_date DESC, a.time_slot ASC";

$stmt = $db->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$appointments = $stmt->get_result();
$stmt->close();

$statusColors = [
    'pending'   => ['bg'=>'#fef3c7','color'=>'#92400e'],
    'confirmed' => ['bg'=>'#dbeafe','color'=>'#1d4ed8'],
    'completed' => ['bg'=>'#d1fae5','color'=>'#065f46'],
    'cancelled' => ['bg'=>'#fee2e2','color'=>'#991b1b'],
    'no_show'   => ['bg'=>'#f3f4f6','color'=>'#374151'],
];

$pageTitle = t('my_appointments');
include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/header.php';
?>

<div class="d-flex">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <div class="main-content w-100">
        <div class="topbar">
            <div>
                <h5 class="mb-0 fw-bold" style="color:var(--secondary);">
                    <i class="bi bi-calendar-check me-2"></i><?= t('my_appointments') ?>
                </h5>
                <small class="text-muted"><?= t('welcome_back') ?>, Dr. <?= htmlspecialchars($_SESSION['name']) ?></small>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <?php include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/lang_switcher.php'; ?>
                <span class="role-badge role-doctor"><?= t('doctor') ?></span>
            </div>
        </div>

        <?php if (isset($_GET['updated'])): ?>
            <div class="alert alert-success alert-neu"><?= t('appt_updated') ?></div>
        <?php endif; ?>

        <div class="neu-card p-3 mb-4">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label fw-semibold"><?= t('search') ?></label>
                    <input type="text" name="search" class="form-control form-control-neu"
                           value="<?= htmlspecialchars($search) ?>" placeholder="<?= t('patient') ?>...">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold"><?= t('status') ?></label>
                    <select name="status" class="form-control form-control-neu">
                        <option value=""><?= t('all_statuses') ?></option>
                        <?php foreach (['pending','confirmed','completed','cancelled','no_show'] as $st): ?>
                            <option value="<?= $st ?>" <?= $filterStatus===$st?'selected':'' ?>><?= t('status_'.$st) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold"><?= t('date') ?></label>
                    <input type="date" name="date" class="form-control form-control-neu" value="<?= htmlspecialchars($filterDate) ?>">
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary-neu w-100"><i class="bi bi-search"></i></button>
                    <a href="/smart-clicnk/modules/doctor/appointments.php" class="btn btn-secondary-neu w-100"><i class="bi bi-x-lg"></i></a>
                </div>
            </form>
        </div>

        <div class="neu-card p-4">
            <div class="table-responsive">
                <table class="table neu-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th><?= t('patient') ?></th>
                            <th><?= t('date') ?></th>
                            <th><?= t('time') ?></th>
                            <th><?= t('reason') ?></th>
                            <th><?= t('status') ?></th>
                            <th><?= t('update_status') ?></th>
                            <th><?= t('actions') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php $i = 1; while ($a = $appointments->fetch_assoc()):
                        $sc = $statusColors[$a['status']] ?? ['bg'=>'#f1f5f9','color'=>'#475569'];
                        $apptDate = new DateTime($a['appointment_date']);
                        $todayDt  = new DateTime(date('Y-m-d'));
                        $diff     = $todayDt->diff($apptDate);
                        $isToday  = ($diff->days === 0 && !$diff->invert);
                    ?>
                        <tr>
                            <td><?= $i++ ?></td>
                            <td>
                                <i class="bi bi-person-circle me-1" style="color:var(--secondary);"></i>
                                <?= htmlspecialchars($a['patient_name']) ?><br>
                                <small class="text-muted"><?= htmlspecialchars($a['patient_email']) ?></small>
                            </td>
                            <td style="font-size:.87rem;">
                                <?= $apptDate->format('d M Y') ?>
                                <?php if ($isToday): ?>
                                    <span class="badge ms-1" style="background:var(--primary);color:#fff;border-radius:8px;font-size:.7rem;"><?= t('today') ?></span>
                                <?php endif; ?>
                            </td>
                            <td style="color:var(--primary);font-weight:600;">
                                <i class="bi bi-clock me-1"></i><?= htmlspecialchars($a['time_slot']) ?>
                            </td>
                            <td style="font-size:.86rem;color:#64748b;max-width:140px;"><?= htmlspecialchars($a['reason'] ?: '—') ?></td>
                            <td>
                                <span class="badge" style="background:<?= $sc['bg'] ?>;color:<?= $sc['color'] ?>;border-radius:20px;">
                                    <?= t('status_'.$a['status']) ?>
                                </span>
                            </td>
                            <td>
                                <form method="POST" class="d-flex gap-1 align-items-center">
                                    <input type="hidden" name="appt_id" value="<?= $a['id'] ?>">
                                    <select name="status" class="form-control form-control-neu" style="font-size:.8rem;padding:.3rem .6rem;min-width:110px;">
                                        <?php foreach (['pending','confirmed','completed','cancelled','no_show'] as $st): ?>
                                            <option value="<?= $st ?>" <?= $a['status']===$st?'selected':'' ?>><?= t('status_'.$st) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" name="update_status" class="btn btn-sm"
                                            style="background:var(--primary);color:#fff;border-radius:8px;padding:.3rem .6rem;">
                                        <i class="bi bi-check-lg"></i>
                                    </button>
                                </form>
                            </td>
                            <td>
                                <a href="/smart-clicnk/modules/doctor/appointment_detail.php?id=<?= $a['id'] ?>"
                                   class="btn btn-sm" style="background:#e0f2fe;color:#0369a1;border-radius:8px;">
                                    <i class="bi bi-eye"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    <?php if ($i === 1): ?>
                        <tr><td colspan="8" class="text-center py-4 text-muted"><?= t('no_records') ?></td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/footer.php'; ?>
