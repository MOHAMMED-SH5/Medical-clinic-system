<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/session.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/database.php';
requireRole('patient');

$db  = getDB();
$uid = (int)$_SESSION['user_id'];
$today = date('Y-m-d');

// Patient profile
$stmt = $db->prepare("SELECT * FROM patient_profiles WHERE user_id=? LIMIT 1");
$stmt->bind_param('i',$uid); $stmt->execute();
$profile = $stmt->get_result()->fetch_assoc(); $stmt->close();

// Stats
$s = $db->prepare("SELECT COUNT(*) c FROM appointments WHERE patient_id=? AND appointment_date>=? AND status NOT IN('cancelled','no_show')");
$s->bind_param('is',$uid,$today); $s->execute();
$upcoming = $s->get_result()->fetch_assoc()['c']; $s->close();

$s = $db->prepare("SELECT COUNT(*) c FROM appointments WHERE patient_id=? AND status='completed'");
$s->bind_param('i',$uid); $s->execute();
$completed = $s->get_result()->fetch_assoc()['c']; $s->close();

$s = $db->prepare("SELECT COUNT(*) c FROM appointments WHERE patient_id=? AND status='pending'");
$s->bind_param('i',$uid); $s->execute();
$pending = $s->get_result()->fetch_assoc()['c']; $s->close();

$totalDoctors = $db->query("SELECT COUNT(*) c FROM users WHERE role='doctor' AND is_active=1")->fetch_assoc()['c'];

// Upcoming appointments
$stmt = $db->prepare("SELECT a.*, u.name AS doctor_name, dp.specialization FROM appointments a JOIN users u ON u.id=a.doctor_id LEFT JOIN doctor_profiles dp ON dp.user_id=a.doctor_id WHERE a.patient_id=? AND a.appointment_date>=? AND a.status NOT IN('cancelled','no_show') ORDER BY a.appointment_date ASC, a.time_slot ASC LIMIT 5");
$stmt->bind_param('is',$uid,$today); $stmt->execute();
$upcomingAppts = $stmt->get_result(); $stmt->close();

// Recent completed visits
$stmt = $db->prepare("SELECT a.*, u.name AS doctor_name, dp.specialization FROM appointments a JOIN users u ON u.id=a.doctor_id LEFT JOIN doctor_profiles dp ON dp.user_id=a.doctor_id WHERE a.patient_id=? AND a.status='completed' ORDER BY a.appointment_date DESC LIMIT 3");
$stmt->bind_param('i',$uid); $stmt->execute();
$recentVisits = $stmt->get_result(); $stmt->close();

$statusColors=['pending'=>['bg'=>'#fef3c7','color'=>'#92400e'],'confirmed'=>['bg'=>'#dbeafe','color'=>'#1d4ed8'],'completed'=>['bg'=>'#d1fae5','color'=>'#065f46'],'cancelled'=>['bg'=>'#fee2e2','color'=>'#991b1b'],'no_show'=>['bg'=>'#f3f4f6','color'=>'#374151']];

