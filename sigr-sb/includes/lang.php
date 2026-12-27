<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$allowedLangs = ['ar', 'fr'];

if (isset($_GET['lang']) && in_array($_GET['lang'], $allowedLangs)) {
    $_SESSION['lang'] = $_GET['lang'];
}

$currentLang = isset($_SESSION['lang']) ? $_SESSION['lang'] : 'ar';
$translations = require __DIR__ . '/../lang/' . $currentLang . '.php';
$dir = ($currentLang === 'ar') ? 'rtl' : 'ltr';

function t($key) {
    global $translations;
    return isset($translations[$key]) ? $translations[$key] : $key;
}

// حماية النماذج من الطلبات المزوَّرة
function csrf_token() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}
function csrf_field() {
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}
function csrf_check() {
    return isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']);
}
function help_phone() {
    $f = __DIR__ . '/../config/help.txt';
    return is_file($f) ? htmlspecialchars(trim(file_get_contents($f))) : '3030';
}
?>