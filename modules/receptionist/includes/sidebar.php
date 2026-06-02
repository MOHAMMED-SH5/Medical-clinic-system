<?php
$current = basename($_SERVER['PHP_SELF']);
if (!function_exists('t')) require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/lang.php';
?>
<nav class="sidebar d-flex flex-column">
    <div class="logo">
        <i class="bi bi-clipboard2-pulse" style="color:#8b5cf6;"></i><br>
        <?= t('app_name') ?>
        <div style="font-size:.72rem;color:#64748b;font-weight:400;margin-top:2px;"><?= t('receptionist_panel') ?></div>
    </div>
    <ul class="nav flex-column flex-grow-1">
        <li class="nav-item">
            <a class="nav-link <?= $current==='dashboard.php'?'active':'' ?>" href="/smart-clicnk/modules/receptionist/dashboard.php">
                <i class="bi bi-speedometer2"></i> <?= t('dashboard') ?>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $current==='appointments.php'?'active':'' ?>" href="/smart-clicnk/modules/receptionist/appointments.php">
                <i class="bi bi-calendar-check"></i> <?= t('all_appointments') ?>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $current==='book_appointment.php'?'active':'' ?>" href="/smart-clicnk/modules/receptionist/book_appointment.php">
                <i class="bi bi-calendar-plus"></i> <?= t('book_appointment') ?>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $current==='patients.php'?'active':'' ?>" href="/smart-clicnk/modules/receptionist/patients.php">
                <i class="bi bi-people"></i> <?= t('patients') ?>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $current==='doctors.php'?'active':'' ?>" href="/smart-clicnk/modules/receptionist/doctors.php">
                <i class="bi bi-heart-pulse"></i> <?= t('doctors') ?>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $current==='profile.php'?'active':'' ?>" href="/smart-clicnk/modules/receptionist/profile.php">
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
