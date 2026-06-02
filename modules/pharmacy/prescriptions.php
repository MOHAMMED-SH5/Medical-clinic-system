<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/session.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/database.php';
requireRole('pharmacy');

$db           = getDB();
$uid          = (int)$_SESSION['user_id'];
$filterStatus = $_GET['status'] ?? '';
$search       = trim($_GET['search'] ?? '');
$message      = ''; $msgType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $prid   = (int)($_POST['prescription_id'] ?? 0);

    if ($action === 'dispense' && $prid) {
        $s = $db->prepare("SELECT medication_id, quantity FROM prescriptions WHERE id=? AND status='pending'");
        $s->bind_param('i', $prid); $s->execute();
        $prRow = $s->get_result()->fetch_assoc(); $s->close();

        if ($prRow) {
            $medId = (int)$prRow['medication_id'];
            $qty   = (int)$prRow['quantity'];

            $upd = $db->prepare("UPDATE medications SET stock_quantity=GREATEST(0,stock_quantity-?), updated_at=NOW() WHERE id=?");
            $upd->bind_param('ii', $qty, $medId); $upd->execute(); $upd->close();

            $upd2 = $db->prepare("UPDATE prescriptions SET status='dispensed', dispensed_by=?, dispensed_at=NOW(), updated_at=NOW() WHERE id=?");
            $upd2->bind_param('ii', $uid, $prid); $upd2->execute(); $upd2->close();

            $message = t('rx_dispensed');
        } else {
            $message = t('no_records'); $msgType = 'warning';
        }

    } elseif ($action === 'cancel' && $prid) {
        $upd = $db->prepare("UPDATE prescriptions SET status='cancelled', updated_at=NOW() WHERE id=? AND status='pending'");
        $upd->bind_param('i', $prid); $upd->execute(); $upd->close();
        $message = t('rx_cancelled'); $msgType = 'warning';
    }
}

$sql    = "SELECT pr.*, u.name AS patient_name, d.name AS doctor_name, m.name AS med_name, m.unit, m.stock_quantity
           FROM prescriptions pr
           JOIN users u ON u.id = pr.patient_id
           JOIN users d ON d.id = pr.doctor_id
           JOIN medications m ON m.id = pr.medication_id
           WHERE 1=1";
$params = []; $types = '';

if ($filterStatus !== '') { $sql .= " AND pr.status=?"; $params[] = $filterStatus; $types .= 's'; }
if ($search !== '')       { $like = "%$search%"; $sql .= " AND (u.name LIKE ? OR m.name LIKE ?)"; $params[] = $like; $params[] = $like; $types .= 'ss'; }
$sql .= " ORDER BY pr.created_at DESC";

$stmt = $db->prepare($sql);
if ($types !== '') $stmt->bind_param($types, ...$params);
$stmt->execute(); $prescriptions = $stmt->get_result(); $stmt->close();

