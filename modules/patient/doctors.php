<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/session.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/database.php';
requireRole('patient');

$db     = getDB();
$search = trim($_GET['search'] ?? '');
$spec   = trim($_GET['specialization'] ?? '');

$specRes = $db->query("SELECT DISTINCT specialization FROM doctor_profiles WHERE specialization != '' ORDER BY specialization");

$sql = "SELECT u.id, u.name, dp.specialization, dp.bio, dp.experience_years, dp.consultation_fee, dp.available_days, COUNT(a.id) AS total_patients FROM users u LEFT JOIN doctor_profiles dp ON dp.user_id=u.id LEFT JOIN appointments a ON a.doctor_id=u.id AND a.status='completed' WHERE u.role='doctor' AND u.is_active=1";
$params=[]; $types='';

if ($search!=='') { $sql.=" AND (u.name LIKE ? OR dp.specialization LIKE ?)"; $like="%$search%"; $params[]=$like; $params[]=$like; $types.='ss'; }
if ($spec!=='')   { $sql.=" AND dp.specialization=?"; $params[]=$spec; $types.='s'; }
$sql.=" GROUP BY u.id ORDER BY u.name";

$stmt=$db->prepare($sql);
if ($types!=='') $stmt->bind_param($types,...$params);
$stmt->execute(); $doctors=$stmt->get_result(); $stmt->close();

$pageTitle=t('find_doctors');
include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/header.php';
?>
<div class="d-flex">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <div class="main-content w-100">
        <div class="topbar">
            <div>
                <h5 class="mb-0 fw-bold" style="color:#f59e0b;"><i class="bi bi-heart-pulse me-2"></i><?= t('find_doctors') ?></h5>
                <small class="text-muted"><?= t('welcome_back') ?>, <?= htmlspecialchars($_SESSION['name']) ?></small>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <?php include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/lang_switcher.php'; ?>
                <span class="role-badge role-patient"><?= t('patient') ?></span>
            </div>
        </div>
        <div class="neu-card p-3 mb-4">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label class="form-label fw-semibold"><?= t('search') ?></label>
                    <input type="text" name="search" class="form-control form-control-neu" value="<?= htmlspecialchars($search) ?>" placeholder="<?= t('doctor_search_ph') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold"><?= t('specialization') ?></label>
                    <select name="specialization" class="form-control form-control-neu">
                        <option value=""><?= t('all_specializations') ?></option>
                        <?php while($row=$specRes->fetch_assoc()): ?>
                        <option value="<?= htmlspecialchars($row['specialization']) ?>" <?= $spec===$row['specialization']?'selected':'' ?>><?= htmlspecialchars($row['specialization']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary-neu w-100"><i class="bi bi-search me-1"></i><?= t('search') ?></button>
                    <a href="/smart-clicnk/modules/patient/doctors.php" class="btn btn-secondary-neu w-100"><i class="bi bi-x-lg"></i></a>
                </div>
            </form>
        </div>

        <?php if($doctors->num_rows===0): ?>
        <div class="neu-card p-5 text-center"><i class="bi bi-heart-pulse" style="font-size:3rem;color:#94a3b8;"></i><p class="text-muted mt-3"><?= t('no_doctors_found') ?></p></div>
        <?php else: ?>
        <div class="row g-4">
            <?php while($d=$doctors->fetch_assoc()): ?>
            <div class="col-md-6 col-xl-4">
                <div class="neu-card p-4 h-100 d-flex flex-column">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div style="width:60px;height:60px;border-radius:50%;background:linear-gradient(135deg,var(--secondary),#34d399);display:flex;align-items:center;justify-content:center;box-shadow:var(--shadow-out);flex-shrink:0;">
                            <i class="bi bi-person-fill" style="font-size:1.6rem;color:#fff;"></i>
                        </div>
                        <div>
                            <div class="fw-bold">Dr. <?= htmlspecialchars($d['name']) ?></div>
                            <div style="color:var(--secondary);font-size:.84rem;font-weight:600;"><?= htmlspecialchars($d['specialization']?:'General Medicine') ?></div>
                        </div>
                    </div>
                    <div class="row g-2 text-center mb-3">
                        <div class="col-4"><div class="neu-card-inset p-2"><div class="fw-bold" style="color:var(--primary);"><?= (int)$d['experience_years'] ?></div><div style="font-size:.7rem;color:#64748b;"><?= t('experience') ?></div></div></div>
                        <div class="col-4"><div class="neu-card-inset p-2"><div class="fw-bold" style="color:var(--secondary);"><?= $d['total_patients'] ?></div><div style="font-size:.7rem;color:#64748b;"><?= t('patients') ?></div></div></div>
                        <div class="col-4"><div class="neu-card-inset p-2"><div class="fw-bold" style="color:#f59e0b;">$<?= number_format((float)$d['consultation_fee'],0) ?></div><div style="font-size:.7rem;color:#64748b;"><?= t('fee') ?></div></div></div>
                    </div>
                    <?php if($d['bio']): ?>
                    <p style="font-size:.82rem;color:#64748b;flex-grow:1;"><?= htmlspecialchars(mb_substr($d['bio'],0,110)) ?><?= mb_strlen($d['bio'])>110?'...':'' ?></p>
                    <?php else: ?><div class="flex-grow-1"></div><?php endif; ?>
                    <?php if($d['available_days']): ?>
                    <div class="mb-3">
                        <small class="text-muted fw-semibold"><?= t('available') ?>:</small>
                        <div class="d-flex flex-wrap gap-1 mt-1">
                            <?php foreach(explode(',',$d['available_days']) as $day): ?>
                            <span class="badge" style="background:#dbeafe;color:#1d4ed8;border-radius:6px;font-size:.73rem;"><?= trim($day) ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    <a href="/smart-clicnk/modules/patient/book_appointment.php?doctor_id=<?= $d['id'] ?>" class="btn btn-primary-neu w-100 mt-auto">
                        <i class="bi bi-calendar-plus me-1"></i><?= t('book_appointment') ?>
                    </a>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/footer.php'; ?>
