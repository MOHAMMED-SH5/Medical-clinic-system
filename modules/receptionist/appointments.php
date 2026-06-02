<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/session.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/database.php';
requireRole('receptionist');

$db    = getDB();
$uid   = (int)$_SESSION['user_id'];
$today = date('Y-m-d');
$message = '';

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['update_status'])) {
    $aid    = (int)$_POST['appt_id'];
    $status = $_POST['status'];
    $allowed= ['pending','confirmed','completed','cancelled','no_show'];
    if (in_array($status,$allowed,true)) {
        $stmt=$db->prepare("UPDATE appointments SET status=? WHERE id=?");
        $stmt->bind_param('si',$status,$aid); $stmt->execute(); $stmt->close();
    }
    header('Location: /smart-clicnk/modules/receptionist/appointments.php?updated=1'); exit;
}

$editAppt = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $stmt=$db->prepare("SELECT a.*, p.name AS patient_name, d.name AS doctor_name FROM appointments a JOIN users p ON p.id=a.patient_id JOIN users d ON d.id=a.doctor_id WHERE a.id=?");
    $stmt->bind_param('i',(int)$_GET['edit']); $stmt->execute();
    $editAppt=$stmt->get_result()->fetch_assoc(); $stmt->close();
}

$filterStatus = $_GET['status'] ?? '';
$filterDate   = $_GET['date']   ?? '';
$filterDoc    = (int)($_GET['doctor_id'] ?? 0);
$search       = trim($_GET['search'] ?? '');

$sql    = "SELECT a.*, p.name AS patient_name, d.name AS doctor_name, dp.specialization FROM appointments a JOIN users p ON p.id=a.patient_id JOIN users d ON d.id=a.doctor_id LEFT JOIN doctor_profiles dp ON dp.user_id=a.doctor_id WHERE 1=1";
$params = []; $types  = '';

if ($filterStatus!=='') { $sql.=" AND a.status=?"; $params[]=$filterStatus; $types.='s'; }
if ($filterDate!=='')   { $sql.=" AND a.appointment_date=?"; $params[]=$filterDate; $types.='s'; }
if ($filterDoc>0)        { $sql.=" AND a.doctor_id=?"; $params[]=$filterDoc; $types.='i'; }
if ($search!=='')       { $sql.=" AND (p.name LIKE ? OR d.name LIKE ? OR a.reason LIKE ?)"; $like="%$search%"; $params[]=$like;$params[]=$like;$params[]=$like; $types.='sss'; }
$sql.=" ORDER BY a.appointment_date DESC, a.time_slot ASC";

$stmt=$db->prepare($sql);
if ($types!=='') $stmt->bind_param($types,...$params);
$stmt->execute(); $appointments=$stmt->get_result(); $stmt->close();

$docList=$db->query("SELECT id,name FROM users WHERE role='doctor' AND is_active=1 ORDER BY name");
$statusColors=['pending'=>['bg'=>'#fef3c7','color'=>'#92400e'],'confirmed'=>['bg'=>'#dbeafe','color'=>'#1d4ed8'],'completed'=>['bg'=>'#d1fae5','color'=>'#065f46'],'cancelled'=>['bg'=>'#fee2e2','color'=>'#991b1b'],'no_show'=>['bg'=>'#f3f4f6','color'=>'#374151']];

