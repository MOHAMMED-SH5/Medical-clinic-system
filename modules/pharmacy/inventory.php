<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/session.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/database.php';
requireRole('pharmacy');

$db      = getDB();
$uid     = (int)$_SESSION['user_id'];
$message = ''; $msgType = 'success';
$editMed = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'edit') {
        $name    = trim($_POST['name']    ?? '');
        $generic = trim($_POST['generic_name'] ?? '');
        $cat     = trim($_POST['category']     ?? '');
        $unit    = trim($_POST['unit']         ?? 'tablet');
        $stock   = (int)($_POST['stock_quantity'] ?? 0);
        $reorder = (int)($_POST['reorder_level']  ?? 10);
        $price   = (float)($_POST['unit_price']   ?? 0);
        $desc    = trim($_POST['description']     ?? '');

        if (!$name) {
            $message = 'Medication name required.'; $msgType = 'danger';
        } elseif ($action === 'add') {
            $stmt = $db->prepare("INSERT INTO medications (name,generic_name,category,unit,stock_quantity,reorder_level,unit_price,description,updated_at) VALUES (?,?,?,?,?,?,?,?,NOW())");
            $stmt->bind_param('ssssiids', $name, $generic, $cat, $unit, $stock, $reorder, $price, $desc);
            $stmt->execute(); $stmt->close();
            $message = 'Medication added.';
        } else {
            $mid = (int)($_POST['med_id'] ?? 0);
            $stmt = $db->prepare("UPDATE medications SET name=?,generic_name=?,category=?,unit=?,stock_quantity=?,reorder_level=?,unit_price=?,description=?,updated_at=NOW() WHERE id=?");
            $stmt->bind_param('ssssiidsi', $name, $generic, $cat, $unit, $stock, $reorder, $price, $desc, $mid);
            $stmt->execute(); $stmt->close();
            $message = 'Medication updated.';
        }

    } elseif ($action === 'restock') {
        $mid    = (int)($_POST['med_id']      ?? 0);
        $addQty = (int)($_POST['add_quantity'] ?? 0);
        if ($mid > 0 && $addQty > 0) {
            $upd = $db->prepare("UPDATE medications SET stock_quantity=stock_quantity+?, updated_at=NOW() WHERE id=?");
            $upd->bind_param('ii', $addQty, $mid); $upd->execute(); $upd->close();
            $message = "Added $addQty units to stock.";
        }

    } elseif ($action === 'toggle') {
        $mid = (int)($_POST['med_id'] ?? 0);
        if ($mid > 0) {
            $upd = $db->prepare("UPDATE medications SET is_active=1-is_active, updated_at=NOW() WHERE id=?");
            $upd->bind_param('i', $mid); $upd->execute(); $upd->close();
            $message = 'Status updated.';
        }
    }
}

if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $s = $db->prepare("SELECT * FROM medications WHERE id=?");
    $s->bind_param('i', $editId); $s->execute();
    $editMed = $s->get_result()->fetch_assoc(); $s->close();
}

$filter = $_GET['filter'] ?? 'all';

$sql = "SELECT * FROM medications WHERE 1=1";
if ($filter === 'low')  $sql .= " AND stock_quantity <= reorder_level AND is_active=1";
if ($filter === 'out')  $sql .= " AND stock_quantity = 0 AND is_active=1";
$sql .= " ORDER BY name";

$meds = $db->query($sql);

