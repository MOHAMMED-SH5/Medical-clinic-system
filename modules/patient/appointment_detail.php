<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/session.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/database.php';
requireRole('patient');

$db  = getDB();
$uid = (int)$_SESSION['user_id'];
$id  = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: /smart-clicnk/modules/patient/appointments.php'); exit; }

$stmt = $db->prepare("SELECT a.*, u.name AS doctor_name, u.email AS doctor_email, dp.specialization, dp.phone AS doctor_phone, dp.consultation_fee, dp.license_number FROM appointments a JOIN users u ON u.id=a.doctor_id LEFT JOIN doctor_profiles dp ON dp.user_id=a.doctor_id WHERE a.id=? AND a.patient_id=? LIMIT 1");
$stmt->bind_param('ii',$id,$uid); $stmt->execute();
$appt = $stmt->get_result()->fetch_assoc(); $stmt->close();
if (!$appt) { header('Location: /smart-clicnk/modules/patient/appointments.php'); exit; }

$today    = date('Y-m-d');
$isPast   = ($appt['appointment_date'] < $today);
$canCancel= in_array($appt['status'],['pending','confirmed'],true) && !$isPast;
$message  = '';

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['cancel']) && $canCancel) {
    $upd = $db->prepare("UPDATE appointments SET status='cancelled' WHERE id=? AND patient_id=?");
    $upd->bind_param('ii',$id,$uid); $upd->execute(); $upd->close();
    $appt['status']='cancelled'; $canCancel=false;
    $message=t('appt_cancelled');
}

$statusLabels=['pending'=>t('status_pending'),'confirmed'=>t('status_confirmed'),'completed'=>t('status_completed'),'cancelled'=>t('status_cancelled'),'no_show'=>t('status_no_show')];
$statusColors=['pending'=>['bg'=>'#fef3c7','color'=>'#92400e'],'confirmed'=>['bg'=>'#dbeafe','color'=>'#1d4ed8'],'completed'=>['bg'=>'#d1fae5','color'=>'#065f46'],'cancelled'=>['bg'=>'#fee2e2','color'=>'#991b1b'],'no_show'=>['bg'=>'#f3f4f6','color'=>'#374151']];
$sc=$statusColors[$appt['status']]??['bg'=>'#f1f5f9','color'=>'#475569'];
$slabel=$statusLabels[$appt['status']]??ucfirst($appt['status']);

