<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/session.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/database.php';
requireRole('receptionist');

$db  = getDB();
$uid = (int)$_SESSION['user_id'];
$message=''; $msgType='success';

$stmt=$db->prepare("SELECT * FROM users WHERE id=? LIMIT 1");
$stmt->bind_param('i',$uid); $stmt->execute();
$user=$stmt->get_result()->fetch_assoc(); $stmt->close();

if ($_SERVER['REQUEST_METHOD']==='POST') {
    $name    = trim($_POST['name']??'');
    $email   = trim($_POST['email']??'');
    $newPass = $_POST['new_password']??'';
    $confirm = $_POST['confirm']??'';

    if (!$name||!$email) { $message='Name and email required.'; $msgType='danger'; }
    elseif ($newPass!==''&&strlen($newPass)<6) { $message='Password min 6 chars.'; $msgType='danger'; }
    elseif ($newPass!==''&&$newPass!==$confirm) { $message='Passwords do not match.'; $msgType='danger'; }
    else {
        if ($newPass!=='') {
            $h=password_hash($newPass,PASSWORD_DEFAULT);
            $upd=$db->prepare("UPDATE users SET name=?,email=?,password=? WHERE id=?");
            $upd->bind_param('sssi',$name,$email,$h,$uid);
        } else {
            $upd=$db->prepare("UPDATE users SET name=?,email=? WHERE id=?");
            $upd->bind_param('ssi',$name,$email,$uid);
        }
        $upd->execute(); $upd->close();
        $_SESSION['name']=$name; $_SESSION['email']=$email;
        $message='Profile updated.'; $user['name']=$name; $user['email']=$email;
    }
}

$pageTitle='My Profile';
include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/header.php';
?>
<div class="d-flex">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <div class="main-content w-100">
        <div class="topbar">
            <h5 class="mb-0 fw-bold" style="color:#8b5cf6;"><i class="bi bi-person-circle me-2"></i>My Profile</h5>
            <span class="role-badge role-receptionist">Receptionist</span>
        </div>
        <?php if($message): ?><div class="alert alert-<?= $msgType ?> alert-neu"><?= htmlspecialchars($message) ?></div><?php endif; ?>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="neu-card p-4 text-center">
                    <div style="width:90px;height:90px;border-radius:50%;background:linear-gradient(135deg,#8b5cf6,#a78bfa);display:flex;align-items:center;justify-content:center;margin:0 auto 1rem;box-shadow:var(--shadow-out);">
                        <i class="bi bi-person-fill" style="font-size:2.5rem;color:#fff;"></i>
                    </div>
                    <h6 class="fw-bold"><?= htmlspecialchars($user['name']) ?></h6>
                    <p class="text-muted mb-2" style="font-size:.83rem;"><?= htmlspecialchars($user['email']) ?></p>
                    <span class="role-badge role-receptionist">Receptionist</span>
                    <hr>
                    <small class="text-muted">Joined <?= date('d M Y',strtotime($user['created_at'])) ?></small>
                </div>
            </div>
            <div class="col-md-8">
                <div class="neu-card p-4">
                    <h6 class="fw-bold mb-3">Edit Profile</h6>
                    <form method="POST" novalidate>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Full Name</label>
                            <input type="text" name="name" class="form-control form-control-neu" value="<?= htmlspecialchars($user['name']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Email</label>
                            <input type="email" name="email" class="form-control form-control-neu" value="<?= htmlspecialchars($user['email']) ?>" required>
                        </div>
                        <hr>
                        <p class="text-muted" style="font-size:.85rem;">Leave blank to keep current password.</p>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">New Password</label>
                            <input type="password" name="new_password" class="form-control form-control-neu" placeholder="Min. 6 characters">
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-semibold">Confirm Password</label>
                            <input type="password" name="confirm" class="form-control form-control-neu" placeholder="Repeat password">
                        </div>
                        <button type="submit" class="btn btn-primary-neu"><i class="bi bi-save me-1"></i>Save Changes</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/footer.php'; ?>