$pageTitle = 'Inventory';
include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/header.php';
?>
<div class="d-flex">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <div class="main-content w-100">

        <div class="topbar">
            <h5 class="mb-0 fw-bold" style="color:#10b981;"><i class="bi bi-box-seam me-2"></i>Medication Inventory</h5>
            <button class="btn btn-primary-neu btn-sm"
                    onclick="document.getElementById('addForm').classList.toggle('d-none')">
                <i class="bi bi-plus-lg me-1"></i>Add Medication
            </button>
        </div>

        <?php if ($message): ?>
        <div class="alert alert-<?= $msgType ?> alert-neu"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <!-- Add / Edit Form -->
        <div id="addForm" class="neu-card p-4 mb-4 <?= $editMed ? '' : 'd-none' ?>">
            <h6 class="fw-bold mb-3">
                <i class="bi bi-<?= $editMed ? 'pencil' : 'plus-circle' ?> me-2" style="color:#10b981;"></i>
                <?= $editMed ? 'Edit Medication' : 'Add New Medication' ?>
            </h6>
            <form method="POST" novalidate>
                <input type="hidden" name="action" value="<?= $editMed ? 'edit' : 'add' ?>">
                <?php if ($editMed): ?>
                <input type="hidden" name="med_id" value="<?= $editMed['id'] ?>">
                <?php endif; ?>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Brand Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control form-control-neu"
                               value="<?= htmlspecialchars($editMed['name'] ?? '') ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Generic Name</label>
                        <input type="text" name="generic_name" class="form-control form-control-neu"
                               value="<?= htmlspecialchars($editMed['generic_name'] ?? '') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Category</label>
                        <input type="text" name="category" class="form-control form-control-neu"
                               value="<?= htmlspecialchars($editMed['category'] ?? '') ?>" placeholder="e.g. Antibiotic">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold">Unit</label>
                        <select name="unit" class="form-select form-control-neu">
                            <?php foreach (['tablet','capsule','syrup','injection','cream','drops','sachet'] as $u): ?>
                            <option value="<?= $u ?>" <?= ($editMed['unit'] ?? 'tablet') === $u ? 'selected' : '' ?>><?= ucfirst($u) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold">Stock Qty</label>
                        <input type="number" name="stock_quantity" min="0" class="form-control form-control-neu"
                               value="<?= (int)($editMed['stock_quantity'] ?? 0) ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold">Reorder Level</label>
                        <input type="number" name="reorder_level" min="0" class="form-control form-control-neu"
                               value="<?= (int)($editMed['reorder_level'] ?? 10) ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold">Unit Price ($)</label>
                        <input type="number" name="unit_price" step="0.01" min="0" class="form-control form-control-neu"
                               value="<?= number_format((float)($editMed['unit_price'] ?? 0), 2) ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Description</label>
                        <input type="text" name="description" class="form-control form-control-neu"
                               value="<?= htmlspecialchars($editMed['description'] ?? '') ?>">
                    </div>
                </div>
                <div class="d-flex gap-2 mt-3">
                    <button type="submit" class="btn btn-primary-neu"><i class="bi bi-save me-1"></i>Save</button>
                    <a href="/smart-clicnk/modules/pharmacy/inventory.php" class="btn btn-secondary-neu">Cancel</a>
                </div>
            </form>
        </div>

        <!-- Filter tabs -->
        <div class="d-flex gap-2 mb-4 flex-wrap">
            <?php foreach (['all' => 'All', 'low' => 'Low Stock', 'out' => 'Out of Stock'] as $val => $label): ?>
            <a href="?filter=<?= $val ?>" class="btn btn-sm"
               style="<?= $filter === $val ? 'background:linear-gradient(135deg,#10b981,#34d399);color:#fff;' : 'background:var(--card-bg);color:var(--text);' ?>border-radius:12px;box-shadow:var(--shadow-out);">
                <?= $label ?>
            </a>
            <?php endforeach; ?>
        </div>

        <div class="neu-card p-4">
            <div class="table-responsive">
                <table class="table neu-table align-middle mb-0">
                    <thead>
                        <tr><th>Medication</th><th>Category</th><th>Unit</th><th>Stock</th><th>Reorder</th><th>Price</th><th>Status</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                    <?php $i = 1; while ($m = $meds->fetch_assoc()):
                        $isLow      = $m['stock_quantity'] <= $m['reorder_level'];
                        $isOut      = $m['stock_quantity'] == 0;
                        $stockColor = $isOut ? '#ef4444' : ($isLow ? '#f97316' : '#10b981');
                    ?>
                    <tr>
                        <td>
                            <div class="fw-semibold"><?= htmlspecialchars($m['name']) ?></div>
                            <?php if ($m['generic_name']): ?>
                            <div style="font-size:.76rem;color:#64748b;"><?= htmlspecialchars($m['generic_name']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td style="font-size:.83rem;"><?= htmlspecialchars($m['category'] ?? '—') ?></td>
                        <td style="font-size:.83rem;"><?= htmlspecialchars($m['unit']) ?></td>
                        <td>
                            <span style="font-weight:700;color:<?= $stockColor ?>;font-size:.95rem;"><?= $m['stock_quantity'] ?></span>
                            <?php if ($isLow && !$isOut): ?>
                            <span class="badge ms-1" style="background:#fff7ed;color:#f97316;border-radius:8px;font-size:.68rem;">Low</span>
                            <?php endif; ?>
                            <?php if ($isOut): ?>
                            <span class="badge ms-1" style="background:#fee2e2;color:#ef4444;border-radius:8px;font-size:.68rem;">Out</span>
                            <?php endif; ?>
                        </td>
                        <td style="color:#64748b;font-size:.83rem;"><?= $m['reorder_level'] ?></td>
                        <td style="font-weight:600;">$<?= number_format($m['unit_price'], 2) ?></td>
                        <td>
                            <span class="badge" style="background:<?= $m['is_active'] ? '#d1fae5' : '#f1f5f9' ?>;color:<?= $m['is_active'] ? '#065f46' : '#64748b' ?>;border-radius:20px;">
                                <?= $m['is_active'] ? 'Active' : 'Inactive' ?>
                            </span>
                        </td>
                        <td>
                            <!-- Restock -->
                            <form method="POST" class="d-inline"
                                  onsubmit="var q=prompt('Add quantity:');if(!q||isNaN(q)||parseInt(q)<=0)return false;this.querySelector('[name=add_quantity]').value=parseInt(q);">
                                <input type="hidden" name="action" value="restock">
                                <input type="hidden" name="med_id" value="<?= $m['id'] ?>">
                                <input type="hidden" name="add_quantity" value="0">
                                <button type="submit" class="btn btn-sm" style="background:#d1fae5;color:#065f46;border-radius:8px;" title="Restock">
                                    <i class="bi bi-plus-lg"></i>
                                </button>
                            </form>
                            <!-- Edit -->
                            <a href="?edit=<?= $m['id'] ?>" class="btn btn-sm ms-1" style="background:#dbeafe;color:#1d4ed8;border-radius:8px;" title="Edit">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <!-- Toggle -->
                            <form method="POST" class="d-inline">
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="med_id" value="<?= $m['id'] ?>">
                                <button type="submit" class="btn btn-sm ms-1" style="background:#f1f5f9;color:#64748b;border-radius:8px;" title="Toggle">
                                    <i class="bi bi-toggle-<?= $m['is_active'] ? 'on' : 'off' ?>"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php $i++; endwhile; ?>
                    <?php if ($i === 1): ?>
                    <tr><td colspan="8" class="text-center py-4 text-muted">No medications found.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>
<?php include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/footer.php'; ?>
