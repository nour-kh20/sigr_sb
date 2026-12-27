<?php
$activePage = isset($activePage) ? $activePage : 'home';
$navItems = [
    ['home',         'dashboard.php',    'fa-house',          'nav_home'],
    ['book',         'book.php',         'fa-calendar-plus',  'book_appointment'],
    ['appointments', 'appointments.php', 'fa-calendar-check', 'my_appointments'],
    ['profile',      'profile.php',      'fa-user-gear',      'my_profile'],
];
?>
<aside class="citizen-side">

    <div class="side-profile">
        <div class="side-avatar"><i class="fa-solid fa-user"></i></div>
        <div class="side-who">
            <strong><?php echo htmlspecialchars($_SESSION["user_name"]); ?></strong>
            <span><?php echo t('citizen_account'); ?></span>
        </div>
    </div>

    <nav class="side-nav" aria-label="<?php echo t('citizen_space'); ?>">
        <?php foreach ($navItems as $item): ?>
            <a href="<?php echo $item[1]; ?>" class="side-link"<?php echo $activePage === $item[0] ? ' aria-current="page"' : ''; ?>>
                <i class="fa-solid <?php echo $item[2]; ?>"></i> <?php echo t($item[3]); ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <a href="../logout.php" class="side-logout">
        <i class="fa-solid fa-right-from-bracket"></i> <?php echo t('logout'); ?>
    </a>

</aside>