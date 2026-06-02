<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/session.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/database.php';
requireRole('patient');

$db  = getDB();
$uid = (int)$_SESSION['user_id'];
$today = date('Y-m-d');
$message = '';

if (isset($_GET['cancel']) && is_numeric($_GET['cancel'])) {
    $aid = (int)$_GET['cancel'];
    $stmt = $db->prepare("UPDATE appointments SET status='cancelled' WHERE id=? AND patient_id=? AND status IN('pending','confirmed')");
    $stmt->bind_param('ii',$aid,$uid); $stmt->execute(); $stmt->close();
    $message = t('appt_cancelled');
}

$filterStatus = $_GET['status'] ?? '';
$filterDate   = $_GET['date'] ?? '';

$sql    = "SELECT a.*, u.name AS doctor_name, dp.specialization FROM appointments a JOIN users u ON u.id=a.doctor_id LEFT JOIN doctor_profiles dp ON dp.user_id=a.doctor_id WHERE a.patient_id=?";
$params = [$uid];
$types  = 'i';

if ($filterStatus !== '') { $sql .= " AND a.status=?"; $params[]=$filterStatus; $types.='s'; }
if ($filterDate   !== '') { $sql .= " AND a.appointment_date=?"; $params[]=$filterDate; $types.='s'; }
$sql .= " ORDER BY a.appointment_date DESC, a.time_slot ASC";

$stmt = $db->prepare($sql);
$stmt->bind_param($types,...$params); $stmt->execute();
$appointments = $stmt->get_result(); $stmt->close();

$statusColors=['pending'=>['bg'=>'#fef3c7','color'=>'#92400e'],'confirmed'=>['bg'=>'#dbeafe','color'=>'#1d4ed8'],'completed'=>['bg'=>'#d1fae5','color'=>'#065f46'],'cancelled'=>['bg'=>'#fee2e2','color'=>'#991b1b'],'no_show'=>['bg'=>'#f3f4f6','color'=>'#374151']];

$pageTitle = t('my_appointments');
include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/header.php';
?>
<div class="d-flex">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <div class="main-content w-100">
        <div class="topbar">
            <div>
                <h5 class="mb-0 fw-bold" style="color:#f59e0b;"><i class="bi bi-calendar-check me-2"></i><?= t('my_appointments') ?></h5>
                <small class="text-muted"><?= t('welcome_back') ?>, <?= htmlspecialchars($_SESSION['name']) ?></small>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <?php include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/lang_switcher.php'; ?>
                <span class="role-badge role-patient"><?= t('patient') ?></span>
                <a href="/smart-clicnk/modules/patient/book_appointment.php" class="btn btn-primary-neu btn-sm"><i class="bi bi-plus-lg me-1"></i><?= t('book_new') ?></a>
            </div>
        </div>

        <?php if($message): ?>
        <div class="alert alert-success alert-neu"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <!-- Tabs -->
        <div class="d-flex gap-2 mb-4 flex-wrap align-items-center">
            <?php foreach([''=> 'All','pending'=>'Pending','confirmed'=>'Confirmed','completed'=>'Completed','cancelled'=>'Cancelled'] as $val=>$label): ?>
            <a href="?status=<?= $val ?>" class="btn btn-sm" style="<?= $filterStatus===$val?'background:linear-gradient(135deg,var(--primary),#38bdf8);color:#fff;':'background:var(--card-bg);color:var(--text);' ?>border-radius:12px;box-shadow:var(--shadow-out);">
                <?= $label ?>
            </a>
            <?php endforeach; ?>
            <form method="GET" class="ms-auto d-flex gap-2">
                <input type="hidden" name="status" value="<?= htmlspecialchars($filterStatus) ?>">
                <input type="date" name="date" class="form-control form-control-neu" style="font-size:.83rem;padding:.4rem .8rem;" value="<?= htmlspecialchars($filterDate) ?>">
                <button type="submit" class="btn btn-primary-neu btn-sm"><i class="bi bi-search"></i></button>
                <?php if($filterDate): ?><a href="?status=<?= $filterStatus ?>" class="btn btn-sm" style="background:var(--card-bg);box-shadow:var(--shadow-out);border-radius:12px;"><i class="bi bi-x-lg"></i></a><?php endif; ?>
            </form>
        </div>

        <?php if($appointments->num_rows===0): ?>
        <div class="neu-card p-5 text-center">
            <i class="bi bi-calendar-x" style="font-size:3rem;color:#94a3b8;"></i>
            <p class="text-muted mt-3">No appointments found.</p>
            <a href="/smart-clicnk/modules/patient/book_appointment.php" class="btn btn-primary-neu"><i class="bi bi-plus-lg me-1"></i>Book an Appointment</a>
        </div>
        <?php else: ?>
        <div class="d-flex flex-column gap-3">
            <?php while($a=$appointments->fetch_assoc()):
                $sc=$statusColors[$a['status']]??['bg'=>'#f1f5f9','color'=>'#475569'];
                $isPast=($a['appointment_date']<$today);
                $isToday=($a['appointment_date']===$today);
                $canCancel=in_array($a['status'],['pending','confirmed'],true)&&!$isPast;
            ?>
            <div class="neu-card p-4">
                <div class="row align-items-center g-3">
                    <div class="col-auto">
                        <div style="width:50px;height:50px;border-radius:14px;background:linear-gradient(135deg,var(--secondary),#34d399);display:flex;align-items:center;justify-content:center;box-shadow:var(--shadow-out);">
                            <i class="bi bi-person-fill" style="font-size:1.4rem;color:#fff;"></i>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="fw-bold">Dr. <?= htmlspecialchars($a['doctor_name']) ?></div>
                        <div style="color:var(--secondary);font-size:.82rem;"><?= htmlspecialchars($a['specialization']?:'General Medicine') ?></div>
                        <?php if($a['reason']): ?><div class="text-muted" style="font-size:.78rem;"><i class="bi bi-chat-text me-1"></i><?= htmlspecialchars($a['reason']) ?></div><?php endif; ?>
                    </div>
                    <div class="col-md-3">
                        <div class="fw-semibold" style="color:var(--primary);">
                            <i class="bi bi-calendar3 me-1"></i>
                            <?= $isToday?'<span style="color:#10b981;font-weight:700;">Today</span>':date('D, d M Y',strtotime($a['appointment_date'])) ?>
                        </div>
                        <div style="color:#64748b;font-size:.85rem;"><i class="bi bi-clock me-1"></i><?= htmlspecialchars($a['time_slot']) ?></div>
                    </div>
                    <div class="col-md-2">
                        <span class="badge" style="background:<?= $sc['bg'] ?>;color:<?= $sc['color'] ?>;border-radius:20px;padding:.4rem .9rem;"><?= ucfirst(str_replace('_',' ',$a['status'])) ?></span>
                    </div>
                    <div class="col-md-2 d-flex gap-2 justify-content-md-end">
                        <a href="/smart-clicnk/modules/patient/appointment_detail.php?id=<?= $a['id'] ?>" class="btn btn-sm" style="background:#e0f2fe;color:#0369a1;border-radius:8px;"><i class="bi bi-eye"></i></a>
                        <?php if($canCancel): ?>
                        <a href="?cancel=<?= $a['id'] ?>&status=<?= $filterStatus ?>" class="btn btn-sm" style="background:#fee2e2;color:#991b1b;border-radius:8px;" onclick="return confirm('Cancel this appointment?')"><i class="bi bi-x-lg"></i></a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/footer.php'; ?>

