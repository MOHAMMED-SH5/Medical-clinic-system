<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/session.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/database.php';
requireRole('patient');

$db  = getDB();
$uid = (int)$_SESSION['user_id'];
$error = '';

$timeSlots = ['08:00 AM','08:30 AM','09:00 AM','09:30 AM','10:00 AM','10:30 AM','11:00 AM','11:30 AM','12:00 PM','12:30 PM','01:00 PM','01:30 PM','02:00 PM','02:30 PM','03:00 PM','03:30 PM','04:00 PM','04:30 PM','05:00 PM','05:30 PM'];

$doctors = $db->query("SELECT u.id, u.name, dp.specialization, dp.consultation_fee, dp.available_days, dp.experience_years FROM users u LEFT JOIN doctor_profiles dp ON dp.user_id=u.id WHERE u.role='doctor' AND u.is_active=1 ORDER BY u.name");

$selectedDoctorId = (int)($_POST['doctor_id'] ?? $_GET['doctor_id'] ?? 0);
$selectedDate     = $_POST['appointment_date'] ?? '';
$bookedSlots      = [];

if ($selectedDoctorId > 0 && $selectedDate !== '') {
    $stmt = $db->prepare("SELECT time_slot FROM appointments WHERE doctor_id=? AND appointment_date=? AND status NOT IN('cancelled','no_show')");
    $stmt->bind_param('is',$selectedDoctorId,$selectedDate); $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) $bookedSlots[] = $row['time_slot'];
    $stmt->close();
}

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['book'])) {
    $doctorId = (int)($_POST['doctor_id'] ?? 0);
    $date     = trim($_POST['appointment_date'] ?? '');
    $slot     = trim($_POST['time_slot'] ?? '');
    $reason   = trim($_POST['reason'] ?? '');

    if (!$doctorId || !$date || !$slot) {
        $error = t('fill_all_fields');
    } elseif (strtotime($date) < strtotime(date('Y-m-d'))) {
        $error = t('select_date');
    } else {
        $chk = $db->prepare("SELECT id FROM appointments WHERE doctor_id=? AND appointment_date=? AND time_slot=? AND status NOT IN('cancelled','no_show') LIMIT 1");
        $chk->bind_param('iss',$doctorId,$date,$slot); $chk->execute(); $chk->store_result();
        if ($chk->num_rows > 0) {
            $error = t('no_slots');
            $chk->close();
        } else {
            $chk->close();
            $ins = $db->prepare("INSERT INTO appointments (patient_id,doctor_id,appointment_date,time_slot,reason,status,created_by) VALUES (?,?,?,?,?,'pending',?)");
            $ins->bind_param('iisssi',$uid,$doctorId,$date,$slot,$reason,$uid);
            if ($ins->execute()) {
                $newId = $db->insert_id; $ins->close();
                header('Location: /smart-clicnk/modules/patient/appointment_detail.php?id='.$newId.'&booked=1');
                exit;
            }
            $ins->close();
            $error = t('fill_all_fields');
        }
    }
}

// Find selected doctor info
$selDoc = null;
if ($selectedDoctorId > 0) {
    $doctors->data_seek(0);
    while ($d = $doctors->fetch_assoc()) {
        if ((int)$d['id'] === $selectedDoctorId) { $selDoc = $d; break; }
    }
    $doctors->data_seek(0);
}

