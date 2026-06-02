<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/session.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/database.php';
requireRole('receptionist');

$db  = getDB();
$uid = (int)$_SESSION['user_id'];
$error = '';

$timeSlots = ['08:00 AM','08:30 AM','09:00 AM','09:30 AM','10:00 AM','10:30 AM','11:00 AM','11:30 AM','12:00 PM','12:30 PM','01:00 PM','01:30 PM','02:00 PM','02:30 PM','03:00 PM','03:30 PM','04:00 PM','04:30 PM','05:00 PM','05:30 PM'];

$doctors  = $db->query("SELECT u.id, u.name, dp.specialization, dp.consultation_fee, dp.available_days FROM users u LEFT JOIN doctor_profiles dp ON dp.user_id=u.id WHERE u.role='doctor' AND u.is_active=1 ORDER BY u.name");
$patients = $db->query("SELECT id, name, email FROM users WHERE role='patient' AND is_active=1 ORDER BY name");

$selDoctorId  = (int)($_POST['doctor_id']  ?? $_GET['doctor_id']  ?? 0);
$selPatientId = (int)($_POST['patient_id'] ?? $_GET['patient_id'] ?? 0);
$selDate      = $_POST['appointment_date'] ?? '';
$bookedSlots  = [];

if ($selDoctorId > 0 && $selDate !== '') {
    $stmt = $db->prepare("SELECT time_slot FROM appointments WHERE doctor_id=? AND appointment_date=? AND status NOT IN('cancelled','no_show')");
    $stmt->bind_param('is',$selDoctorId,$selDate); $stmt->execute();
    $res = $stmt->get_result();
    while ($row=$res->fetch_assoc()) $bookedSlots[]=$row['time_slot'];
    $stmt->close();
}

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['book'])) {
    $doctorId  = (int)($_POST['doctor_id']  ?? 0);
    $patientId = (int)($_POST['patient_id'] ?? 0);
    $date      = trim($_POST['appointment_date'] ?? '');
    $slot      = trim($_POST['time_slot'] ?? '');
    $reason    = trim($_POST['reason'] ?? '');
    $status    = $_POST['status'] ?? 'confirmed';
    $allowed   = ['pending','confirmed'];
    if (!in_array($status,$allowed,true)) $status='confirmed';

    if (!$doctorId || !$patientId || !$date || !$slot) {
        $error = 'Please fill in all required fields.';
    } elseif (strtotime($date) < strtotime(date('Y-m-d'))) {
        $error = 'Please select today or a future date.';
    } else {
        $chk = $db->prepare("SELECT id FROM appointments WHERE doctor_id=? AND appointment_date=? AND time_slot=? AND status NOT IN('cancelled','no_show') LIMIT 1");
        $chk->bind_param('iss',$doctorId,$date,$slot); $chk->execute(); $chk->store_result();
        if ($chk->num_rows > 0) {
            $error = 'This slot is already booked. Choose another.';
            $chk->close();
        } else {
            $chk->close();
            $ins = $db->prepare("INSERT INTO appointments (patient_id,doctor_id,appointment_date,time_slot,reason,status,created_by) VALUES (?,?,?,?,?,?,?)");
            $ins->bind_param('iissssi',$patientId,$doctorId,$date,$slot,$reason,$status,$uid);
            if ($ins->execute()) {
                $newId=$db->insert_id; $ins->close();
                header('Location: /smart-clicnk/modules/receptionist/appointments.php?booked=1');
                exit;
            }
            $ins->close();
            $error = 'Booking failed. Please try again.';
        }
    }
}

// Get selected doctor
$selDoc = null;
if ($selDoctorId > 0) {
    $doctors->data_seek(0);
    while ($d=$doctors->fetch_assoc()) { if ((int)$d['id']===$selDoctorId) { $selDoc=$d; break; } }
    $doctors->data_seek(0);
}