$pageTitle = t('prescriptions');
include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/header.php';
?>
<div class="d-flex">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <div class="main-content w-100">

        <div class="topbar">
            <h5 class="mb-0 fw-bold" style="color:#10b981;"><i class="bi bi-file-earmark-medical me-2"></i><?= t('prescriptions') ?></h5>
            <?php include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/lang_switcher.php'; ?>
        </div>

        <?php if ($message): ?>
        <div class="alert alert-<?= $msgType ?> alert-neu"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <!-- Status tabs -->
        <div class="d-flex gap-2 mb-4 flex-wrap align-items-center">
            <?php foreach (['' => t('all'), 'pending' => t('pending'), 'dispensed' => t('dispensed'), 'cancelled' => t('cancelled')] as $val => $label): ?>
            <a href="?status=<?= $val ?>&search=<?= urlencode($search) ?>" class="btn btn-sm"
               style="<?= $filterStatus === $val ? 'background:linear-gradient(135deg,#10b981,#34d399);color:#fff;' : 'background:var(--card-bg);color:var(--text);' ?>border-radius:12px;box-shadow:var(--shadow-out);">
                <?= $label ?>
            </a>
            <?php endforeach; ?>
            <form method="GET" class="ms-auto d-flex gap-2">
                <input type="hidden" name="status" value="<?= htmlspecialchars($filterStatus) ?>">
                <input type="text" name="search" class="form-control form-control-neu"
                       style="font-size:.83rem;padding:.4rem .8rem;min-width:200px;"
                       value="<?= htmlspecialchars($search) ?>" placeholder="<?= t('search') ?>...">
                <button type="submit" class="btn btn-primary-neu btn-sm"><i class="bi bi-search"></i></button>
            </form>
        </div>

        <div class="neu-card p-4">
            <div class="table-responsive">
                <table class="table neu-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th><?= t('patient_name') ?></th><th><?= t('medications') ?></th><th><?= t('doctor_name') ?></th>
                            <th><?= t('dosage') ?></th><th><?= t('quantity') ?></th><th><?= t('stock_status') ?></th><th><?= t('status') ?></th><th><?= t('date') ?></th><th><?= t('action') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php
                    $scMap = [
                        'pending'   => ['#fef3c7','#92400e'],
                        'dispensed' => ['#d1fae5','#065f46'],
                        'cancelled' => ['#fee2e2','#991b1b'],
                    ];
                    $i = 1;
                    while ($pr = $prescriptions->fetch_assoc()):
                        [$bg, $cl] = $scMap[$pr['status']] ?? ['#f1f5f9','#475569'];
                    ?>
                    <tr>
                        <td style="font-size:.84rem;font-weight:600;"><?= htmlspecialchars($pr['patient_name']) ?></td>
                        <td>
                            <div style="font-weight:600;font-size:.85rem;"><?= htmlspecialchars($pr['med_name']) ?></div>
                            <div style="font-size:.74rem;color:#64748b;"><?= htmlspecialchars($pr['unit']) ?></div>
                        </td>
                        <td style="font-size:.82rem;">Dr. <?= htmlspecialchars($pr['doctor_name']) ?></td>
                        <td style="font-size:.82rem;color:#64748b;">
                            <?= htmlspecialchars($pr['dosage'] ?? '—') ?><br>
                            <span style="font-size:.74rem;"><?= htmlspecialchars($pr['frequency'] ?? '') ?></span>
                        </td>
                        <td style="font-weight:700;"><?= $pr['quantity'] ?></td>
                        <td>
                            <?php if ($pr['stock_quantity'] == 0): ?>
                                <span style="color:#ef4444;font-size:.8rem;font-weight:600;">Out</span>
                            <?php elseif ($pr['stock_quantity'] < 20): ?>
                                <span style="color:#f97316;font-size:.8rem;font-weight:600;"><?= $pr['stock_quantity'] ?></span>
                            <?php else: ?>
                                <span style="color:#10b981;font-size:.8rem;"><?= $pr['stock_quantity'] ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge" style="background:<?= $bg ?>;color:<?= $cl ?>;border-radius:20px;">
                                <?= ucfirst($pr['status']) ?>
                            </span>
                        </td>
                        <td style="font-size:.78rem;color:#64748b;"><?= date('d M Y', strtotime($pr['created_at'])) ?></td>
                        <td>
                            <?php if ($pr['status'] === 'pending'): ?>
                            <form method="POST" class="d-inline" onsubmit="return confirm('<?= t('dispense_confirm') ?>')">
                                <input type="hidden" name="status" value="<?= htmlspecialchars($filterStatus) ?>">
                                <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
                                <input type="hidden" name="prescription_id" value="<?= $pr['id'] ?>">
                                <input type="hidden" name="action" value="dispense">
                                <button type="submit" class="btn btn-sm"
                                        style="background:#d1fae5;color:#065f46;border-radius:8px;"
                                        <?= $pr['stock_quantity'] < $pr['quantity'] ? 'disabled title="Insufficient stock"' : '' ?>>
                                    <i class="bi bi-check2-circle"></i>
                                </button>
                            </form>
                            <form method="POST" class="d-inline" onsubmit="return confirm('<?= t('cancel_rx_confirm') ?>')">
                                <input type="hidden" name="status" value="<?= htmlspecialchars($filterStatus) ?>">
                                <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
                                <input type="hidden" name="prescription_id" value="<?= $pr['id'] ?>">
                                <input type="hidden" name="action" value="cancel">
                                <button type="submit" class="btn btn-sm ms-1" style="background:#fee2e2;color:#991b1b;border-radius:8px;">
                                    <i class="bi bi-x"></i>
                                </button>
                            </form>
                            <?php elseif ($pr['dispensed_at']): ?>
                                <small class="text-muted" style="font-size:.74rem;"><?= date('d M', strtotime($pr['dispensed_at'])) ?></small>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php $i++; endwhile; ?>
                    <?php if ($i === 1): ?>
                    <tr><td colspan="9" class="text-center py-4 text-muted">No prescriptions found.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>
<?php include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/footer.php'; ?>
