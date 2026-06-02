<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/session.php';
$pageTitle = 'Unauthorized';
include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/header.php';
?>
<div class="auth-wrap">
    <div class="auth-card text-center">
        <i class="bi bi-shield-x" style="font-size:3.5rem;color:#ef4444;"></i>
        <h4 class="mt-3 fw-bold">Access Denied</h4>
        <p class="text-muted">You don't have permission to view this page.</p>
        <a href="/smart-clicnk/auth/login.php" class="btn btn-primary-neu">
            <i class="bi bi-house me-1"></i> Go to Login
        </a>
    </div>
</div>
<?php include $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/includes/footer.php'; ?>
