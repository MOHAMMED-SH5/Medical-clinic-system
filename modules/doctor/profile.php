<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/session.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/database.php';
requireRole('doctor');

$db  = getDB();
$uid = (int)$_SESSION['user_id'];
$message = ''; $msgType = 'success';

$stmt = $db->prepare("SELECT * FROM users WHERE id=? LIMIT 1");
$stmt->bind_param('i', $uid); $stmt->execute();
$user = $stmt->get_result()->fetch_assoc(); $stmt->close();

$stmt = $db->prepare("SELECT * FROM doctor_profiles WHERE user_id=? LIMIT 1");
$stmt->bind_param('i', $uid); $stmt->execute();
$profile = $stmt->get_result()->fetch_assoc(); $stmt->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['name'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $spec    = trim($_POST['specialization'] ?? '');
    $phone   = trim($_POST['phone'] ?? '');
    $bio     = trim($_POST['bio'] ?? '');
    $license = trim($_POST['license_number'] ?? '');
    $exp     = (int)($_POST['experience_years'] ?? 0);
    $fee     = (float)($_POST['consultation_fee'] ?? 0);
    $newPass = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm'] ?? '';

    if ($name === '' || $email === '') {
        $message = t('required_fields'); $msgType = 'danger';
    } elseif ($newPass !== '' && strlen($newPass) < 6) {
        $message = t('password_min'); $msgType = 'danger';
    } elseif ($newPass !== '' && $newPass !== $confirm) {
        $message = t('password_mismatch'); $msgType = 'danger';
    } else {
        if ($newPass !== '') {
            $hash = password_hash($newPass, PASSWORD_DEFAULT);
            $upd  = $db->prepare("UPDATE users SET name=?, email=?, password=? WHERE id=?");
            $upd->bind_param('sssi', $name, $email, $hash, $uid);
        } else {
            $upd = $db->prepare("UPDATE users SET name=?, email=? WHERE id=?");
            $upd->bind_param('ssi', $name, $email, $uid);
        }
        $upd->execute(); $upd->close();
        $_SESSION['name'] = $name; $_SESSION['email'] = $email;

        $ups = $db->prepare("INSERT INTO doctor_profiles
                (user_id, specialization, phone, bio, license_number, experience_years, consultation_fee)
            VALUES (?,?,?,?,?,?,?)
            ON DUPLICATE KEY UPDATE
                specialization=VALUES(specialization), phone=VALUES(phone), bio=VALUES(bio),
                license_number=VALUES(license_number), experience_years=VALUES(experience_years),
                consultation_fee=VALUES(consultation_fee)");
        $ups->bind_param('issssid', $uid, $spec, $phone, $bio, $license, $exp, $fee);
        $ups->execute(); $ups->close();

        $message = t('profile_updated');
        $stmt = $db->prepare("SELECT * FROM doctor_profiles WHERE user_id=? LIMIT 1");
        $stmt->bind_param('i', $uid); $stmt->execute();
        $profile = $stmt->get_result()->fetch_assoc(); $stmt->close();
        $user['name'] = $name; $user['email'] = $email;
    }
}

$specializations = ['General Medicine','Cardiology','Dermatology','Endocrinology',
    'Gastroenterology','Neurology','Oncology','Ophthalmology','Orthopedics',
    'Pediatrics','Psychiatry','Pulmonology','Radiology','Rheumatology','Urology','Other'];

$pageTitle = t('my_profile');
include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/header.php';
?>

<div class="d-flex">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <div class="main-content w-100">
        <div class="topbar">
            <div>
                <h5 class="mb-0 fw-bold" style="color:var(--secondary);">
                    <i class="bi bi-person-badge me-2"></i><?= t('my_profile') ?>
                </h5>
                <small class="text-muted"><?= t('welcome_back') ?>, Dr. <?= htmlspecialchars($_SESSION['name']) ?></small>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <?php include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/lang_switcher.php'; ?>
                <span class="role-badge role-doctor"><?= t('doctor') ?></span>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?= $msgType ?> alert-neu"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-md-3">
                <div class="neu-card p-4 text-center">
                    <div style="width:90px;height:90px;border-radius:50%;background:linear-gradient(135deg,var(--secondary),#34d399);display:flex;align-items:center;justify-content:center;margin:0 auto 1rem;box-shadow:var(--shadow-out);">
                        <i class="bi bi-person-fill" style="font-size:2.5rem;color:#fff;"></i>
                    </div>
                    <h6 class="fw-bold">Dr. <?= htmlspecialchars($user['name']) ?></h6>
                    <p class="text-muted mb-1" style="font-size:.83rem;"><?= htmlspecialchars($user['email']) ?></p>
                    <span class="role-badge role-doctor"><?= t('doctor') ?></span>
                    <?php if ($profile && $profile['specialization']): ?>
                    <div class="mt-2" style="color:var(--secondary);font-size:.85rem;font-weight:600;"><?= htmlspecialchars($profile['specialization']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-md-9">
                <div class="neu-card p-4">
                    <h6 class="fw-bold mb-3"><?= t('edit_profile') ?></h6>
                    <form method="POST" novalidate>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold"><?= t('full_name') ?></label>
                                <input type="text" name="name" class="form-control form-control-neu" value="<?= htmlspecialchars($user['name']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold"><?= t('email') ?></label>
                                <input type="email" name="email" class="form-control form-control-neu" value="<?= htmlspecialchars($user['email']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold"><?= t('specialization') ?></label>
                                <select name="specialization" class="form-control form-control-neu">
                                    <option value="">--</option>
                                    <?php foreach ($specializations as $sp): ?>
                                        <option value="<?= $sp ?>" <?= ($profile['specialization']??'')===$sp?'selected':'' ?>><?= $sp ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold"><?= t('phone') ?? 'Phone' ?></label>
                                <input type="text" name="phone" class="form-control form-control-neu" value="<?= htmlspecialchars($profile['phone']??'') ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold"><?= t('experience') ?></label>
                                <input type="number" name="experience_years" class="form-control form-control-neu" value="<?= (int)($profile['experience_years']??0) ?>" min="0" max="60">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold"><?= t('consultation_fee') ?></label>
                                <input type="number" step="0.01" name="consultation_fee" class="form-control form-control-neu" value="<?= number_format((float)($profile['consultation_fee']??0),2) ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold"><?= t('brand_name') ?? 'License' ?></label>
                                <input type="text" name="license_number" class="form-control form-control-neu" value="<?= htmlspecialchars($profile['license_number']??'') ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold"><?= t('description') ?></label>
                                <textarea name="bio" class="form-control form-control-neu" rows="3"><?= htmlspecialchars($profile['bio']??'') ?></textarea>
                            </div>
                        </div>
                        <hr class="my-3">
                        <p class="text-muted mb-2" style="font-size:.85rem;"><?= t('password_hint') ?></p>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold"><?= t('new_password') ?></label>
                                <input type="password" name="new_password" class="form-control form-control-neu">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold"><?= t('confirm_password') ?></label>
                                <input type="password" name="confirm" class="form-control form-control-neu">
                            </div>
                        </div>
                        <div class="mt-4">
                            <button type="submit" class="btn btn-primary-neu">
                                <i class="bi bi-save me-1"></i><?= t('save_changes') ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/footer.php'; ?>
