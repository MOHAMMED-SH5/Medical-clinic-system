<?php
// Renders the language toggle button — include anywhere in topbar
$switchLang = $LANG === 'en' ? 'ar' : 'en';
$currentUrl = strtok($_SERVER['REQUEST_URI'], '?');
$params     = $_GET;
$params['lang'] = $switchLang;
$switchUrl  = $currentUrl . '?' . http_build_query($params);
?>
<a href="<?= htmlspecialchars($switchUrl) ?>"
   class="btn btn-sm"
   style="background:var(--card-bg);border-radius:12px;box-shadow:var(--shadow-out);font-weight:600;font-size:.82rem;padding:.35rem .9rem;color:var(--text);">
    <?= t('lang_icon') ?> <?= t('language') ?>
</a>
