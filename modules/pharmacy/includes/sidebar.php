<?php
$current = basename($_SERVER['PHP_SELF']);
if (!function_exists('t')) require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/lang.php';
?>
<nav class="sidebar d-flex flex-column">
    <div class="logo">
        <i class="bi bi-capsule" style="color:#10b981;"></i><br>
        <?= t('app_name') ?>
        <div style="font-size:.72rem;color:#64748b;font-weight:400;margin-top:2px;"><?= t('pharmacy_panel') ?></div>
    </div>
    <ul class="nav flex-column flex-grow-1">
        <li class="nav-item">
            <a class="nav-link <?= $current==='dashboard.php'?'active':'' ?>" href="/smart-clicnk/modules/pharmacy/dashboard.php">
                <i class="bi bi-speedometer2"></i> <?= t('dashboard') ?>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $current==='prescriptions.php'?'active':'' ?>" href="/smart-clicnk/modules/pharmacy/prescriptions.php">
                <i class="bi bi-file-earmark-medical"></i> <?= t('prescriptions') ?>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $current==='inventory.php'?'active':'' ?>" href="/smart-clicnk/modules/pharmacy/inventory.php">
                <i class="bi bi-box-seam"></i> <?= t('inventory') ?>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $current==='patients.php'?'active':'' ?>" href="/smart-clicnk/modules/pharmacy/patients.php">
                <i class="bi bi-people"></i> <?= t('patients') ?>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $current==='profile.php'?'active':'' ?>" href="/smart-clicnk/modules/pharmacy/profile.php">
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
