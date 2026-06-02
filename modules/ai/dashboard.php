<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/session.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/database.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/lang.php';
require_once __DIR__ . '/engine.php';
requireRole('admin');

$db         = getDB();
$targetDate = $_GET['date'] ?? date('Y-m-d', strtotime('+1 day'));

// Congestion forecast
$congestion = ai_predictCongestion($db, $targetDate);

// Patient behavior
$patientList = $db->query("SELECT id, name, email FROM users WHERE role='patient' ORDER BY name");
$behaviors   = [];
while ($p = $patientList->fetch_assoc()) {
    $b = ai_analyzePatient($db, $p['id']);
    $b['patient_name']  = $p['name'];
    $b['patient_email'] = $p['email'];
    $behaviors[] = $b;
}
usort($behaviors, function($a, $b) {
    $order = ['high' => 0, 'medium' => 1, 'low' => 2];
    return ($order[$a['risk']] ?? 3) <=> ($order[$b['risk']] ?? 3);
});

// No-show risk for tomorrow
$tomorrow  = date('Y-m-d', strtotime('+1 day'));
$apptStmt  = $db->prepare("
    SELECT a.id, a.time_slot, a.appointment_date,
           p.name AS patient_name, d.name AS doctor_name
    FROM appointments a
    JOIN users p ON p.id = a.patient_id
    JOIN users d ON d.id = a.doctor_id
    WHERE a.appointment_date = ? AND a.status = 'pending'
    ORDER BY a.time_slot
");
$apptStmt->bind_param('s', $tomorrow);
$apptStmt->execute();
$tomorrowAppts = $apptStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$apptStmt->close();

$noShowRisks = [];
foreach ($tomorrowAppts as $a) {
    $s2 = $db->prepare("SELECT patient_id FROM appointments WHERE id=?");
    $s2->bind_param('i', $a['id']); $s2->execute();
    $row = $s2->get_result()->fetch_assoc(); $s2->close();
    $ns = ai_noShowScore($db, $row['patient_id'], $a['appointment_date'], $a['time_slot']);
    $noShowRisks[] = array_merge($a, $ns);
}
usort($noShowRisks, fn($a, $b) => $b['score'] <=> $a['score']);

// Summary counts
$highRisk  = count(array_filter($behaviors, fn($b) => $b['risk'] === 'high'));
$medRisk   = count(array_filter($behaviors, fn($b) => $b['risk'] === 'medium'));
$peakCount = count(array_filter($congestion, fn($c) => $c['load'] === 'high'));

// Arabic/English labels
$lblTomorrow  = ($LANG === 'ar') ? 'غداً'        : 'Tomorrow';
$lblNoAppts   = ($LANG === 'ar') ? 'لا مواعيد لغد' : 'No appointments tomorrow';
$lblNoData    = ($LANG === 'ar') ? 'لا توجد بيانات' : 'No data available';
$lblAttend    = ($LANG === 'ar') ? 'الحضور'       : 'Attend %';
$lblNoShow    = ($LANG === 'ar') ? 'الغياب'       : 'No-Show %';
$lblCancel    = ($LANG === 'ar') ? 'الإلغاء'      : 'Cancel %';
$lblTags      = ($LANG === 'ar') ? 'السمات'       : 'Tags';

$tagLabels = [
    'high_no_show'       => ['en' => 'High No-Show',   'ar' => 'غياب مرتفع',  'color' => '#ef4444'],
    'frequent_canceller' => ['en' => 'Frequent Cancel', 'ar' => 'الغاء متكرر', 'color' => '#f59e0b'],
    'last_minute_booker' => ['en' => 'Last Minute',     'ar' => 'حجز متاخر',   'color' => '#8b5cf6'],
    'loyal'              => ['en' => 'Loyal',            'ar' => 'مخلص',        'color' => '#10b981'],
    'inactive'           => ['en' => 'Inactive',         'ar' => 'غير نشط',    'color' => '#64748b'],
];

$riskLabels = [
    'high'   => ($LANG === 'ar') ? 'مرتفع'  : 'High',
    'medium' => ($LANG === 'ar') ? 'متوسط'  : 'Medium',
    'low'    => ($LANG === 'ar') ? 'منخفض'  : 'Low',
];

$pageTitle = t('ai_dashboard');
include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/header.php';
?>
<div class="d-flex">
    <?php include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/modules/admin/includes/sidebar.php'; ?>
    <div class="main-content w-100">

        <div class="topbar">
            <div>
                <h5 class="mb-0 fw-bold" style="color:var(--primary);">
                    <i class="bi bi-robot me-2"></i><?= t('ai_dashboard') ?>
                </h5>
                <small class="text-muted"><?= t('welcome_back') ?>, <?= htmlspecialchars($_SESSION['name']) ?></small>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <?php include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/lang_switcher.php'; ?>
                <span class="role-badge role-admin"><?= t('admin_panel') ?></span>
            </div>
        </div>

        <!-- Stats -->
        <div class="row g-4 mb-4">
            <?php
            $cards = [
                ['label' => t('risk_high'),    'value' => $highRisk,              'icon' => 'exclamation-triangle-fill', 'color' => '#ef4444'],
                ['label' => t('risk_medium'),  'value' => $medRisk,               'icon' => 'dash-circle-fill',          'color' => '#f59e0b'],
                ['label' => t('peak_hours'),   'value' => $peakCount,             'icon' => 'clock-fill',                'color' => '#8b5cf6'],
                ['label' => t('appointments'), 'value' => count($tomorrowAppts),  'icon' => 'calendar-check-fill',       'color' => '#0ea5e9'],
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

        <div class="row g-4 mb-4">

            <!-- Congestion Forecast -->
            <div class="col-lg-7">
                <div class="neu-card p-4 h-100">
                    <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
                        <h6 class="fw-bold mb-0">
                            <i class="bi bi-bar-chart-fill me-2" style="color:#8b5cf6;"></i>
                            <?= t('congestion') ?>
                        </h6>
                        <form method="GET" class="d-flex gap-2">
                            <input type="date" name="date" value="<?= htmlspecialchars($targetDate) ?>"
                                   class="form-control form-control-neu" style="font-size:.83rem;padding:.4rem .8rem;">
                            <button type="submit" class="btn btn-primary-neu btn-sm"><?= t('search') ?></button>
                        </form>
                    </div>

                    <?php if (empty($congestion)): ?>
                        <p class="text-muted text-center py-4">No data available.</p>
                    <?php else: ?>
                        <div class="d-flex flex-column gap-2">
                        <?php foreach ($congestion as $slot): ?>
                            <div class="d-flex align-items-center gap-3">
                                <div style="width:52px;font-size:.8rem;color:#64748b;font-weight:600;flex-shrink:0;">
                                    <?= $slot['label'] ?>
                                </div>
                                <div class="congestion-bar-wrap flex-grow-1">
                                    <div class="congestion-bar" style="width:<?= $slot['pct'] ?>%;background:<?= $slot['color'] ?>;"></div>
                                </div>
                                <div style="width:110px;font-size:.78rem;flex-shrink:0;">
                                    <span style="color:<?= $slot['color'] ?>;font-weight:600;">
                                        <?= $slot['predicted'] ?> <?= t('patients') ?>
                                    </span>
                                    <span class="badge ms-1"
                                          style="background:<?= $slot['color'] ?>22;color:<?= $slot['color'] ?>;border-radius:8px;font-size:.68rem;">
                                        <?= ucfirst($slot['load']) ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        </div>

                        <?php
                        $peaks = array_filter($congestion, fn($c) => $c['load'] === 'high');
                        $lows  = array_filter($congestion, fn($c) => $c['load'] === 'low');
                        if (!empty($peaks) && !empty($lows)):
                            $peakLabel = implode(', ', array_column(array_values($peaks), 'label'));
                            $lowLabel  = reset($lows)['label'];
                            $tip = ($LANG === 'ar')
                                ? "ساعات الذروة: <strong>{$peakLabel}</strong>. يُنصح بتوزيع المواعيد نحو <strong>{$lowLabel}</strong>."
                                : "Peak hours: <strong>{$peakLabel}</strong>. Consider moving appointments to <strong>{$lowLabel}</strong>.";
                        ?>
                        <div class="mt-3 p-3 rounded-3" style="background:#f0fdf4;box-shadow:var(--shadow-in);">
                            <i class="bi bi-lightbulb-fill me-2" style="color:#10b981;"></i>
                            <small style="color:#065f46;"><?= $tip ?></small>
                        </div>
                        <?php endif; ?>

                    <?php endif; ?>
                </div>
            </div>

            <!-- No-Show Risk -->
            <div class="col-lg-5">
                <div class="neu-card p-4 h-100">
                    <h6 class="fw-bold mb-3">
                        <i class="bi bi-person-x-fill me-2" style="color:#ef4444;"></i>
                        <?= t('no_show_risk') ?> — <?= $lblTomorrow ?>
                    </h6>

                    <?php if (empty($noShowRisks)): ?>
                        <div class="text-center py-4 text-muted">
                            <i class="bi bi-check-circle text-success" style="font-size:2rem;"></i>
                            <p class="mt-2 mb-0"><?= $lblNoAppts ?></p>
                        </div>
                    <?php else: ?>
                        <div class="d-flex flex-column gap-2">
                        <?php foreach (array_slice($noShowRisks, 0, 6) as $ns): ?>
                            <div class="d-flex align-items-center justify-content-between p-2 rounded-3"
                                 style="background:var(--bg);box-shadow:var(--shadow-in);">
                                <div>
                                    <div style="font-size:.82rem;font-weight:600;">
                                        <?= htmlspecialchars($ns['patient_name']) ?>
                                    </div>
                                    <div style="font-size:.73rem;color:#64748b;">
                                        <?= date('H:i', strtotime($ns['time_slot'])) ?>
                                        · Dr. <?= htmlspecialchars($ns['doctor_name']) ?>
                                    </div>
                                </div>
                                <span class="risk-<?= $ns['risk'] ?>"><?= $ns['score'] ?>%</span>
                            </div>
                        <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Patient Behavior Table -->
        <div class="neu-card p-4">
            <h6 class="fw-bold mb-3">
                <i class="bi bi-graph-up-arrow me-2" style="color:#0ea5e9;"></i>
                <?= t('behavior_analysis') ?>
            </h6>
            <div class="table-responsive">
                <table class="table neu-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th><?= t('name') ?></th>
                            <th class="text-center"><?= $lblAttend ?></th>
                            <th class="text-center"><?= $lblNoShow ?></th>
                            <th class="text-center"><?= $lblCancel ?></th>
                            <th><?= $lblTags ?></th>
                            <th class="text-center"><?= t('status') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($behaviors)): ?>
                        <tr><td colspan="6" class="text-center py-4 text-muted"><?= $lblNoData ?></td></tr>
                    <?php endif; ?>
                    <?php foreach ($behaviors as $b): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold" style="font-size:.85rem;"><?= htmlspecialchars($b['patient_name']) ?></div>
                                <div style="font-size:.74rem;color:#64748b;"><?= htmlspecialchars($b['patient_email']) ?></div>
                            </td>
                            <td class="text-center">
                                <span style="color:#10b981;font-weight:700;"><?= $b['attend_pct'] ?>%</span>
                            </td>
                            <td class="text-center">
                                <span style="color:#ef4444;font-weight:700;"><?= $b['noshow_pct'] ?>%</span>
                            </td>
                            <td class="text-center">
                                <span style="color:#f59e0b;font-weight:700;"><?= $b['cancel_pct'] ?>%</span>
                            </td>
                            <td style="font-size:.75rem;">
                                <?php if (empty($b['tags'])): ?>
                                    <span style="color:#94a3b8;">—</span>
                                <?php else: ?>
                                    <?php foreach ($b['tags'] as $tag):
                                        $tl = $tagLabels[$tag] ?? ['en' => $tag, 'ar' => $tag, 'color' => '#64748b'];
                                    ?>
                                    <span class="badge me-1"
                                          style="background:<?= $tl['color'] ?>22;color:<?= $tl['color'] ?>;border-radius:8px;">
                                        <?= htmlspecialchars($tl[$LANG]) ?>
                                    </span>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <span class="risk-<?= $b['risk'] ?>">
                                    <?= $riskLabels[$b['risk']] ?? $b['risk'] ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>
<?php include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/footer.php'; ?>
