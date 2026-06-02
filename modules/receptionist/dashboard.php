<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/session.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/database.php';
requireRole('receptionist');

$db    = getDB();
$today = date('Y-m-d');

// Stats
$s = $db->prepare("SELECT COUNT(*) c FROM appointments WHERE appointment_date=?");
$s->bind_param('s',$today); $s->execute();
$todayTotal = $s->get_result()->fetch_assoc()['c']; $s->close();

$s = $db->prepare("SELECT COUNT(*) c FROM appointments WHERE appointment_date=? AND status='pending'");
$s->bind_param('s',$today); $s->execute();
$todayPending = $s->get_result()->fetch_assoc()['c']; $s->close();

$s = $db->prepare("SELECT COUNT(*) c FROM appointments WHERE appointment_date=? AND status='confirmed'");
$s->bind_param('s',$today); $s->execute();
$todayConfirmed = $s->get_result()->fetch_assoc()['c']; $s->close();

$totalPatients = $db->query("SELECT COUNT(*) c FROM users WHERE role='patient' AND is_active=1")->fetch_assoc()['c'];
$totalDoctors  = $db->query("SELECT COUNT(*) c FROM users WHERE role='doctor' AND is_active=1")->fetch_assoc()['c'];

$s = $db->prepare("SELECT COUNT(*) c FROM appointments WHERE appointment_date>=? AND status='pending'");
$s->bind_param('s',$today); $s->execute();
$allPending = $s->get_result()->fetch_assoc()['c']; $s->close();

// Today's appointments
$stmt = $db->prepare("
    SELECT a.*, p.name AS patient_name, d.name AS doctor_name, dp.specialization
    FROM appointments a
    JOIN users p ON p.id=a.patient_id
    JOIN users d ON d.id=a.doctor_id
    LEFT JOIN doctor_profiles dp ON dp.user_id=a.doctor_id
    WHERE a.appointment_date=?
    ORDER BY a.time_slot ASC
");
$stmt->bind_param('s',$today); $stmt->execute();
$todayAppts = $stmt->get_result(); $stmt->close();

$statusColors=['pending'=>['bg'=>'#fef3c7','color'=>'#92400e'],'confirmed'=>['bg'=>'#dbeafe','color'=>'#1d4ed8'],'completed'=>['bg'=>'#d1fae5','color'=>'#065f46'],'cancelled'=>['bg'=>'#fee2e2','color'=>'#991b1b'],'no_show'=>['bg'=>'#f3f4f6','color'=>'#374151']];

$pageTitle=t('receptionist_dashboard');
include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/header.php';
?>
<div class="d-flex">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <div class="main-content w-100">
        <div class="topbar">
            <div>
                <h5 class="mb-0 fw-bold" style="color:#8b5cf6;"><i class="bi bi-telephone-fill me-2"></i><?= t('receptionist_dashboard') ?></h5>
                <small class="text-muted"><?= t('welcome_back') ?>, <?= htmlspecialchars($_SESSION['name']) ?></small>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <?php include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/lang_switcher.php'; ?>
                <span class="role-badge role-receptionist"><?= t('receptionist') ?></span>
                <span class="text-muted" style="font-size:.84rem;"><i class="bi bi-calendar3 me-1"></i><?= date('D, d M Y') ?></span>
            </div>
        </div>

        <!-- Stats -->
        <div class="row g-4 mb-4">
            <?php
            $cards=[
                ['label'=>t('todays_appointments'), 'value'=>$todayTotal,    'icon'=>'calendar-day',    'color'=>'#8b5cf6'],
                ['label'=>t('status_pending'),       'value'=>$todayPending,  'icon'=>'clock-history',   'color'=>'#f59e0b'],
                ['label'=>t('status_confirmed'),     'value'=>$todayConfirmed,'icon'=>'calendar-check',  'color'=>'#0ea5e9'],
                ['label'=>t('pending'),              'value'=>$allPending,    'icon'=>'exclamation-circle','color'=>'#ef4444'],
                ['label'=>t('patients'),             'value'=>$totalPatients, 'icon'=>'people-fill',     'color'=>'#10b981'],
                ['label'=>t('doctors'),              'value'=>$totalDoctors,  'icon'=>'heart-pulse-fill','color'=>'#ec4899'],
            ];
            foreach($cards as $c):
            ?>
            <div class="col-xl-2 col-md-4 col-sm-6">
                <div class="stat-card">
                    <div class="icon-wrap" style="background:<?= $c['color'] ?>22;">
                        <i class="bi bi-<?= $c['icon'] ?>" style="color:<?= $c['color'] ?>;"></i>
                    </div>
                    <div>
                        <div class="stat-value"><?= $c['value'] ?></div>
                        <div class="stat-label"><?= $c['label'] ?></div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Today schedule -->
        <div class="neu-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0"><i class="bi bi-calendar-day me-2" style="color:#8b5cf6;"></i><?= t('today_schedule') ?> — <?= date('d M Y') ?></h6>
                <a href="/smart-clicnk/modules/receptionist/book_appointment.php" class="btn btn-primary-neu btn-sm">
                    <i class="bi bi-plus-lg me-1"></i><?= t('book_appointment') ?>
                </a>
            </div>
            <?php if($todayAppts->num_rows===0): ?>
            <div class="text-center py-4">
                <i class="bi bi-calendar-x" style="font-size:2.5rem;color:#94a3b8;"></i>
                <p class="text-muted mt-2"><?= t('no_appointments_today') ?></p>
            </div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table neu-table align-middle mb-0">
                    <thead>
                        <tr><th><?= t('time') ?></th><th><?= t('patient_name') ?></th><th><?= t('doctor_name') ?></th><th><?= t('reason') ?></th><th><?= t('status') ?></th><th><?= t('actions') ?></th></tr>
                    </thead>
                    <tbody>
                    <?php while($a=$todayAppts->fetch_assoc()):
                        $sc=$statusColors[$a['status']]??['bg'=>'#f1f5f9','color'=>'#475569'];
                    ?>
                    <tr>
                        <td><strong style="color:#8b5cf6;"><i class="bi bi-clock me-1"></i><?= htmlspecialchars($a['time_slot']) ?></strong></td>
                        <td><?= htmlspecialchars($a['patient_name']) ?></td>
                        <td>Dr. <?= htmlspecialchars($a['doctor_name']) ?><br><small style="color:var(--secondary);"><?= htmlspecialchars($a['specialization']??'') ?></small></td>
                        <td style="font-size:.85rem;color:#64748b;"><?= htmlspecialchars($a['reason']?:'—') ?></td>
                        <td><span class="badge" style="background:<?= $sc['bg'] ?>;color:<?= $sc['color'] ?>;border-radius:20px;"><?= t('status_'.$a['status']) ?></span></td>
                        <td>
                            <div class="d-flex gap-1">
                                <a href="/smart-clicnk/modules/receptionist/appointments.php?edit=<?= $a['id'] ?>" class="btn btn-sm" style="background:#e0f2fe;color:#0369a1;border-radius:8px;"><i class="bi bi-pencil"></i></a>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/footer.php'; ?>
