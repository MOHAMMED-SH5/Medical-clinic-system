<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/session.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/database.php';
requireRole('doctor');

$db  = getDB();
$uid = (int)$_SESSION['user_id'];

$stmt = $db->prepare("SELECT * FROM doctor_profiles WHERE user_id = ? LIMIT 1");
$stmt->bind_param('i', $uid); $stmt->execute();
$profile = $stmt->get_result()->fetch_assoc(); $stmt->close();

$today = date('Y-m-d');
$s = $db->prepare("SELECT COUNT(*) AS c FROM appointments WHERE doctor_id=? AND appointment_date=?");
$s->bind_param('is', $uid, $today); $s->execute();
$todayCount = $s->get_result()->fetch_assoc()['c']; $s->close();

$s = $db->prepare("SELECT COUNT(*) AS c FROM appointments WHERE doctor_id=? AND status='pending'");
$s->bind_param('i', $uid); $s->execute();
$pendingCount = $s->get_result()->fetch_assoc()['c']; $s->close();

$s = $db->prepare("SELECT COUNT(*) AS c FROM appointments WHERE doctor_id=? AND status='completed'");
$s->bind_param('i', $uid); $s->execute();
$completedCount = $s->get_result()->fetch_assoc()['c']; $s->close();

$s = $db->prepare("SELECT COUNT(DISTINCT patient_id) AS c FROM appointments WHERE doctor_id=?");
$s->bind_param('i', $uid); $s->execute();
$patientCount = $s->get_result()->fetch_assoc()['c']; $s->close();

