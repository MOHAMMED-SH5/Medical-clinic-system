<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/session.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/database.php';
requireRole('admin');

$db = getDB();

$stats = [];
$roles_list = ['doctor','patient','receptionist','insurance','pharmacy'];
foreach ($roles_list as $r) {
    $s = $db->prepare("SELECT COUNT(*) AS cnt FROM users WHERE role = ?");
    $s->bind_param('s', $r); $s->execute();
    $stats[$r] = $s->get_result()->fetch_assoc()['cnt']; $s->close();
}
$totalUsers = $db->query("SELECT COUNT(*) AS cnt FROM users")->fetch_assoc()['cnt'];

$apptExists = $db->query("SHOW TABLES LIKE 'appointments'")->num_rows > 0;
$apptToday = 0; $apptTotal = 0; $apptPending = 0;
if ($apptExists) {
    $today = date('Y-m-d');
    $apptToday   = $db->query("SELECT COUNT(*) AS c FROM appointments WHERE appointment_date='$today'")->fetch_assoc()['c'];
    $apptTotal   = $db->query("SELECT COUNT(*) AS c FROM appointments")->fetch_assoc()['c'];
    $apptPending = $db->query("SELECT COUNT(*) AS c FROM appointments WHERE status='pending'")->fetch_assoc()['c'];
}

$pageTitle = t('dashboard');
include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/header.php';
?>

<div class="d-flex">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <div class="main-content w-100">
        <div class="topbar">
            <div>
                <h5 class="mb-0 fw-bold" style="color:var(--primary);">
                    <i class="bi bi-speedometer2 me-2"></i><?= t('admin_panel') ?>
                </h5>
                <small class="text-muted"><?= t('welcome_back') ?>, <?= htmlspecialchars($_SESSION['name']) ?></small>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <?php include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/lang_switcher.php'; ?>
                <span class="role-badge role-admin"><?= t('admin_panel') ?></span>
                <span class="text-muted" style="font-size:.84rem;">
                    <i class="bi bi-calendar3 me-1"></i><?= date('D, d M Y') ?>
                </span>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <?php
            $cards = [
                ['label'=>t('total_users'),        'value'=>$totalUsers,          'icon'=>'people-fill',     'color'=>'#0ea5e9'],
                ['label'=>t('doctors'),             'value'=>$stats['doctor'],     'icon'=>'heart-pulse-fill','color'=>'#10b981'],
                ['label'=>t('patients'),            'value'=>$stats['patient'],    'icon'=>'person-heart',    'color'=>'#f59e0b'],
                ['label'=>t('today_appointments'), 'value'=>$apptToday,           'icon'=>'calendar-day',    'color'=>'#8b5cf6'],
                ['label'=>t('pending'),             'value'=>$apptPending,         'icon'=>'clock-history',   'color'=>'#ec4899'],
                ['label'=>t('total_appointments'), 'value'=>$apptTotal,           'icon'=>'calendar-check',  'color'=>'#ef4444'],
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

        <div class="neu-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0"><i class="bi bi-clock-history me-2" style="color:var(--primary);"></i><?= t('recent_registrations') ?></h6>
                <a href="/smart-clicnk/modules/admin/users.php" class="btn btn-primary-neu btn-sm">
                    <?= t('view_all') ?> <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>
            <div class="table-responsive">
                <table class="table neu-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th><?= t('name') ?></th>
                            <th><?= t('email') ?></th>
                            <th><?= t('role') ?></th>
                            <th><?= t('status') ?></th>
                            <th><?= t('joined') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php
                    $res = $db->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 10");
                    $i = 1;
                    while ($u = $res->fetch_assoc()):
                    ?>
                        <tr>
                            <td><?= $i++ ?></td>
                            <td><i class="bi bi-person-circle me-1" style="color:var(--primary);"></i><?= htmlspecialchars($u['name']) ?></td>
                            <td><?= htmlspecialchars($u['email']) ?></td>
                            <td><span class="role-badge role-<?= $u['role'] ?>"><?= t($u['role']) ?></span></td>
                            <td>
                                <?php if ($u['is_active'] ?? 1): ?>
                                    <span class="badge" style="background:#d1fae5;color:#065f46;border-radius:20px;"><?= t('active') ?></span>
                                <?php else: ?>
                                    <span class="badge" style="background:#fee2e2;color:#991b1b;border-radius:20px;"><?= t('inactive') ?></span>
                                <?php endif; ?>
                            </td>
                            <td style="font-size:.83rem;color:#64748b;"><?= date('d M Y', strtotime($u['created_at'])) ?></td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/footer.php'; ?>
