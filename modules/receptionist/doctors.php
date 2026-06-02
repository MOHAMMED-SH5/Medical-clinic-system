<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/session.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/database.php';
requireRole('receptionist');

$db    = getDB();
$today = date('Y-m-d');

$doctors = $db->query("SELECT u.id, u.name, dp.specialization, dp.phone, dp.available_days, dp.consultation_fee, dp.experience_years FROM users u LEFT JOIN doctor_profiles dp ON dp.user_id=u.id WHERE u.role='doctor' AND u.is_active=1 ORDER BY u.name");

$pageTitle='Doctors Schedule';
include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/header.php';
?>
<div class="d-flex">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <div class="main-content w-100">
        <div class="topbar">
            <h5 class="mb-0 fw-bold" style="color:#8b5cf6;"><i class="bi bi-heart-pulse me-2"></i>Doctors Schedule</h5>
            <span class="role-badge role-receptionist">Receptionist</span>
        </div>
        <div class="row g-4">
            <?php while($d=$doctors->fetch_assoc()):
                // Today's appointments for this doctor
                $stmt=$db->prepare("SELECT COUNT(*) c FROM appointments WHERE doctor_id=? AND appointment_date=? AND status NOT IN('cancelled','no_show')");
                $stmt->bind_param('is',$d['id'],$today); $stmt->execute();
                $todayCount=$stmt->get_result()->fetch_assoc()['c']; $stmt->close();

                // Booked slots today
                $stmt=$db->prepare("SELECT time_slot, status, p.name AS patient_name FROM appointments a JOIN users p ON p.id=a.patient_id WHERE a.doctor_id=? AND a.appointment_date=? AND a.status NOT IN('cancelled','no_show') ORDER BY a.time_slot");
                $stmt->bind_param('is',$d['id'],$today); $stmt->execute();
                $todaySlots=$stmt->get_result(); $stmt->close();

                $days=$d['available_days']?explode(',',$d['available_days']):[];
                $todayName=date('D');
                $isWorkingToday=in_array($todayName,$days,true);
            ?>
            <div class="col-md-6 col-xl-4">
                <div class="neu-card p-4 h-100">
                    <!-- Doctor header -->
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div style="width:54px;height:54px;border-radius:50%;background:linear-gradient(135deg,var(--secondary),#34d399);display:flex;align-items:center;justify-content:center;box-shadow:var(--shadow-out);flex-shrink:0;">
                            <i class="bi bi-person-fill" style="font-size:1.4rem;color:#fff;"></i>
                        </div>
                        <div>
                            <div class="fw-bold">Dr. <?= htmlspecialchars($d['name']) ?></div>
                            <div style="color:var(--secondary);font-size:.82rem;"><?= htmlspecialchars($d['specialization']?:'General Medicine') ?></div>
                        </div>
                        <div class="ms-auto">
                            <?php if($isWorkingToday): ?>
                            <span class="badge" style="background:#d1fae5;color:#065f46;border-radius:20px;">Working Today</span>
                            <?php else: ?>
                            <span class="badge" style="background:#f3f4f6;color:#374151;border-radius:20px;">Off Today</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Stats -->
                    <div class="row g-2 text-center mb-3">
                        <div class="col-4"><div class="neu-card-inset p-2"><div class="fw-bold" style="color:#8b5cf6;"><?= $todayCount ?></div><div style="font-size:.7rem;color:#64748b;">Today</div></div></div>
                        <div class="col-4"><div class="neu-card-inset p-2"><div class="fw-bold" style="color:var(--secondary);">$<?= number_format((float)$d['consultation_fee'],0) ?></div><div style="font-size:.7rem;color:#64748b;">Fee</div></div></div>
                        <div class="col-4"><div class="neu-card-inset p-2"><div class="fw-bold" style="color:var(--primary);"><?= $d['experience_years'] ?></div><div style="font-size:.7rem;color:#64748b;">Yrs Exp</div></div></div>
                    </div>

                    <!-- Working days -->
                    <?php if($days): ?>
                    <div class="mb-3">
                        <small class="text-muted fw-semibold">Working Days:</small>
                        <div class="d-flex flex-wrap gap-1 mt-1">
                            <?php foreach($days as $day):
                                $isToday=($day===date('D'));
                            ?>
                            <span class="badge" style="background:<?= $isToday?'linear-gradient(135deg,#8b5cf6,#a78bfa)':'#dbeafe' ?>;color:<?= $isToday?'#fff':'#1d4ed8' ?>;border-radius:6px;">
                                <?= trim($day) ?>
                            </span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Today's slots -->
                    <?php if($todaySlots->num_rows > 0): ?>
                    <div class="mb-3">
                        <small class="text-muted fw-semibold">Today's Bookings:</small>
                        <div class="mt-1 d-flex flex-column gap-1">
                            <?php while($sl=$todaySlots->fetch_assoc()): ?>
                            <div class="d-flex align-items-center gap-2" style="font-size:.8rem;">
                                <span style="color:#8b5cf6;font-weight:600;min-width:60px;"><?= $sl['time_slot'] ?></span>
                                <span class="text-muted">—</span>
                                <span><?= htmlspecialchars($sl['patient_name']) ?></span>
                            </div>
                            <?php endwhile; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <a href="/smart-clicnk/modules/receptionist/book_appointment.php?doctor_id=<?= $d['id'] ?>" class="btn btn-primary-neu btn-sm w-100">
                        <i class="bi bi-calendar-plus me-1"></i>Book with This Doctor
                    </a>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>
</div>
<?php include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/footer.php'; ?>
