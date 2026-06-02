<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/session.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/database.php';
requireRole('patient');

$db  = getDB();
$uid = (int)$_SESSION['user_id'];
$message=''; $msgType='success';

$stmt=$db->prepare("SELECT * FROM users WHERE id=? LIMIT 1");
$stmt->bind_param('i',$uid); $stmt->execute();
$user=$stmt->get_result()->fetch_assoc(); $stmt->close();

$stmt=$db->prepare("SELECT * FROM patient_profiles WHERE user_id=? LIMIT 1");
$stmt->bind_param('i',$uid); $stmt->execute();
$profile=$stmt->get_result()->fetch_assoc(); $stmt->close();

if ($_SERVER['REQUEST_METHOD']==='POST') {
    $name    = trim($_POST['name']??'');
    $email   = trim($_POST['email']??'');
    $phone   = trim($_POST['phone']??'');
    $dob     = $_POST['date_of_birth']??'';
    $gender  = $_POST['gender']??'';
    $blood   = $_POST['blood_type']??'';
    $address = trim($_POST['address']??'');
    $ecName  = trim($_POST['emergency_contact_name']??'');
    $ecPhone = trim($_POST['emergency_contact_phone']??'');
    $allergy = trim($_POST['allergies']??'');
    $chronic = trim($_POST['chronic_conditions']??'');
    $newPass = $_POST['new_password']??'';
    $confirm = $_POST['confirm']??'';

    if (!$name || !$email) { $message=t('required_fields'); $msgType='danger'; }
    elseif ($newPass!=='' && strlen($newPass)<6) { $message=t('password_min'); $msgType='danger'; }
    elseif ($newPass!=='' && $newPass!==$confirm) { $message=t('password_mismatch'); $msgType='danger'; }
    else {
        if ($newPass!=='') {
            $hash=password_hash($newPass,PASSWORD_DEFAULT);
            $upd=$db->prepare("UPDATE users SET name=?,email=?,password=? WHERE id=?");
            $upd->bind_param('sssi',$name,$email,$hash,$uid);
        } else {
            $upd=$db->prepare("UPDATE users SET name=?,email=? WHERE id=?");
            $upd->bind_param('ssi',$name,$email,$uid);
        }
        $upd->execute(); $upd->close();
        $_SESSION['name']=$name; $_SESSION['email']=$email;

        $validGenders=['male','female','other'];
        $validBlood=['A+','A-','B+','B-','AB+','AB-','O+','O-'];
        if (!in_array($gender,$validGenders,true)) $gender=null;
        if (!in_array($blood,$validBlood,true)) $blood=null;
        $dobVal = $dob!==''?$dob:null;

        $ups=$db->prepare("INSERT INTO patient_profiles (user_id,date_of_birth,gender,blood_type,phone,address,emergency_contact_name,emergency_contact_phone,allergies,chronic_conditions) VALUES (?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE date_of_birth=VALUES(date_of_birth),gender=VALUES(gender),blood_type=VALUES(blood_type),phone=VALUES(phone),address=VALUES(address),emergency_contact_name=VALUES(emergency_contact_name),emergency_contact_phone=VALUES(emergency_contact_phone),allergies=VALUES(allergies),chronic_conditions=VALUES(chronic_conditions)");
        $ups->bind_param('isssssssss',$uid,$dobVal,$gender,$blood,$phone,$address,$ecName,$ecPhone,$allergy,$chronic);
        $ups->execute(); $ups->close();

        $message=t('profile_updated');
        $user['name']=$name; $user['email']=$email;

        $stmt=$db->prepare("SELECT * FROM patient_profiles WHERE user_id=? LIMIT 1");
        $stmt->bind_param('i',$uid); $stmt->execute();
        $profile=$stmt->get_result()->fetch_assoc(); $stmt->close();
    }
}

