<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/session.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/database.php';
requireRole('pharmacy');

$db  = getDB();
$uid = (int)$_SESSION['user_id'];

$s = $db->query("SELECT COUNT(*) c FROM prescriptions WHERE status='pending'");   $pending    = $s->fetch_assoc()['c'];
$s = $db->query("SELECT COUNT(*) c FROM prescriptions WHERE status='dispensed'"); $dispensed  = $s->fetch_assoc()['c'];
$s = $db->query("SELECT COUNT(*) c FROM prescriptions");                           $total      = $s->fetch_assoc()['c'];
$s = $db->query("SELECT COUNT(*) c FROM medications WHERE is_active=1");           $totalMeds  = $s->fetch_assoc()['c'];
$s = $db->query("SELECT COUNT(*) c FROM medications WHERE stock_quantity<=reorder_level AND is_active=1"); $lowStock   = $s->fetch_assoc()['c'];
$s = $db->query("SELECT COUNT(*) c FROM medications WHERE stock_quantity=0 AND is_active=1");              $outOfStock = $s->fetch_assoc()['c'];

$recentRx = $db->query("
    SELECT pr.*, u.name AS patient_name, d.name AS doctor_name, m.name AS med_name, m.unit
    FROM prescriptions pr
    JOIN users u ON u.id = pr.patient_id
    JOIN users d ON d.id = pr.doctor_id
    JOIN medications m ON m.id = pr.medication_id
    ORDER BY pr.created_at DESC LIMIT 8
");

$lowStockMeds = $db->query("
    SELECT * FROM medications
    WHERE stock_quantity <= reorder_level AND is_active = 1
    ORDER BY stock_quantity ASC LIMIT 6
");

$pageTitle = t('pharmacy_dashboard');
include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/header.php';
?>
<div class="d-flex">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <div class="main-content w-100">

        <div class="topbar">
            <div>
                <h5 class="mb-0 fw-bold" style="color:#10b981;"><i class="bi bi-capsule me-2"></i><?= t('pharmacy_dashboard') ?></h5>
                <small class="text-muted"><?= t('welcome_back') ?>, <?= htmlspecialchars($_SESSION['name']) ?></small>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <?php include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/lang_switcher.php'; ?>
                <span class="role-badge role-pharmacy"><?= t('pharmacy') ?></span>
                <span class="text-muted" style="font-size:.84rem;"><i class="bi bi-calendar3 me-1"></i><?= date('D, d M Y') ?></span>
            </div>
        </div>

        <!-- Stats -->
        <div class="row g-4 mb-4">
            <?php
            $cards = [
                ['label' => t('prescriptions'), 'value' => $total,      'icon' => 'file-earmark-medical', 'color' => '#10b981'],
                ['label' => t('pending'),        'value' => $pending,    'icon' => 'clock-history',        'color' => '#f59e0b'],
                ['label' => t('dispensed'),      'value' => $dispensed,  'icon' => 'check-circle-fill',    'color' => '#0ea5e9'],
                ['label' => t('medications'),    'value' => $totalMeds,  'icon' => 'capsule',              'color' => '#8b5cf6'],
                ['label' => t('low_stock'),      'value' => $lowStock,   'icon' => 'exclamation-triangle', 'color' => '#f97316'],
                ['label' => t('out_of_stock'),   'value' => $outOfStock, 'icon' => 'x-circle-fill',        'color' => '#ef4444'],
            ];
            foreach ($cards as $c):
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

        <div class="row g-4">
            <!-- Low Stock Alerts -->
            <div class="col-md-4">
                <div class="neu-card p-4 h-100">
                    <h6 class="fw-bold mb-3"><i class="bi bi-exclamation-triangle me-2" style="color:#f97316;"></i><?= t('low_stock_alerts') ?></h6>
                    <?php
                    $hasLow = false;
                    while ($m = $lowStockMeds->fetch_assoc()):
                        $hasLow  = true;
                        $isOut   = $m['stock_quantity'] == 0;
                        $color   = $isOut ? '#ef4444' : '#f97316';
                        $bg      = $isOut ? '#fee2e2' : '#fff7ed';
                    ?>
                    <div class="d-flex justify-content-between align-items-center p-2 rounded-3 mb-2"
                         style="background:<?= $bg ?>;box-shadow:var(--shadow-in);">
                        <div>
                            <div style="font-size:.82rem;font-weight:600;"><?= htmlspecialchars($m['name']) ?></div>
                            <div style="font-size:.72rem;color:#64748b;"><?= htmlspecialchars($m['category'] ?? '') ?></div>
                        </div>
                        <div class="text-end">
                            <div style="font-weight:700;color:<?= $color ?>;font-size:.9rem;"><?= $m['stock_quantity'] ?></div>
                            <div style="font-size:.68rem;color:#94a3b8;">/ <?= $m['reorder_level'] ?> min</div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                    <?php if (!$hasLow): ?>
                    <div class="text-center py-4 text-muted" style="font-size:.85rem;">
                        <i class="bi bi-check-circle text-success me-1"></i><?= t('all_stock_ok') ?>
                    </div>
                    <?php endif; ?>
                    <a href="/smart-clicnk/modules/pharmacy/inventory.php" class="btn btn-primary-neu w-100 mt-3">
                        <i class="bi bi-box-seam me-1"></i><?= t('manage_inventory') ?>
                    </a>
                </div>
            </div>

            <!-- Recent Prescriptions -->
            <div class="col-md-8">
                <div class="neu-card p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="fw-bold mb-0"><i class="bi bi-clock-history me-2" style="color:#10b981;"></i><?= t('recent_prescriptions') ?></h6>
                        <a href="/smart-clicnk/modules/pharmacy/prescriptions.php" class="btn btn-primary-neu btn-sm"><?= t('view_all') ?> <i class="bi bi-arrow-right ms-1"></i></a>
                    </div>
                    <div class="table-responsive">
                        <table class="table neu-table align-middle mb-0">
                            <thead>
                                <tr><th><?= t('patient_name') ?></th><th><?= t('medications') ?></th><th><?= t('doctor_name') ?></th><th><?= t('quantity') ?></th><th><?= t('status') ?></th><th></th></tr>
                            </thead>
                            <tbody>
                            <?php
                            $scMap = [
                                'pending'   => ['#fef3c7','#92400e'],
                                'dispensed' => ['#d1fae5','#065f46'],
                                'cancelled' => ['#fee2e2','#991b1b'],
                            ];
                            while ($pr = $recentRx->fetch_assoc()):
                                [$bg2, $cl2] = $scMap[$pr['status']] ?? ['#f1f5f9','#475569'];
                            ?>
                            <tr>
                                <td style="font-size:.84rem;"><?= htmlspecialchars($pr['patient_name']) ?></td>
                                <td>
                                    <div style="font-size:.83rem;font-weight:600;"><?= htmlspecialchars($pr['med_name']) ?></div>
                                    <div style="font-size:.73rem;color:#64748b;"><?= htmlspecialchars($pr['dosage'] ?? '') ?> <?= htmlspecialchars($pr['frequency'] ?? '') ?></div>
                                </td>
                                <td style="font-size:.82rem;">Dr. <?= htmlspecialchars($pr['doctor_name']) ?></td>
                                <td style="font-weight:600;"><?= $pr['quantity'] ?> <?= htmlspecialchars($pr['unit']) ?></td>
                                <td><span class="badge" style="background:<?= $bg2 ?>;color:<?= $cl2 ?>;border-radius:20px;font-size:.74rem;"><?= ucfirst($pr['status']) ?></span></td>
                                <td>
                                    <a href="/smart-clicnk/modules/pharmacy/prescriptions.php" class="btn btn-sm" style="background:#d1fae5;color:#065f46;border-radius:8px;">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>
<?php include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/footer.php'; ?>
