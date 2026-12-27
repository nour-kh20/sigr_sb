<?php
require_once __DIR__ . '/lang.php';
$base = '/sigr-sb';

// روابط تبديل اللغة تحافظ على باقي بارامترات الصفحة (مثل رقم التذكرة)
if (!function_exists('lang_url')) {
    function lang_url($code) {
        $q = $_GET;
        $q['lang'] = $code;
        return '?' . htmlspecialchars(http_build_query($q));
    }
}
?>
<!DOCTYPE html>
<html lang="<?php echo $currentLang; ?>" dir="<?php echo $dir; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0f6b46">
    <title><?php echo isset($pageTitle) ? $pageTitle : "SIGR-SB"; ?> - SIGR-SB</title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Ccircle cx='32' cy='32' r='32' fill='%230f6b46'/%3E%3Ctext x='32' y='43' font-size='32' font-family='Arial' font-weight='700' text-anchor='middle' fill='white'%3ES%3C/text%3E%3C/svg%3E">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?php echo $base; ?>/assets/css/style.css">
    <script>try { var fs = localStorage.getItem('sigr_fs'); if (fs) { document.documentElement.style.fontSize = fs + '%'; } } catch (e) {}</script>
</head>
<body>
<a class="skip-link" href="#content"><?php echo t('skip_to_content'); ?></a>

<div class="topbar">
    <div class="topbar-inner">
        <div class="topbar-gov"><i class="fa-solid fa-landmark"></i> <?php echo t('republic'); ?></div>
        <div class="text-size" role="group" aria-label="<?php echo t('text_size'); ?>">
            <button type="button" data-size="90" aria-label="<?php echo t('text_smaller'); ?>">A-</button>
            <button type="button" data-size="100" aria-label="<?php echo t('text_normal'); ?>">A</button>
            <button type="button" data-size="115" aria-label="<?php echo t('text_larger'); ?>">A+</button>
        </div>
    </div>
</div>
<div class="flag-stripe"></div>

<header class="site-header">
    <div class="header-inner">
        <a href="<?php echo $base; ?>/" class="header-logo" aria-label="SIGR-SB">
            <span class="logo-icon"><i class="fa-solid fa-fingerprint"></i></span>
            <span class="logo-text">
                <strong>SIGR-SB</strong>
                <span><?php echo t('site_tagline'); ?></span>
            </span>
        </a>

        <div class="lang-switch" role="group" aria-label="Langue / اللغة">
            <a href="<?php echo lang_url('ar'); ?>" lang="ar" hreflang="ar"<?php echo $currentLang === 'ar' ? ' aria-current="true"' : ''; ?>>العربية</a>
            <a href="<?php echo lang_url('fr'); ?>" lang="fr" hreflang="fr"<?php echo $currentLang === 'fr' ? ' aria-current="true"' : ''; ?>>Français</a>
        </div>
    </div>
</header>
<span id="content"></span>