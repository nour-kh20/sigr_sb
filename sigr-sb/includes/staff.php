<?php
require_once __DIR__ . "/lang.php";
require __DIR__ . "/../config/database.php";
date_default_timezone_set('Africa/Algiers');

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function L($ar, $fr) { global $currentLang; return $currentLang === 'ar' ? $ar : $fr; }

function require_staff($role) {
    global $pdo;
    $s = $pdo->prepare("SELECT id, role, municipality_id FROM users WHERE id = ?");
    $s->execute([$_SESSION["user_id"] ?? 0]);
    $u = $s->fetch(PDO::FETCH_ASSOC);
    if (!$u || $u["role"] !== $role || !$u["municipality_id"]) {
        header("Location: ../login.php");
        exit;
    }
    return $u;
}

function page_start($title, $banner = false) {
    global $currentLang, $dir;
    $pageTitle = "SIGR-SB";
    require __DIR__ . "/header.php";
    echo '<link rel="stylesheet" href="/sigr-sb/assets/css/staff.css">';
    echo '<main class="citizen-layout staff"><div class="citizen-main">';
    if ($banner) {
        $welcome = $_SESSION["role"] === 'admin'
            ? L('مرحباً بك في فضاء الإدارة', 'Espace administration')
            : L('مرحباً بك في فضاء الموظف', 'Espace agent');
        echo '<section class="citizen-banner"><div class="banner-photo"></div><div class="banner-text"><i class="fa-solid fa-users"></i><h2>'
           . $welcome . '</h2><p>' . L('معاً لخدمة المواطن', 'Au service du citoyen') . '</p></div></section>';
    }
    echo '<div class="citizen-content"><div class="page-title"><h2>' . e($title) . '</h2></div>';
}

function page_end($active = '') {
    $admin = $_SESSION["role"] === 'admin';
    $role = L('حساب موظف', 'Agent');
    if ($admin) {
        echo '<script>navigator.serviceWorker.register("sw.js");</script>';
        $role = basename($_SERVER['SCRIPT_NAME']) === 'wilayas.php'
            ? L('المدير العام', 'Super administrateur')
            : L('مدير الولاية', 'Admin de wilaya');
    }
    $items = $admin
        ? ['home' => ['fa-house', L('الرئيسية', 'Accueil')]]
        : ['today' => ['fa-house', L('مواعيد اليوم', "Aujourd'hui")],
           'upcoming' => ['fa-calendar-days', L('المواعيد القادمة', 'À venir')],
           'mine' => ['fa-folder-open', L('ملفاتي', 'Mes dossiers')],
           'all' => ['fa-list', L('كل المواعيد', 'Tous')]];

    echo '</div></div><aside class="citizen-side"><div class="side-profile">'
       . '<div class="side-avatar"><i class="fa-solid fa-user"></i></div>'
       . '<div class="side-who"><strong>' . e($_SESSION["user_name"]) . '</strong><span>' . $role . '</span></div></div>'
       . '<nav class="side-nav">';
    foreach ($items as $k => $i) {
        echo '<a class="side-link" href="dashboard.php?view=' . $k . '"' . ($active === $k ? ' aria-current="page"' : '') . '><i class="fa-solid ' . $i[0] . '"></i> ' . $i[1] . '</a>';
    }
        if (!$admin) {
        echo '<a class="side-link" href="offline.html"><i class="fa-solid fa-wifi"></i> '
           . L('العمل دون إنترنت', 'Mode hors ligne') . '</a>';
    }
    echo '</nav><a class="side-logout" href="../logout.php"><i class="fa-solid fa-right-from-bracket"></i> ' . t('logout') . '</a></aside></main>';
    require __DIR__ . "/footer.php";
}