<?php
$current = basename($_SERVER['PHP_SELF']);
if (!function_exists('t')) require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/lang.php';
?>
<nav class="sidebar d-flex flex-column">
    <div class="logo">
        <i class="bi bi-heart-pulse-fill" style="color:var(--secondary);"></i><br>
        <?= t('app_name') ?>
        <div style="font-size:.72rem;color:#64748b;font-weight:400;margin-top:2px;"><?= t('doctor_panel') ?></div>
    </div>
    <ul class="nav flex-column flex-grow-1">
        <li class="nav-item">
            <a class="nav-link <?= $current==='dashboard.php'?'active':'' ?>" href="/smart-clicnk/modules/doctor/dashboard.php">
                <i class="bi bi-speedometer2"></i> <?= t('dashboard') ?>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $current==='appointments.php'?'active':'' ?>" href="/smart-clicnk/modules/doctor/appointments.php">
                <i class="bi bi-calendar-check"></i> <?= t('my_appointments') ?>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $current==='patients.php'?'active':'' ?>" href="/smart-clicnk/modules/doctor/patients.php">
                <i class="bi bi-people"></i> <?= t('my_patients') ?>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $current==='schedule.php'?'active':'' ?>" href="/smart-clicnk/modules/doctor/schedule.php">
                <i class="bi bi-calendar3"></i> <?= t('my_schedule') ?>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $current==='profile.php'?'active':'' ?>" href="/smart-clicnk/modules/doctor/profile.php">
                <i class="bi bi-person-badge"></i> <?= t('my_profile') ?>
            </a>
        </li>
    </ul>
    <div class="mt-auto pt-3" style="border-top:1px solid #d1d9e6;">
        <a class="nav-link text-danger" href="/smart-clicnk/auth/logout.php">
            <i class="bi bi-box-arrow-left"></i> <?= t('logout') ?>
        </a>
    </div>
</nav>
