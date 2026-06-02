<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/session.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/database.php';
requireRole('doctor');

$db  = getDB();
$uid = (int)$_SESSION['user_id'];
$message = '';
$days = ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'];

$stmt = $db->prepare("SELECT * FROM doctor_profiles WHERE user_id=? LIMIT 1");
$stmt->bind_param('i', $uid); $stmt->execute();
$profile = $stmt->get_result()->fetch_assoc(); $stmt->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $selectedDays = isset($_POST['days']) && is_array($_POST['days'])
        ? implode(',', array_filter($_POST['days'], fn($d) => in_array($d, $days, true)))
        : '';

    if ($profile) {
        $upd = $db->prepare("UPDATE doctor_profiles SET available_days=? WHERE user_id=?");
        $upd->bind_param('si', $selectedDays, $uid); $upd->execute(); $upd->close();
    } else {
        $ins = $db->prepare("INSERT INTO doctor_profiles (user_id, available_days) VALUES (?,?) ON DUPLICATE KEY UPDATE available_days=VALUES(available_days)");
        $ins->bind_param('is', $uid, $selectedDays); $ins->execute(); $ins->close();
    }
    $message = t('schedule_updated');
    $stmt = $db->prepare("SELECT * FROM doctor_profiles WHERE user_id=? LIMIT 1");
    $stmt->bind_param('i', $uid); $stmt->execute();
    $profile = $stmt->get_result()->fetch_assoc(); $stmt->close();
}

$activeDays = $profile ? explode(',', $profile['available_days'] ?? '') : [];

$weekStart = date('Y-m-d', strtotime('monday this week'));
$weekEnd   = date('Y-m-d', strtotime('sunday this week'));

$stmt = $db->prepare("SELECT a.appointment_date, a.time_slot, a.status, u.name AS patient_name
    FROM appointments a JOIN users u ON u.id = a.patient_id
    WHERE a.doctor_id = ? AND a.appointment_date BETWEEN ? AND ?
    ORDER BY a.appointment_date, a.time_slot");
$stmt->bind_param('iss', $uid, $weekStart, $weekEnd);
$stmt->execute();
$weekAppts = [];
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) $weekAppts[$row['appointment_date']][] = $row;
$stmt->close();

$pageTitle = t('my_schedule');
include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/header.php';
?>

<div class="d-flex">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <div class="main-content w-100">
        <div class="topbar">
            <div>
                <h5 class="mb-0 fw-bold" style="color:var(--secondary);">
                    <i class="bi bi-calendar3 me-2"></i><?= t('my_schedule') ?>
                </h5>
                <small class="text-muted"><?= t('welcome_back') ?>, Dr. <?= htmlspecialchars($_SESSION['name']) ?></small>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <?php include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/lang_switcher.php'; ?>
                <span class="role-badge role-doctor"><?= t('doctor') ?></span>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success alert-neu"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-md-4">
                <div class="neu-card p-4">
                    <h6 class="fw-bold mb-3">
                        <i class="bi bi-toggle-on me-2" style="color:var(--primary);"></i><?= t('select_available_days') ?>
                    </h6>
                    <form method="POST">
                        <div class="row g-2 mb-4">
                            <?php foreach ($days as $day): ?>
                            <div class="col-6">
                                <label class="d-flex align-items-center gap-2 p-2 rounded-3"
                                       style="cursor:pointer;background:<?= in_array($day,$activeDays,true)?'linear-gradient(135deg,var(--primary),#38bdf8)':'var(--card-bg)' ?>;box-shadow:var(--shadow-out);transition:.2s;">
                                    <input type="checkbox" name="days[]" value="<?= $day ?>" class="form-check-input m-0"
                                           <?= in_array($day,$activeDays,true)?'checked':'' ?>>
                                    <span style="font-weight:600;color:<?= in_array($day,$activeDays,true)?'#fff':'var(--text)' ?>;font-size:.9rem;"><?= $day ?></span>
                                </label>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <button type="submit" class="btn btn-primary-neu w-100">
                            <i class="bi bi-save me-1"></i><?= t('save_changes') ?>
                        </button>
                    </form>
                </div>
            </div>

            <div class="col-md-8">
                <div class="neu-card p-4">
                    <h6 class="fw-bold mb-3">
                        <i class="bi bi-grid-3x3-gap me-2" style="color:var(--secondary);"></i>
                        <?= t('weekly_schedule') ?> — <?= date('d M', strtotime($weekStart)) ?> – <?= date('d M Y', strtotime($weekEnd)) ?>
                    </h6>
                    <?php
                    $cursor = new DateTime($weekStart);
                    $end    = new DateTime($weekEnd); $end->modify('+1 day');
                    while ($cursor < $end):
                        $dateStr  = $cursor->format('Y-m-d');
                        $dayName  = $cursor->format('D');
                        $isToday  = ($dateStr === date('Y-m-d'));
                        $apptList = $weekAppts[$dateStr] ?? [];
                    ?>
                    <div class="mb-3 p-3 rounded-3" style="background:<?= $isToday?'linear-gradient(135deg,#e0f2fe,#bae6fd)':'var(--bg)' ?>;box-shadow:var(--shadow-in);">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <strong style="color:<?= $isToday?'var(--primary)':'var(--text)' ?>;">
                                <?= $dayName ?>, <?= $cursor->format('d M') ?>
                                <?php if ($isToday): ?><span class="badge ms-1" style="background:var(--primary);color:#fff;border-radius:8px;font-size:.7rem;"><?= t('today') ?></span><?php endif; ?>
                            </strong>
                            <small class="text-muted"><?= count($apptList) ?> <?= t('appointments') ?></small>
                        </div>
                        <?php if (empty($apptList)): ?>
                            <div class="text-muted" style="font-size:.82rem;"><?= t('no_appts_this_week') ?></div>
                        <?php else: ?>
                            <?php foreach ($apptList as $ap):
                                $col = ['pending'=>'#f59e0b','confirmed'=>'#0ea5e9','completed'=>'#10b981','cancelled'=>'#ef4444','no_show'=>'#94a3b8'][$ap['status']] ?? '#94a3b8';
                            ?>
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <span style="width:10px;height:10px;border-radius:50%;background:<?= $col ?>;flex-shrink:0;"></span>
                                <span style="font-size:.83rem;color:var(--primary);font-weight:600;min-width:70px;"><?= htmlspecialchars($ap['time_slot']) ?></span>
                                <span style="font-size:.83rem;"><?= htmlspecialchars($ap['patient_name']) ?></span>
                                <span class="ms-auto" style="font-size:.75rem;color:<?= $col ?>;"><?= t('status_'.$ap['status']) ?></span>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    <?php $cursor->modify('+1 day'); endwhile; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/footer.php'; ?>