$pageTitle = t('dashboard');
include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/header.php';
?>
<div class="d-flex">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <div class="main-content w-100">
        <div class="topbar">
            <div>
                <h5 class="mb-0 fw-bold" style="color:#f59e0b;"><i class="bi bi-person-heart me-2"></i><?= t('patient_portal') ?></h5>
                <small class="text-muted"><?= t('welcome_back') ?>, <?= htmlspecialchars($_SESSION['name']) ?></small>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <?php include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/lang_switcher.php'; ?>
                <span class="role-badge role-patient"><?= t('patient') ?></span>
                <span class="text-muted" style="font-size:.84rem;"><i class="bi bi-calendar3 me-1"></i><?= date('D, d M Y') ?></span>
            </div>
        </div>

        <?php if (!$profile || ($profile['phone']??'')==''): ?>
        <div class="alert alert-neu mb-4" style="background:linear-gradient(135deg,#fef3c7,#fde68a);border-left:4px solid #f59e0b;">
            <i class="bi bi-exclamation-circle me-2" style="color:#f59e0b;"></i>
            <strong><?= t('complete_profile') ?></strong>
            <a href="/smart-clicnk/modules/patient/profile.php" class="btn btn-sm ms-2" style="background:#f59e0b;color:#fff;border-radius:8px;"><?= t('complete_now') ?></a>
        </div>
        <?php endif; ?>

        <!-- Stats -->
        <div class="row g-4 mb-4">
            <?php
            $cards=[
                ['label'=>'Upcoming Visits','value'=>$upcoming,'icon'=>'calendar-check','color'=>'#0ea5e9','link'=>'appointments.php'],
                ['label'=>'Completed Visits','value'=>$completed,'icon'=>'check-circle-fill','color'=>'#10b981','link'=>'appointments.php?status=completed'],
                ['label'=>'Pending Approval','value'=>$pending,'icon'=>'clock-history','color'=>'#f59e0b','link'=>'appointments.php?status=pending'],
                ['label'=>'Available Doctors','value'=>$totalDoctors,'icon'=>'people-fill','color'=>'#8b5cf6','link'=>'doctors.php'],
            ];
            foreach($cards as $c):
            ?>
            <div class="col-md-3 col-sm-6">
                <a href="/smart-clicnk/modules/patient/<?= $c['link'] ?>" style="text-decoration:none;">
                    <div class="stat-card">
                        <div class="icon-wrap" style="background:<?= $c['color'] ?>22;">
                            <i class="bi bi-<?= $c['icon'] ?>" style="color:<?= $c['color'] ?>;"></i>
                        </div>
                        <div>
                            <div class="stat-value"><?= $c['value'] ?></div>
                            <div class="stat-label"><?= $c['label'] ?></div>
                        </div>
                    </div>
                </a>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="row g-4">
            <!-- Upcoming -->
            <div class="col-lg-7">
                <div class="neu-card p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="fw-bold mb-0"><i class="bi bi-calendar-week me-2" style="color:var(--primary);"></i>Upcoming Appointments</h6>
                        <a href="/smart-clicnk/modules/patient/book_appointment.php" class="btn btn-primary-neu btn-sm"><i class="bi bi-plus-lg me-1"></i>Book New</a>
                    </div>
                    <?php if($upcomingAppts->num_rows===0): ?>
                    <div class="text-center py-4">
                        <i class="bi bi-calendar-x" style="font-size:2.5rem;color:#94a3b8;"></i>
                        <p class="text-muted mt-2">No upcoming appointments.</p>
                        <a href="/smart-clicnk/modules/patient/book_appointment.php" class="btn btn-primary-neu btn-sm">Book Your First Appointment</a>
                    </div>
                    <?php else: ?>
                    <div class="d-flex flex-column gap-3">
                        <?php while($a=$upcomingAppts->fetch_assoc()):
                            $sc=$statusColors[$a['status']]??['bg'=>'#f1f5f9','color'=>'#475569'];
                            $isToday=($a['appointment_date']===$today);
                        ?>
                        <div class="p-3 rounded-3" style="background:var(--bg);box-shadow:var(--shadow-in);">
                            <div class="d-flex align-items-center justify-content-between">
                                <div class="d-flex align-items-center gap-3">
                                    <div style="width:48px;height:48px;border-radius:12px;background:linear-gradient(135deg,var(--secondary),#34d399);display:flex;align-items:center;justify-content:center;box-shadow:var(--shadow-out);flex-shrink:0;">
                                        <i class="bi bi-person-fill" style="color:#fff;font-size:1.3rem;"></i>
                                    </div>
                                    <div>
                                        <div class="fw-semibold">Dr. <?= htmlspecialchars($a['doctor_name']) ?></div>
                                        <div style="font-size:.8rem;color:var(--secondary);"><?= htmlspecialchars($a['specialization']?:'General') ?></div>
                                        <div style="font-size:.78rem;color:#64748b;"><i class="bi bi-clock me-1"></i><?= htmlspecialchars($a['time_slot']) ?></div>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <div class="fw-semibold" style="color:var(--primary);font-size:.88rem;">
                                        <?= $isToday ? '<span style="color:#10b981;">Today</span>' : date('d M Y',strtotime($a['appointment_date'])) ?>
                                    </div>
                                    <span class="badge mt-1" style="background:<?= $sc['bg'] ?>;color:<?= $sc['color'] ?>;border-radius:20px;font-size:.75rem;"><?= ucfirst($a['status']) ?></span>
                                    <div class="mt-1"><a href="/smart-clicnk/modules/patient/appointment_detail.php?id=<?= $a['id'] ?>" style="font-size:.78rem;color:var(--primary);">View &rarr;</a></div>
                                </div>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Right column -->
            <div class="col-lg-5">
                <!-- Health card -->
                <div class="neu-card p-4 mb-4">
                    <h6 class="fw-bold mb-3"><i class="bi bi-person-vcard me-2" style="color:#f59e0b;"></i>My Health Card</h6>
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div style="width:56px;height:56px;border-radius:50%;background:linear-gradient(135deg,#f59e0b,#fbbf24);display:flex;align-items:center;justify-content:center;box-shadow:var(--shadow-out);">
                            <i class="bi bi-person-fill" style="font-size:1.5rem;color:#fff;"></i>
                        </div>
                        <div>
                            <div class="fw-bold"><?= htmlspecialchars($_SESSION['name']) ?></div>
                            <div class="text-muted" style="font-size:.82rem;"><?= htmlspecialchars($_SESSION['email']) ?></div>
                        </div>
                    </div>
                    <?php if($profile): ?>
                    <div class="row g-2">
                        <?php if($profile['blood_type']): ?>
                        <div class="col-6"><div class="neu-card-inset p-2 text-center"><div class="fw-bold" style="color:#ef4444;font-size:1.1rem;"><?= $profile['blood_type'] ?></div><div style="font-size:.72rem;color:#64748b;">Blood Type</div></div></div>
                        <?php endif; ?>
                        <?php if($profile['gender']): ?>
                        <div class="col-6"><div class="neu-card-inset p-2 text-center"><div class="fw-bold" style="color:var(--primary);"><?= ucfirst($profile['gender']) ?></div><div style="font-size:.72rem;color:#64748b;">Gender</div></div></div>
                        <?php endif; ?>
                        <?php if($profile['date_of_birth']): $age=(new DateTime($profile['date_of_birth']))->diff(new DateTime())->y; ?>
                        <div class="col-6"><div class="neu-card-inset p-2 text-center"><div class="fw-bold" style="color:var(--secondary);"><?= $age ?> yrs</div><div style="font-size:.72rem;color:#64748b;">Age</div></div></div>
                        <?php endif; ?>
                        <?php if($profile['phone']): ?>
                        <div class="col-6"><div class="neu-card-inset p-2 text-center"><div class="fw-bold" style="font-size:.78rem;color:#64748b;"><?= htmlspecialchars($profile['phone']) ?></div><div style="font-size:.72rem;color:#64748b;">Phone</div></div></div>
                        <?php endif; ?>
                    </div>
                    <?php if($profile['allergies'] && $profile['allergies']!=='None'): ?>
                    <div class="mt-3 p-2 rounded-3" style="background:#fee2e2;">
                        <small><i class="bi bi-exclamation-triangle me-1" style="color:#ef4444;"></i><strong style="color:#991b1b;">Allergies:</strong> <span style="color:#7f1d1d;"><?= htmlspecialchars($profile['allergies']) ?></span></small>
                    </div>
                    <?php endif; ?>
                    <?php else: ?>
                    <p class="text-muted" style="font-size:.85rem;">No medical info added yet.</p>
                    <?php endif; ?>
                    <a href="/smart-clicnk/modules/patient/profile.php" class="btn btn-secondary-neu btn-sm w-100 mt-3"><i class="bi bi-pencil me-1"></i>Edit Profile</a>
                </div>

                <!-- Recent visits -->
                <div class="neu-card p-4">
                    <h6 class="fw-bold mb-3"><i class="bi bi-clock-history me-2" style="color:var(--secondary);"></i>Recent Visits</h6>
                    <?php if($recentVisits->num_rows===0): ?>
                        <p class="text-muted" style="font-size:.85rem;">No completed visits yet.</p>
                    <?php else: ?>
                    <?php while($v=$recentVisits->fetch_assoc()): ?>
                    <div class="d-flex align-items-center gap-2 mb-2 pb-2" style="border-bottom:1px solid #d1d9e6;">
                        <i class="bi bi-check-circle-fill" style="color:var(--secondary);"></i>
                        <div class="flex-grow-1">
                            <div style="font-size:.85rem;font-weight:600;">Dr. <?= htmlspecialchars($v['doctor_name']) ?></div>
                            <div style="font-size:.76rem;color:#64748b;"><?= date('d M Y',strtotime($v['appointment_date'])) ?></div>
                        </div>
                        <a href="/smart-clicnk/modules/patient/appointment_detail.php?id=<?= $v['id'] ?>" style="font-size:.78rem;color:var(--primary);">View</a>
                    </div>
                    <?php endwhile; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/footer.php'; ?>
