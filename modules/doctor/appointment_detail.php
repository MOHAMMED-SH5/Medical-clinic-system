<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/session.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/database.php';
requireRole('doctor');

$db  = getDB();
$uid = (int)$_SESSION['user_id'];
$id  = (int)($_GET['id'] ?? 0);

if ($id === 0) { header('Location: /smart-clicnk/modules/doctor/appointments.php'); exit; }

$stmt = $db->prepare("SELECT a.*, u.name AS patient_name, u.email AS patient_email
    FROM appointments a JOIN users u ON u.id = a.patient_id
    WHERE a.id = ? AND a.doctor_id = ? LIMIT 1");
$stmt->bind_param('ii', $id, $uid);
$stmt->execute();
$appt = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$appt) { header('Location: /smart-clicnk/modules/doctor/appointments.php'); exit; }

$message = ''; $msgType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $notes     = trim($_POST['doctor_notes'] ?? '');
    $newStatus = $_POST['status'] ?? $appt['status'];
    $allowed   = ['pending','confirmed','completed','cancelled','no_show'];
    if (!in_array($newStatus, $allowed, true)) $newStatus = $appt['status'];

    $upd = $db->prepare("UPDATE appointments SET doctor_notes=?, status=? WHERE id=? AND doctor_id=?");
    $upd->bind_param('ssii', $notes, $newStatus, $id, $uid);
    $upd->execute(); $upd->close();

    $message = t('appt_updated_success');
    $appt['doctor_notes'] = $notes;
    $appt['status']       = $newStatus;
}

$statusColors = [
    'pending'   => ['bg'=>'#fef3c7','color'=>'#92400e'],
    'confirmed' => ['bg'=>'#dbeafe','color'=>'#1d4ed8'],
    'completed' => ['bg'=>'#d1fae5','color'=>'#065f46'],
    'cancelled' => ['bg'=>'#fee2e2','color'=>'#991b1b'],
    'no_show'   => ['bg'=>'#f3f4f6','color'=>'#374151'],
];
$sc = $statusColors[$appt['status']] ?? ['bg'=>'#f1f5f9','color'=>'#475569'];

$pageTitle = t('appt_detail');
include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/header.php';
?>

<div class="d-flex">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <div class="main-content w-100">
        <div class="topbar">
            <div>
                <h5 class="mb-0 fw-bold" style="color:var(--secondary);">
                    <i class="bi bi-file-medical me-2"></i><?= t('appt_detail') ?>
                </h5>
                <small class="text-muted"><?= t('welcome_back') ?>, Dr. <?= htmlspecialchars($_SESSION['name']) ?></small>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <?php include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/lang_switcher.php'; ?>
                <a href="/smart-clicnk/modules/doctor/appointments.php" class="btn btn-primary-neu btn-sm">
                    <i class="bi bi-arrow-<?= $LANG==='ar'?'right':'left' ?> me-1"></i><?= t('back') ?>
                </a>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success alert-neu"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-md-6">
                <div class="neu-card p-4 h-100">
                    <h6 class="fw-bold mb-3"><i class="bi bi-calendar2-check me-2" style="color:var(--primary);"></i><?= t('appt_info') ?></h6>
                    <dl class="row mb-0">
                        <dt class="col-sm-5 text-muted"><?= t('date') ?></dt>
                        <dd class="col-sm-7 fw-semibold"><?= date('d M Y', strtotime($appt['appointment_date'])) ?></dd>

                        <dt class="col-sm-5 text-muted"><?= t('time') ?></dt>
                        <dd class="col-sm-7" style="color:var(--primary);font-weight:600;">
                            <i class="bi bi-clock me-1"></i><?= htmlspecialchars($appt['time_slot']) ?>
                        </dd>

                        <dt class="col-sm-5 text-muted"><?= t('reason') ?></dt>
                        <dd class="col-sm-7"><?= htmlspecialchars($appt['reason'] ?: '—') ?></dd>

                        <dt class="col-sm-5 text-muted"><?= t('status') ?></dt>
                        <dd class="col-sm-7">
                            <span class="badge" style="background:<?= $sc['bg'] ?>;color:<?= $sc['color'] ?>;border-radius:20px;">
                                <?= t('status_'.$appt['status']) ?>
                            </span>
                        </dd>
                    </dl>
                </div>
            </div>

            <div class="col-md-6">
                <div class="neu-card p-4 h-100">
                    <h6 class="fw-bold mb-3"><i class="bi bi-person-circle me-2" style="color:var(--secondary);"></i><?= t('patient_info') ?></h6>
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div style="width:56px;height:56px;border-radius:50%;background:linear-gradient(135deg,#f59e0b,#fbbf24);display:flex;align-items:center;justify-content:center;box-shadow:var(--shadow-out);">
                            <i class="bi bi-person-fill" style="font-size:1.6rem;color:#fff;"></i>
                        </div>
                        <div>
                            <div class="fw-bold"><?= htmlspecialchars($appt['patient_name']) ?></div>
                            <div class="text-muted" style="font-size:.85rem;"><?= htmlspecialchars($appt['patient_email']) ?></div>
                        </div>
                    </div>
                    <a href="/smart-clicnk/modules/doctor/patients.php" class="btn btn-secondary-neu btn-sm">
                        <i class="bi bi-people me-1"></i><?= t('view_all_patients') ?>
                    </a>
                </div>
            </div>

            <div class="col-12">
                <div class="neu-card p-4">
                    <h6 class="fw-bold mb-3"><i class="bi bi-pencil-square me-2" style="color:var(--primary);"></i><?= t('update_status') ?></h6>
                    <form method="POST" novalidate>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label fw-semibold"><?= t('status') ?></label>
                                <select name="status" class="form-control form-control-neu">
                                    <?php foreach (['pending','confirmed','completed','cancelled','no_show'] as $st): ?>
                                        <option value="<?= $st ?>" <?= $appt['status']===$st?'selected':'' ?>><?= t('status_'.$st) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label fw-semibold"><?= t('doctor_notes') ?></label>
                                <textarea name="doctor_notes" class="form-control form-control-neu" rows="3"><?= htmlspecialchars($appt['doctor_notes'] ?? '') ?></textarea>
                            </div>
                        </div>
                        <div class="mt-3">
                            <button type="submit" class="btn btn-primary-neu">
                                <i class="bi bi-save me-1"></i><?= t('save_changes') ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/footer.php'; ?>