$pageTitle=t('my_profile');
include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/header.php';
?>
<div class="d-flex">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <div class="main-content w-100">
        <div class="topbar">
            <div>
                <h5 class="mb-0 fw-bold" style="color:#f59e0b;"><i class="bi bi-person-circle me-2"></i><?= t('my_profile') ?></h5>
                <small class="text-muted"><?= t('welcome_back') ?>, <?= htmlspecialchars($_SESSION['name']) ?></small>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <?php include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/lang_switcher.php'; ?>
                <span class="role-badge role-patient"><?= t('patient') ?></span>
            </div>
        </div>

        <?php if($message): ?><div class="alert alert-<?= $msgType ?> alert-neu"><?= htmlspecialchars($message) ?></div><?php endif; ?>

        <div class="row g-4">
            <!-- Avatar card -->
            <div class="col-md-3">
                <div class="neu-card p-4 text-center">
                    <div style="width:90px;height:90px;border-radius:50%;background:linear-gradient(135deg,#f59e0b,#fbbf24);display:flex;align-items:center;justify-content:center;margin:0 auto 1rem;box-shadow:var(--shadow-out);">
                        <i class="bi bi-person-fill" style="font-size:2.5rem;color:#fff;"></i>
                    </div>
                    <h6 class="fw-bold"><?= htmlspecialchars($user['name']) ?></h6>
                    <p class="text-muted mb-1" style="font-size:.83rem;"><?= htmlspecialchars($user['email']) ?></p>
                    <span class="role-badge role-patient"><?= t('patient') ?></span>
                    <?php if($profile): ?>
                    <hr>
                    <div class="row g-2 mt-1">
                        <?php if($profile['blood_type']): ?>
                        <div class="col-6"><div class="neu-card-inset p-2 text-center"><div class="fw-bold" style="color:#ef4444;"><?= $profile['blood_type'] ?></div><div style="font-size:.7rem;color:#64748b;"><?= t('blood_type') ?></div></div></div>
                        <?php endif; ?>
                        <?php if($profile['date_of_birth']): $age=(new DateTime($profile['date_of_birth']))->diff(new DateTime())->y; ?>
                        <div class="col-6"><div class="neu-card-inset p-2 text-center"><div class="fw-bold" style="color:var(--primary);"><?= $age ?></div><div style="font-size:.7rem;color:#64748b;"><?= t('age') ?></div></div></div>
                        <?php endif; ?>
                    </div>
                    <?php if($profile['allergies'] && $profile['allergies']!=='None'): ?>
                    <div class="mt-2 p-2 rounded-3" style="background:#fee2e2;font-size:.78rem;">
                        <i class="bi bi-exclamation-triangle me-1" style="color:#ef4444;"></i>
                        <strong style="color:#991b1b;"><?= t('allergies') ?>:</strong><br>
                        <span style="color:#7f1d1d;"><?= htmlspecialchars($profile['allergies']) ?></span>
                    </div>
                    <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Form -->
            <div class="col-md-9">
                <div class="neu-card p-4">
                    <form method="POST" novalidate>
                        <!-- Personal info -->
                        <h6 class="fw-bold mb-3" style="color:var(--primary);"><i class="bi bi-person me-2"></i><?= t('personal_info') ?></h6>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold"><?= t('full_name') ?></label>
                                <input type="text" name="name" class="form-control form-control-neu" value="<?= htmlspecialchars($user['name']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold"><?= t('email') ?></label>
                                <input type="email" name="email" class="form-control form-control-neu" value="<?= htmlspecialchars($user['email']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold"><?= t('phone') ?></label>
                                <input type="text" name="phone" class="form-control form-control-neu" value="<?= htmlspecialchars($profile['phone']??'') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold"><?= t('date_of_birth') ?></label>
                                <input type="date" name="date_of_birth" class="form-control form-control-neu" value="<?= htmlspecialchars($profile['date_of_birth']??'') ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold"><?= t('gender') ?></label>
                                <select name="gender" class="form-control form-control-neu">
                                    <option value="">--</option>
                                    <?php foreach(['male','female','other'] as $g): ?>
                                    <option value="<?= $g ?>" <?= ($profile['gender']??'')===$g?'selected':'' ?>><?= ucfirst($g) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold"><?= t('blood_type') ?></label>
                                <select name="blood_type" class="form-control form-control-neu">
                                    <option value="">--</option>
                                    <?php foreach(['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $bt): ?>
                                    <option value="<?= $bt ?>" <?= ($profile['blood_type']??'')===$bt?'selected':'' ?>><?= $bt ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold"><?= t('address') ?></label>
                                <input type="text" name="address" class="form-control form-control-neu" value="<?= htmlspecialchars($profile['address']??'') ?>">
                            </div>
                        </div>

                        <!-- Medical info -->
                        <h6 class="fw-bold mb-3" style="color:var(--secondary);"><i class="bi bi-heart-pulse me-2"></i><?= t('medical_info') ?></h6>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold"><?= t('allergies') ?></label>
                                <textarea name="allergies" class="form-control form-control-neu" rows="2"><?= htmlspecialchars($profile['allergies']??'') ?></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold"><?= t('chronic_conditions') ?></label>
                                <textarea name="chronic_conditions" class="form-control form-control-neu" rows="2"><?= htmlspecialchars($profile['chronic_conditions']??'') ?></textarea>
                            </div>
                        </div>

                        <!-- Emergency contact -->
                        <h6 class="fw-bold mb-3" style="color:#ef4444;"><i class="bi bi-telephone-fill me-2"></i><?= t('emergency_contact') ?></h6>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold"><?= t('contact_name') ?></label>
                                <input type="text" name="emergency_contact_name" class="form-control form-control-neu" value="<?= htmlspecialchars($profile['emergency_contact_name']??'') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold"><?= t('contact_phone') ?></label>
                                <input type="text" name="emergency_contact_phone" class="form-control form-control-neu" value="<?= htmlspecialchars($profile['emergency_contact_phone']??'') ?>">
                            </div>
                        </div>

                        <!-- Password -->
                        <h6 class="fw-bold mb-3"><i class="bi bi-lock me-2"></i><?= t('change_password') ?> <small class="text-muted fw-normal">(<?= t('password_hint') ?>)</small></h6>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold"><?= t('new_password') ?></label>
                                <input type="password" name="new_password" class="form-control form-control-neu">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold"><?= t('confirm_password') ?></label>
                                <input type="password" name="confirm" class="form-control form-control-neu">
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary-neu"><i class="bi bi-save me-1"></i><?= t('save_changes') ?></button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/footer.php'; ?>