$pageTitle = t('book_appointment');
include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/header.php';
?>
<div class="d-flex">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <div class="main-content w-100">
        <div class="topbar">
            <div>
                <h5 class="mb-0 fw-bold" style="color:#f59e0b;"><i class="bi bi-calendar-plus me-2"></i><?= t('book_appointment') ?></h5>
                <small class="text-muted"><?= t('welcome_back') ?>, <?= htmlspecialchars($_SESSION['name']) ?></small>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <?php include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/lang_switcher.php'; ?>
                <span class="role-badge role-patient"><?= t('patient') ?></span>
            </div>
        </div>

        <?php if($error): ?>
        <div class="alert alert-danger alert-neu"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-7">
                <div class="neu-card p-4">
                    <h6 class="fw-bold mb-4"><i class="bi bi-pencil-square me-2" style="color:var(--primary);"></i><?= t('appointment_details') ?></h6>
                    <form method="POST" novalidate>
                        <!-- Doctor -->
                        <div class="mb-4">
                            <label class="form-label fw-semibold"><?= t('doctor_name') ?> <span class="text-danger">*</span></label>
                            <select name="doctor_id" class="form-control form-control-neu" required onchange="this.form.submit()">
                                <option value=""><?= t('select_doctor') ?></option>
                                <?php while($doc=$doctors->fetch_assoc()): ?>
                                <option value="<?= $doc['id'] ?>" <?= $selectedDoctorId===(int)$doc['id']?'selected':'' ?>>
                                    Dr. <?= htmlspecialchars($doc['name']) ?><?= $doc['specialization']?' — '.htmlspecialchars($doc['specialization']):'' ?><?= $doc['consultation_fee']?' ($'.number_format($doc['consultation_fee'],0).')':'' ?>
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <!-- Date -->
                        <div class="mb-4">
                            <label class="form-label fw-semibold"><?= t('date') ?> <span class="text-danger">*</span></label>
                            <input type="date" name="appointment_date" class="form-control form-control-neu"
                                   value="<?= htmlspecialchars($selectedDate) ?>" min="<?= date('Y-m-d') ?>" required onchange="this.form.submit()">
                        </div>
                        <!-- Time slots -->
                        <div class="mb-4">
                            <label class="form-label fw-semibold"><?= t('time_slot') ?> <span class="text-danger">*</span></label>
                            <div class="row g-2">
                                <?php foreach($timeSlots as $slot):
                                    $isBooked=in_array($slot,$bookedSlots,true);
                                    $isSelected=(($_POST['time_slot']??'')===$slot);
                                ?>
                                <div class="col-4 col-md-3">
                                    <label class="d-block text-center p-2 rounded-3"
                                           style="cursor:<?= $isBooked?'not-allowed':'pointer' ?>;
                                                  background:<?= $isBooked?'#fee2e2':($isSelected?'linear-gradient(135deg,var(--primary),#38bdf8)':'var(--bg)') ?>;
                                                  color:<?= $isBooked?'#991b1b':($isSelected?'#fff':'var(--text)') ?>;
                                                  box-shadow:var(--shadow-out);font-size:.8rem;font-weight:600;
                                                  opacity:<?= $isBooked?.6:1 ?>;">
                                        <input type="radio" name="time_slot" value="<?= $slot ?>" class="d-none"
                                               <?= $isBooked?'disabled':'' ?> <?= $isSelected?'checked':'' ?>>
                                        <?= $slot ?>
                                        <?php if($isBooked): ?><div style="font-size:.65rem;"><?= t('booked') ?></div><?php endif; ?>
                                    </label>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <!-- Reason -->
                        <div class="mb-4">
                            <label class="form-label fw-semibold"><?= t('reason_for_visit') ?></label>
                            <textarea name="reason" class="form-control form-control-neu" rows="3"><?= htmlspecialchars($_POST['reason']??'') ?></textarea>
                        </div>
                        <button type="submit" name="book" class="btn btn-primary-neu w-100">
                            <i class="bi bi-calendar-check me-2"></i><?= t('book_appointment') ?>
                        </button>
                    </form>
                </div>
            </div>

            <!-- Doctor info + tips -->
            <div class="col-lg-5">
                <?php if($selDoc): ?>
                <div class="neu-card p-4 mb-4">
                    <h6 class="fw-bold mb-3"><i class="bi bi-person-badge me-2" style="color:var(--secondary);"></i><?= t('doctor_info') ?></h6>
                    <div class="text-center mb-3">
                        <div style="width:70px;height:70px;border-radius:50%;background:linear-gradient(135deg,var(--secondary),#34d399);display:flex;align-items:center;justify-content:center;margin:0 auto 1rem;box-shadow:var(--shadow-out);">
                            <i class="bi bi-person-fill" style="font-size:1.8rem;color:#fff;"></i>
                        </div>
                        <h6 class="fw-bold mb-0">Dr. <?= htmlspecialchars($selDoc['name']) ?></h6>
                        <span style="color:var(--secondary);font-size:.85rem;"><?= htmlspecialchars($selDoc['specialization']?:'General Medicine') ?></span>
                    </div>
                    <div class="row g-2 text-center mb-3">
                        <div class="col-6"><div class="neu-card-inset p-2"><div class="fw-bold" style="color:var(--primary);"><?= (int)$selDoc['experience_years'] ?></div><div style="font-size:.72rem;color:#64748b;"><?= t('experience') ?></div></div></div>
                        <div class="col-6"><div class="neu-card-inset p-2"><div class="fw-bold" style="color:var(--secondary);">$<?= number_format((float)$selDoc['consultation_fee'],0) ?></div><div style="font-size:.72rem;color:#64748b;"><?= t('fee') ?></div></div></div>
                    </div>
                    <?php if($selDoc['available_days']): ?>
                    <small class="text-muted fw-semibold"><?= t('available_days') ?>:</small>
                    <div class="d-flex flex-wrap gap-1 mt-1">
                        <?php foreach(explode(',',$selDoc['available_days']) as $day): ?>
                        <span class="badge" style="background:#dbeafe;color:#1d4ed8;border-radius:6px;"><?= trim($day) ?></span>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <div class="neu-card p-4">
                    <h6 class="fw-bold mb-3"><i class="bi bi-lightbulb me-2" style="color:#f59e0b;"></i><?= t('booking_tips') ?></h6>
                    <ul class="mb-0" style="font-size:.85rem;color:#64748b;padding-left:1.2rem;">
                        <li class="mb-2"><?= $LANG==='ar'?'اختر الطبيب أولاً ثم اختر التاريخ.':'Select a doctor then choose a date.' ?></li>
                        <li class="mb-2"><span style="color:#991b1b;"><?= $LANG==='ar'?'الأوقات الحمراء':'Red slots' ?></span> = <?= $LANG==='ar'?'محجوزة.':'already booked.' ?></li>
                        <li class="mb-2"><?= $LANG==='ar'?'الحجز يبدأ بحالة <strong>انتظار</strong> حتى التأكيد.':'Booking starts as <strong>Pending</strong> until confirmed.' ?></li>
                        <li><?= $LANG==='ar'?'يمكنك الإلغاء من مواعيدي.':'You can cancel from My Appointments.' ?></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
document.querySelectorAll('input[name="time_slot"]').forEach(r=>{
    r.addEventListener('change',function(){
        document.querySelectorAll('input[name="time_slot"]').forEach(x=>{
            const l=x.closest('label');
            if(!x.disabled){l.style.background=x.checked?'linear-gradient(135deg,var(--primary),#38bdf8)':'var(--bg)';l.style.color=x.checked?'#fff':'var(--text)';}
        });
    });
});
</script>
<?php include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/footer.php'; ?>
