<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/session.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/database.php';
requireRole('receptionist');

$db     = getDB();
$search = trim($_GET['search'] ?? '');

$sql    = "SELECT u.id, u.name, u.email, u.is_active, u.created_at, pp.phone, pp.blood_type, pp.gender, pp.date_of_birth, COUNT(a.id) AS total_appts FROM users u LEFT JOIN patient_profiles pp ON pp.user_id=u.id LEFT JOIN appointments a ON a.patient_id=u.id WHERE u.role='patient'";
$params=[]; $types='';
if ($search!=='') { $sql.=" AND (u.name LIKE ? OR u.email LIKE ? OR pp.phone LIKE ?)"; $like="%$search%"; $params[]=$like;$params[]=$like;$params[]=$like; $types.='sss'; }
$sql.=" GROUP BY u.id ORDER BY u.name";

$stmt=$db->prepare($sql);
if ($types!=='') $stmt->bind_param($types,...$params);
$stmt->execute(); $patients=$stmt->get_result(); $stmt->close();

$pageTitle='Patients';
include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/header.php';
?>
<div class="d-flex">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <div class="main-content w-100">
        <div class="topbar">
            <h5 class="mb-0 fw-bold" style="color:#8b5cf6;"><i class="bi bi-people me-2"></i>Patients</h5>
            <span class="role-badge role-receptionist">Receptionist</span>
        </div>
        <div class="neu-card p-3 mb-4">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-9">
                    <label class="form-label fw-semibold">Search Patient</label>
                    <input type="text" name="search" class="form-control form-control-neu" value="<?= htmlspecialchars($search) ?>" placeholder="Name, email, or phone...">
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary-neu w-100"><i class="bi bi-search me-1"></i>Search</button>
                    <a href="/smart-clicnk/modules/receptionist/patients.php" class="btn btn-secondary-neu w-100"><i class="bi bi-x-lg"></i></a>
                </div>
            </form>
        </div>
        <?php if($patients->num_rows===0): ?>
        <div class="neu-card p-5 text-center"><i class="bi bi-people" style="font-size:3rem;color:#94a3b8;"></i><p class="text-muted mt-3">No patients found.</p></div>
        <?php else: ?>
        <div class="neu-card p-4">
            <div class="table-responsive">
                <table class="table neu-table align-middle mb-0">
                    <thead>
                        <tr><th>#</th><th>Patient</th><th>Contact</th><th>Blood</th><th>Gender</th><th>Age</th><th>Appointments</th><th>Status</th><th>Action</th></tr>
                    </thead>
                    <tbody>
                    <?php $i=1; while($p=$patients->fetch_assoc()): ?>
                    <tr>
                        <td><?= $i++ ?></td>
                        <td>
                            <div class="fw-semibold"><?= htmlspecialchars($p['name']) ?></div>
                            <div style="font-size:.8rem;color:#64748b;"><?= htmlspecialchars($p['email']) ?></div>
                        </td>
                        <td style="font-size:.84rem;"><?= htmlspecialchars($p['phone']?:'—') ?></td>
                        <td><?php if($p['blood_type']): ?><span class="badge" style="background:#fee2e2;color:#991b1b;border-radius:8px;"><?= $p['blood_type'] ?></span><?php else: ?>—<?php endif; ?></td>
                        <td style="font-size:.84rem;"><?= $p['gender']?ucfirst($p['gender']):'—' ?></td>
                        <td style="font-size:.84rem;"><?php if($p['date_of_birth']): echo (new DateTime($p['date_of_birth']))->diff(new DateTime())->y.' yrs'; else: echo '—'; endif; ?></td>
                        <td><span class="badge" style="background:#dbeafe;color:#1d4ed8;border-radius:20px;"><?= $p['total_appts'] ?></span></td>
                        <td><?php if($p['is_active']??1): ?><span class="badge" style="background:#d1fae5;color:#065f46;border-radius:20px;">Active</span><?php else: ?><span class="badge" style="background:#fee2e2;color:#991b1b;border-radius:20px;">Inactive</span><?php endif; ?></td>
                        <td>
                            <a href="/smart-clicnk/modules/receptionist/book_appointment.php?patient_id=<?= $p['id'] ?>" class="btn btn-sm" style="background:#ede9fe;color:#5b21b6;border-radius:8px;font-size:.8rem;">
                                <i class="bi bi-calendar-plus me-1"></i>Book
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/footer.php'; ?>