$stmt = $db->prepare("SELECT a.*, u.name AS patient_name, u.email AS patient_email
    FROM appointments a JOIN users u ON u.id = a.patient_id
    WHERE a.doctor_id = ? AND a.appointment_date = ? ORDER BY a.time_slot ASC");
$stmt->bind_param('is', $uid, $today); $stmt->execute();
$todayAppts = $stmt->get_result(); $stmt->close();

$statusColors = [
    'pending'   => ['bg'=>'#fef3c7','color'=>'#92400e'],
    'confirmed' => ['bg'=>'#dbeafe','color'=>'#1d4ed8'],
    'completed' => ['bg'=>'#d1fae5','color'=>'#065f46'],
    'cancelled' => ['bg'=>'#fee2e2','color'=>'#991b1b'],
    'no_show'   => ['bg'=>'#f3f4f6','color'=>'#374151'],
];

$pageTitle = t('dashboard');
include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/header.php';
?>

<div class="d-flex">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <div class="main-content w-100">
        <div class="topbar">
            <div>
                <h5 class="mb-0 fw-bold" style="color:var(--secondary);">
                    <i class="bi bi-heart-pulse me-2"></i><?= t('doctor_panel') ?>
                </h5>
                <small class="text-muted">
                    <?= t('welcome_back') ?>, Dr. <?= htmlspecialchars($_SESSION['name']) ?>
                    <?php if ($profile && $profile['specialization']): ?>
                        &mdash; <span style="color:var(--secondary);"><?= htmlspecialchars($profile['specialization']) ?></span>
                    <?php endif; ?>
                </small>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <?php include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/lang_switcher.php'; ?>
                <span class="role-badge role-doctor"><?= t('doctor') ?></span>
                <span class="text-muted" style="font-size:.84rem;"><i class="bi bi-calendar3 me-1"></i><?= date('D, d M Y') ?></span>
            </div>
        </div>

        <?php if (!$profile || $profile['specialization'] === ''): ?>
        <div class="alert alert-neu mb-4" style="background:linear-gradient(135deg,#fef3c7,#fde68a);border-left:4px solid #f59e0b;">
            <i class="bi bi-exclamation-circle me-2" style="color:#f59e0b;"></i>
            <strong><?= t('complete_profile') ?></strong>
            <a href="/smart-clicnk/modules/doctor/profile.php" class="btn btn-sm ms-2" style="background:#f59e0b;color:#fff;border-radius:8px;"><?= t('complete_now') ?></a>
        </div>
        <?php endif; ?>

        <div class="row g-4 mb-4">
            <?php
            $cards = [
                ['label'=>t('today_appointments'), 'value'=>$todayCount,     'icon'=>'calendar-day',     'color'=>'#0ea5e9'],
                ['label'=>t('total_patients'),      'value'=>$patientCount,   'icon'=>'people-fill',      'color'=>'#10b981'],
                ['label'=>t('pending'),             'value'=>$pendingCount,   'icon'=>'clock-history',    'color'=>'#f59e0b'],
                ['label'=>t('completed'),           'value'=>$completedCount, 'icon'=>'check-circle-fill','color'=>'#8b5cf6'],
            ];
            foreach ($cards as $c):
            ?>
            <div class="col-md-3 col-sm-6">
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

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="neu-card p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="fw-bold mb-0">
                            <i class="bi bi-calendar-day me-2" style="color:var(--primary);"></i>
                            <?= t('today_schedule') ?> — <?= date('d M Y') ?>
                        </h6>
                        <a href="/smart-clicnk/modules/doctor/appointments.php" class="btn btn-primary-neu btn-sm">
                            <?= t('all_appointments') ?> <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                    </div>

                    <?php if ($todayAppts->num_rows === 0): ?>
                        <div class="text-center py-4">
                            <i class="bi bi-calendar-x" style="font-size:2.5rem;color:#94a3b8;"></i>
                            <p class="text-muted mt-2"><?= t('no_appointments_today') ?></p>
                        </div>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table neu-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th><?= t('time') ?></th>
                                    <th><?= t('patient') ?></th>
                                    <th><?= t('reason') ?></th>
                                    <th><?= t('status') ?></th>
                                    <th><?= t('actions') ?></th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php while ($a = $todayAppts->fetch_assoc()):
                                $sc = $statusColors[$a['status']] ?? ['bg'=>'#f1f5f9','color'=>'#475569'];
                            ?>
                                <tr>
                                    <td><span class="fw-semibold" style="color:var(--primary);"><i class="bi bi-clock me-1"></i><?= htmlspecialchars($a['time_slot']) ?></span></td>
                                    <td><i class="bi bi-person-circle me-1" style="color:var(--secondary);"></i><?= htmlspecialchars($a['patient_name']) ?></td>
                                    <td style="font-size:.87rem;color:#64748b;"><?= htmlspecialchars($a['reason'] ?: '—') ?></td>
                                    <td>
                                        <span class="badge" style="background:<?= $sc['bg'] ?>;color:<?= $sc['color'] ?>;border-radius:20px;font-size:.78rem;">
                                            <?= t('status_'.$a['status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="/smart-clicnk/modules/doctor/appointment_detail.php?id=<?= $a['id'] ?>"
                                           class="btn btn-sm" style="background:#e0f2fe;color:#0369a1;border-radius:8px;">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="neu-card p-4 text-center">
                    <div style="width:80px;height:80px;border-radius:50%;background:linear-gradient(135deg,var(--secondary),#34d399);display:flex;align-items:center;justify-content:center;margin:0 auto 1rem;box-shadow:var(--shadow-out);">
                        <i class="bi bi-person-fill" style="font-size:2rem;color:#fff;"></i>
                    </div>
                    <h6 class="fw-bold">Dr. <?= htmlspecialchars($_SESSION['name']) ?></h6>
                    <?php if ($profile): ?>
                        <p class="mb-1" style="color:var(--secondary);font-size:.88rem;font-weight:600;">
                            <?= htmlspecialchars($profile['specialization'] ?: t('no_specialization')) ?>
                        </p>
                        <p class="text-muted" style="font-size:.82rem;"><?= $profile['experience_years'] ?> <?= t('years_experience') ?></p>
                        <?php if ($profile['available_days']): ?>
                        <div class="mt-3 text-start">
                            <small class="text-muted fw-semibold"><?= t('available_days') ?></small>
                            <div class="d-flex flex-wrap gap-1 mt-1">
                                <?php foreach (explode(',', $profile['available_days']) as $day): ?>
                                    <span class="badge" style="background:#dbeafe;color:#1d4ed8;border-radius:6px;font-size:.75rem;"><?= trim($day) ?></span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <p class="text-muted" style="font-size:.85rem;"><?= t('profile_incomplete') ?></p>
                    <?php endif; ?>
                    <a href="/smart-clicnk/modules/doctor/profile.php" class="btn btn-secondary-neu btn-sm mt-3 w-100">
                        <i class="bi bi-pencil me-1"></i><?= t('edit_profile') ?>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/footer.php'; ?>