$pageTitle=t('all_appointments');
include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/header.php';
?>
<div class="d-flex">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <div class="main-content w-100">
        <div class="topbar">
            <div>
                <h5 class="mb-0 fw-bold" style="color:#8b5cf6;"><i class="bi bi-calendar-check me-2"></i><?= t('all_appointments') ?></h5>
                <small class="text-muted"><?= t('welcome_back') ?>, <?= htmlspecialchars($_SESSION['name']) ?></small>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <?php include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/lang_switcher.php'; ?>
                <span class="role-badge role-receptionist"><?= t('receptionist') ?></span>
                <a href="/smart-clicnk/modules/receptionist/book_appointment.php" class="btn btn-primary-neu btn-sm"><i class="bi bi-plus-lg me-1"></i><?= t('book_new') ?></a>
            </div>
        </div>

        <?php if(isset($_GET['booked'])): ?><div class="alert alert-success alert-neu"><?= t('appt_booked') ?></div><?php endif; ?>
        <?php if(isset($_GET['updated'])): ?><div class="alert alert-success alert-neu"><?= t('status_updated') ?></div><?php endif; ?>

        <?php if($editAppt): ?>
        <div class="neu-card p-4 mb-4" style="border-left:4px solid #8b5cf6;">
            <h6 class="fw-bold mb-3"><i class="bi bi-pencil me-2" style="color:#8b5cf6;"></i><?= t('update_status') ?> — <?= htmlspecialchars($editAppt['patient_name']) ?></h6>
            <form method="POST" class="row g-3 align-items-end">
                <input type="hidden" name="appt_id" value="<?= $editAppt['id'] ?>">
                <div class="col-md-4">
                    <label class="form-label fw-semibold"><?= t('status') ?></label>
                    <select name="status" class="form-control form-control-neu">
                        <?php foreach(['pending','confirmed','completed','cancelled','no_show'] as $st): ?>
                        <option value="<?= $st ?>" <?= $editAppt['status']===$st?'selected':'' ?>><?= t('status_'.$st) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <button type="submit" name="update_status" class="btn btn-primary-neu w-100"><i class="bi bi-check-lg me-1"></i><?= t('update_status') ?></button>
                </div>
                <div class="col-md-4">
                    <a href="/smart-clicnk/modules/receptionist/appointments.php" class="btn btn-secondary-neu w-100"><i class="bi bi-x-lg me-1"></i><?= t('cancel') ?></a>
                </div>
            </form>
        </div>
        <?php endif; ?>

        <div class="neu-card p-3 mb-4">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label fw-semibold"><?= t('search') ?></label>
                    <input type="text" name="search" class="form-control form-control-neu" value="<?= htmlspecialchars($search) ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold"><?= t('status') ?></label>
                    <select name="status" class="form-control form-control-neu">
                        <option value=""><?= t('all') ?></option>
                        <?php foreach(['pending','confirmed','completed','cancelled','no_show'] as $st): ?>
                        <option value="<?= $st ?>" <?= $filterStatus===$st?'selected':'' ?>><?= t('status_'.$st) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold"><?= t('doctor_name') ?></label>
                    <select name="doctor_id" class="form-control form-control-neu">
                        <option value="0"><?= t('all_doctors') ?></option>
                        <?php while($doc=$docList->fetch_assoc()): ?>
                        <option value="<?= $doc['id'] ?>" <?= $filterDoc===(int)$doc['id']?'selected':'' ?>>Dr. <?= htmlspecialchars($doc['name']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold"><?= t('date') ?></label>
                    <input type="date" name="date" class="form-control form-control-neu" value="<?= htmlspecialchars($filterDate) ?>">
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary-neu w-100"><i class="bi bi-search"></i></button>
                    <a href="/smart-clicnk/modules/receptionist/appointments.php" class="btn btn-secondary-neu w-100"><i class="bi bi-x-lg"></i></a>
                </div>
            </form>
        </div>

        <div class="neu-card p-4">
            <div class="table-responsive">
                <table class="table neu-table align-middle mb-0">
                    <thead>
                        <tr><th>#</th><th><?= t('patient_name') ?></th><th><?= t('doctor_name') ?></th><th><?= t('date') ?></th><th><?= t('time') ?></th><th><?= t('reason') ?></th><th><?= t('status') ?></th><th><?= t('update_status') ?></th><th><?= t('edit') ?></th></tr>
                    </thead>
                    <tbody>
                    <?php $i=1; while($a=$appointments->fetch_assoc()):
                        $sc=$statusColors[$a['status']]??['bg'=>'#f1f5f9','color'=>'#475569'];
                        $isToday=($a['appointment_date']===$today);
                    ?>
                    <tr <?= $isToday?'style="background:rgba(139,92,246,.05);"':'' ?>>
                        <td><?= $i++ ?></td>
                        <td><?= htmlspecialchars($a['patient_name']) ?></td>
                        <td>Dr. <?= htmlspecialchars($a['doctor_name']) ?><br><small style="color:var(--secondary);"><?= htmlspecialchars($a['specialization']??'') ?></small></td>
                        <td style="font-size:.86rem;"><?= $isToday?'<span style="color:#8b5cf6;font-weight:700;">'.t('today').'</span>':date('d M Y',strtotime($a['appointment_date'])) ?></td>
                        <td style="color:#8b5cf6;font-weight:600;"><?= htmlspecialchars($a['time_slot']) ?></td>
                        <td style="font-size:.84rem;color:#64748b;max-width:120px;"><?= htmlspecialchars($a['reason']?:'—') ?></td>
                        <td><span class="badge" style="background:<?= $sc['bg'] ?>;color:<?= $sc['color'] ?>;border-radius:20px;"><?= t('status_'.$a['status']) ?></span></td>
                        <td>
                            <form method="POST" class="d-flex gap-1">
                                <input type="hidden" name="appt_id" value="<?= $a['id'] ?>">
                                <select name="status" class="form-control form-control-neu" style="font-size:.78rem;padding:.3rem .5rem;min-width:110px;">
                                    <?php foreach(['pending','confirmed','completed','cancelled','no_show'] as $st): ?>
                                    <option value="<?= $st ?>" <?= $a['status']===$st?'selected':'' ?>><?= t('status_'.$st) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" name="update_status" class="btn btn-sm" style="background:#8b5cf6;color:#fff;border-radius:8px;padding:.3rem .6rem;"><i class="bi bi-check-lg"></i></button>
                            </form>
                        </td>
                        <td><a href="?edit=<?= $a['id'] ?>" class="btn btn-sm" style="background:#e0f2fe;color:#0369a1;border-radius:8px;"><i class="bi bi-pencil"></i></a></td>
                    </tr>
                    <?php endwhile; ?>
                    <?php if($i===1): ?><tr><td colspan="9" class="text-center py-4 text-muted"><?= t('no_records') ?></td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/footer.php'; ?>
