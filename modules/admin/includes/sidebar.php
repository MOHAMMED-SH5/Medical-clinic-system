<?php
$current = basename($_SERVER['PHP_SELF']);
$inAI    = (strpos($_SERVER['PHP_SELF'], '/modules/ai/') !== false);
if (!function_exists('t')) {
    require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/lang.php';
}
?>
<nav class="sidebar d-flex flex-column">
    <div class="logo">
        <i class="bi bi-hospital-fill"></i><br>
        <?= t('app_name') ?>
        <div style="font-size:.72rem;color:#64748b;font-weight:400;margin-top:2px;"><?= t('admin_panel') ?></div>
    </div>

    <ul class="nav flex-column flex-grow-1">
        <li class="nav-item">
            <a class="nav-link <?= $current==='dashboard.php'&&!$inAI?'active':'' ?>"
               href="/smart-clicnk/modules/admin/dashboard.php">
                <i class="bi bi-speedometer2"></i> <?= t('dashboard') ?>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $current==='users.php'?'active':'' ?>"
               href="/smart-clicnk/modules/admin/users.php">
                <i class="bi bi-people"></i> <?= t('manage_users') ?>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $current==='doctors.php'?'active':'' ?>"
               href="/smart-clicnk/modules/admin/doctors.php">
                <i class="bi bi-heart-pulse"></i> <?= t('doctors') ?>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $current==='appointments.php'?'active':'' ?>"
               href="/smart-clicnk/modules/admin/appointments.php">
                <i class="bi bi-calendar-check"></i> <?= t('appointments') ?>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $inAI?'active':'' ?>"
               href="/smart-clicnk/modules/ai/dashboard.php"
               style="<?= $inAI?'':'background:linear-gradient(135deg,#6366f122,#8b5cf622);' ?>">
                <i class="bi bi-robot"></i> <?= t('ai_dashboard') ?>
                <span class="badge ms-auto" style="background:linear-gradient(135deg,#6366f1,#8b5cf6);color:#fff;border-radius:8px;font-size:.65rem;">AI</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $current==='profile.php'?'active':'' ?>"
               href="/smart-clicnk/modules/admin/profile.php">
                <i class="bi bi-person-circle"></i> <?= t('my_profile') ?>
            </a>
        </li>
    </ul>

    <div class="mt-auto pt-3" style="border-top:1px solid #d1d9e6;">
        <a class="nav-link text-danger" href="/smart-clicnk/auth/logout.php">
            <i class="bi bi-box-arrow-left"></i> <?= t('logout') ?>
        </a>
    </div>
</nav>