$pageTitle=t('appt_detail');
include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/header.php';
?>
<div class="d-flex">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <div class="main-content w-100">
        <div class="topbar">
            <div>
                <h5 class="mb-0 fw-bold" style="color:#f59e0b;"><i class="bi bi-file-medical me-2"></i><?= t('appt_detail') ?></h5>
                <small class="text-muted">ID #<?= $id ?></small>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <?php include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/lang_switcher.php'; ?>
                <a href="/smart-clicnk/modules/patient/appointments.php" class="btn btn-primary-neu btn-sm"><i class="bi bi-arrow-<?= $DIR==='rtl'?'right':'left' ?> me-1"></i><?= t('back') ?></a>
            </div>
        </div>

        <?php if(isset($_GET['booked'])): ?>
        <div class="alert alert-success alert-neu"><i class="bi bi-check-circle me-2"></i><strong><?= t('appt_booked_confirm') ?></strong></div>
        <?php endif; ?>
        <?php if($message): ?><div class="alert alert-warning alert-neu"><?= htmlspecialchars($message) ?></div><?php endif; ?>

        <!-- Status banner -->
        <div class="p-4 rounded-3 mb-4 d-flex align-items-center gap-3" style="background:<?= $sc['bg'] ?>;box-shadow:var(--shadow-out);">
            <i class="bi bi-circle-fill" style="color:<?= $sc['color'] ?>;font-size:1.2rem;"></i>
            <div>
                <div class="fw-bold" style="color:<?= $sc['color'] ?>;font-size:1rem;"><?= $slabel ?></div>
                <small style="color:<?= $sc['color'] ?>;opacity:.7;"><?= date('D, d M Y',strtotime($appt['appointment_date'])) ?> — <?= htmlspecialchars($appt['time_slot']) ?></small>
            </div>
            <?php if($canCancel): ?>
            <form method="POST" class="ms-auto">
                <button type="submit" name="cancel" class="btn btn-sm" style="background:#fee2e2;color:#991b1b;border-radius:10px;" onclick="return confirm('<?= t('cancel_appt_confirm') ?>')">
                    <i class="bi bi-x-circle me-1"></i><?= t('cancel_appointment') ?>
                </button>
            </form>
            <?php endif; ?>
        </div>

        <div class="row g-4">
            <div class="col-md-6">
                <div class="neu-card p-4 h-100">
                    <h6 class="fw-bold mb-3"><i class="bi bi-calendar2-event me-2" style="color:var(--primary);"></i><?= t('appt_info') ?></h6>
                    <dl class="row mb-0">
                        <dt class="col-5 text-muted"><?= t('date') ?></dt>
                        <dd class="col-7 fw-semibold"><?= date('d M Y',strtotime($appt['appointment_date'])) ?></dd>
                        <dt class="col-5 text-muted"><?= t('time') ?></dt>
                        <dd class="col-7" style="color:var(--primary);font-weight:600;"><i class="bi bi-clock me-1"></i><?= htmlspecialchars($appt['time_slot']) ?></dd>
                        <dt class="col-5 text-muted"><?= t('reason') ?></dt>
                        <dd class="col-7"><?= htmlspecialchars($appt['reason']?:'—') ?></dd>
                        <dt class="col-5 text-muted"><?= t('consultation_fee') ?></dt>
                        <dd class="col-7"><?= $appt['consultation_fee']>0?'$'.number_format($appt['consultation_fee'],2):'—' ?></dd>
                        <dt class="col-5 text-muted"><?= t('joined') ?></dt>
                        <dd class="col-7 text-muted" style="font-size:.83rem;"><?= date('d M Y H:i',strtotime($appt['created_at'])) ?></dd>
                    </dl>
                    <?php if($appt['doctor_notes']): ?>
                    <div class="mt-3 p-3 rounded-3" style="background:var(--bg);box-shadow:var(--shadow-in);">
                        <div class="fw-semibold mb-1" style="font-size:.85rem;color:var(--secondary);"><i class="bi bi-journal-medical me-1"></i><?= t('doctor_notes') ?></div>
                        <p class="mb-0" style="font-size:.85rem;"><?= nl2br(htmlspecialchars($appt['doctor_notes'])) ?></p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-md-6">
                <div class="neu-card p-4 h-100">
                    <h6 class="fw-bold mb-3"><i class="bi bi-person-badge me-2" style="color:var(--secondary);"></i><?= t('doctor_info') ?></h6>
                    <div class="text-center mb-3">
                        <div style="width:70px;height:70px;border-radius:50%;background:linear-gradient(135deg,var(--secondary),#34d399);display:flex;align-items:center;justify-content:center;margin:0 auto 1rem;box-shadow:var(--shadow-out);">
                            <i class="bi bi-person-fill" style="font-size:1.8rem;color:#fff;"></i>
                        </div>
                        <h6 class="fw-bold">Dr. <?= htmlspecialchars($appt['doctor_name']) ?></h6>
                        <span style="color:var(--secondary);font-size:.85rem;"><?= htmlspecialchars($appt['specialization']?:'General Medicine') ?></span>
                    </div>
                    <dl class="row mb-3">
                        <?php if($appt['doctor_email']): ?><dt class="col-5 text-muted"><?= t('email') ?></dt><dd class="col-7" style="font-size:.85rem;"><?= htmlspecialchars($appt['doctor_email']) ?></dd><?php endif; ?>
                        <?php if($appt['doctor_phone']): ?><dt class="col-5 text-muted"><?= t('phone') ?></dt><dd class="col-7" style="font-size:.85rem;"><?= htmlspecialchars($appt['doctor_phone']) ?></dd><?php endif; ?>
                        <?php if($appt['license_number']): ?><dt class="col-5 text-muted"><?= t('brand_name') ?></dt><dd class="col-7" style="font-size:.85rem;"><?= htmlspecialchars($appt['license_number']) ?></dd><?php endif; ?>
                    </dl>
                    <a href="/smart-clicnk/modules/patient/book_appointment.php?doctor_id=<?= $appt['doctor_id'] ?>" class="btn btn-secondary-neu btn-sm w-100">
                        <i class="bi bi-calendar-plus me-1"></i><?= t('book_appointment') ?>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/footer.php'; ?>