$pageTitle='Book Appointment';
include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/header.php';
?>
<div class="d-flex">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <div class="main-content w-100">
        <div class="topbar">
            <h5 class="mb-0 fw-bold" style="color:#8b5cf6;"><i class="bi bi-calendar-plus me-2"></i>Book Appointment</h5>
            <span class="role-badge role-receptionist">Receptionist</span>
        </div>

        <?php if($error): ?><div class="alert alert-danger alert-neu"><?= htmlspecialchars($error) ?></div><?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="neu-card p-4">
                    <h6 class="fw-bold mb-4"><i class="bi bi-pencil-square me-2" style="color:#8b5cf6;"></i>Appointment Details</h6>
                    <form method="POST" novalidate>
                        <div class="row g-3 mb-3">
                            <!-- Patient -->
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Patient <span class="text-danger">*</span></label>
                                <select name="patient_id" class="form-control form-control-neu" required>
                                    <option value="">-- Select Patient --</option>
                                    <?php while($p=$patients->fetch_assoc()): ?>
                                    <option value="<?= $p['id'] ?>" <?= $selPatientId===(int)$p['id']?'selected':'' ?>>
                                        <?= htmlspecialchars($p['name']) ?> (<?= htmlspecialchars($p['email']) ?>)
                                    </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <!-- Doctor -->
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Doctor <span class="text-danger">*</span></label>
                                <select name="doctor_id" class="form-control form-control-neu" required onchange="this.form.submit()">
                                    <option value="">-- Select Doctor --</option>
                                    <?php $doctors->data_seek(0); while($doc=$doctors->fetch_assoc()): ?>
                                    <option value="<?= $doc['id'] ?>" <?= $selDoctorId===(int)$doc['id']?'selected':'' ?>>
                                        Dr. <?= htmlspecialchars($doc['name']) ?><?= $doc['specialization']?' — '.htmlspecialchars($doc['specialization']):'' ?>
                                    </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <!-- Date -->
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Date <span class="text-danger">*</span></label>
                                <input type="date" name="appointment_date" class="form-control form-control-neu"
                                       value="<?= htmlspecialchars($selDate) ?>" min="<?= date('Y-m-d') ?>" required onchange="this.form.submit()">
                            </div>
                            <!-- Status -->
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Initial Status</label>
                                <select name="status" class="form-control form-control-neu">
                                    <option value="confirmed" <?= ($_POST['status']??'')==='confirmed'?'selected':'' ?>>Confirmed</option>
                                    <option value="pending"   <?= ($_POST['status']??'')==='pending'?'selected':'' ?>>Pending</option>
                                </select>
                            </div>
                        </div>

                        <!-- Time slots -->
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Time Slot <span class="text-danger">*</span></label>
                            <div class="row g-2">
                                <?php foreach($timeSlots as $slot):
                                    $isBooked=in_array($slot,$bookedSlots,true);
                                    $isSelected=(($_POST['time_slot']??'')===$slot);
                                ?>
                                <div class="col-4 col-md-3">
                                    <label class="d-block text-center p-2 rounded-3"
                                           style="cursor:<?= $isBooked?'not-allowed':'pointer' ?>;
                                                  background:<?= $isBooked?'#fee2e2':($isSelected?'linear-gradient(135deg,#8b5cf6,#a78bfa)':'var(--bg)') ?>;
                                                  color:<?= $isBooked?'#991b1b':($isSelected?'#fff':'var(--text)') ?>;
                                                  box-shadow:var(--shadow-out);font-size:.8rem;font-weight:600;
                                                  opacity:<?= $isBooked?.6:1 ?>;">
                                        <input type="radio" name="time_slot" value="<?= $slot ?>" class="d-none"
                                               <?= $isBooked?'disabled':'' ?> <?= $isSelected?'checked':'' ?>>
                                        <?= $slot ?>
                                        <?php if($isBooked): ?><div style="font-size:.65rem;">Booked</div><?php endif; ?>
                                    </label>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Reason -->
                        <div class="mb-4">
                            <label class="form-label fw-semibold">Reason for Visit</label>
                            <textarea name="reason" class="form-control form-control-neu" rows="3" placeholder="Reason or notes..."><?= htmlspecialchars($_POST['reason']??'') ?></textarea>
                        </div>
                        <button type="submit" name="book" class="btn btn-primary-neu w-100">
                            <i class="bi bi-calendar-check me-2"></i>Book Appointment
                        </button>
                    </form>
                </div>
            </div>

            <!-- Doctor info -->
            <div class="col-lg-4">
                <?php if($selDoc): ?>
                <div class="neu-card p-4 mb-4">
                    <h6 class="fw-bold mb-3"><i class="bi bi-person-badge me-2" style="color:var(--secondary);"></i>Doctor Info</h6>
                    <div class="text-center mb-3">
                        <div style="width:65px;height:65px;border-radius:50%;background:linear-gradient(135deg,var(--secondary),#34d399);display:flex;align-items:center;justify-content:center;margin:0 auto 1rem;box-shadow:var(--shadow-out);">
                            <i class="bi bi-person-fill" style="font-size:1.7rem;color:#fff;"></i>
                        </div>
                        <h6 class="fw-bold mb-0">Dr. <?= htmlspecialchars($selDoc['name']) ?></h6>
                        <span style="color:var(--secondary);font-size:.84rem;"><?= htmlspecialchars($selDoc['specialization']?:'General Medicine') ?></span>
                    </div>
                    <?php if($selDoc['available_days']): ?>
                    <small class="text-muted fw-semibold">Working Days:</small>
                    <div class="d-flex flex-wrap gap-1 mt-1">
                        <?php foreach(explode(',',$selDoc['available_days']) as $day): ?>
                        <span class="badge" style="background:#dbeafe;color:#1d4ed8;border-radius:6px;"><?= trim($day) ?></span>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                    <?php if($bookedSlots): ?>
                    <div class="mt-3">
                        <small class="text-muted fw-semibold">Booked slots (<?= $selDate ?>):</small>
                        <div class="d-flex flex-wrap gap-1 mt-1">
                            <?php foreach($bookedSlots as $bs): ?>
                            <span class="badge" style="background:#fee2e2;color:#991b1b;border-radius:6px;font-size:.73rem;"><?= $bs ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                <div class="neu-card p-4">
                    <h6 class="fw-bold mb-2"><i class="bi bi-info-circle me-2" style="color:#8b5cf6;"></i>Note</h6>
                    <p class="text-muted mb-0" style="font-size:.85rem;">As receptionist you can book on behalf of any patient and set status directly to <strong>Confirmed</strong>.</p>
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
            if(!x.disabled){l.style.background=x.checked?'linear-gradient(135deg,#8b5cf6,#a78bfa)':'var(--bg)';l.style.color=x.checked?'#fff':'var(--text)';}
        });
    });
});
</script>
<?php include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/footer.php'; ?>
