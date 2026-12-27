<?php
require_once __DIR__ . "/../includes/lang.php";
require __DIR__ . "/../config/database.php";
date_default_timezone_set('Africa/Algiers');

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "citizen") {
    header("Location: ../login.php");
    exit;
}

$col = "name_" . $currentLang;
$stmt = $pdo->prepare(
    "SELECT a.id, a.appt_date, a.appt_time, s.$col AS service_name, m.$col AS wilaya_name, m.id AS wilaya_id
     FROM appointments a
     JOIN services s ON s.id = a.service_id
     JOIN municipalities m ON m.id = a.municipality_id
     WHERE a.user_id = ? AND a.status IN ('pending', 'confirmed')
       AND CONCAT(a.appt_date, ' ', a.appt_time) >= ?
     ORDER BY a.appt_date, a.appt_time
     LIMIT 1"
);
$stmt->execute([$_SESSION["user_id"], date("Y-m-d H:i:s")]);
$next = $stmt->fetch(PDO::FETCH_ASSOC);

$months = t('months');
$days   = t('days_full');

$activePage = 'home';
$pageTitle  = "SIGR-SB";
require __DIR__ . "/../includes/header.php";
?>

<main class="citizen-layout">

    <div class="citizen-main">

        <section class="citizen-banner">
            <div class="banner-photo"></div>
            <div class="banner-text">
                <i class="fa-solid fa-users"></i>
                <h2><?php echo t('citizen_welcome'); ?></h2>
                <p><?php echo t('citizen_tagline'); ?></p>
            </div>
        </section>

        <div class="citizen-content">
            <?php
$n = $pdo->prepare("SELECT l.action, l.created_at, a.appt_date, a.staff_note,
  (SELECT COUNT(*) FROM appointments x WHERE x.user_id = a.user_id AND x.service_id = a.service_id AND x.attendance = 'absent') absences
  FROM audit_logs l JOIN appointments a ON a.id = l.appointment_id
  WHERE a.user_id = ? AND l.action IN ('confirmed','rejected','cancelled','postponed','absent','done')
  ORDER BY l.id DESC LIMIT 5");
$n->execute([$_SESSION["user_id"]]);
$ar = $currentLang === 'ar';
$msg = [
  'confirmed' => $ar ? 'تم تأكيد موعدك' : 'Rendez-vous confirmé',
  'rejected'  => $ar ? 'رُفضت إحدى وثائقك، أعد رفعها' : 'Un document a été rejeté',
  'cancelled' => $ar ? 'أُلغي موعدك' : 'Rendez-vous annulé',
  'postponed' => $ar ? 'أُجّل موعدك' : 'Rendez-vous reporté',
  'absent'    => $ar ? 'سُجّل غيابك، احجز موعداً جديداً' : 'Absence notée, reprenez un rendez-vous',
  'done'      => $ar ? 'تمت معالجة ملفك' : 'Dossier traité',
];
foreach ($n as $x): ?>
  <div class="alert alert-success">
    <?php echo $msg[$x['action']] . ' (' . $x['appt_date'] . ')';
    if ($x['action'] === 'postponed') echo ' : ' . htmlspecialchars($x['staff_note'] ?? '');
    if ($x['action'] === 'absent' && $x['absences'] > 1) echo $ar ? ' — غياب متكرر، أُلغي طلبك نهائياً' : ' — Absence répétée, demande annulée'; ?>
  </div>
<?php endforeach; ?>
            <div class="info-grid">

                <section class="info-card">
                    <h3><i class="fa-regular fa-calendar-check"></i> <?php echo t('next_appointment'); ?></h3>
                    <div class="info-body">
                        <?php if ($next): ?>
                            <?php
                                $ts    = strtotime($next["appt_date"]);
                                $start = strtotime($next["appt_time"]);
                            ?>
                            <div class="next-appt">
                                <div class="date-box">
                                    <span><?php echo $days[(int)date("w", $ts)]; ?></span>
                                    <strong><?php echo date("j", $ts); ?></strong>
                                    <small><?php echo $months[(int)date("n", $ts) - 1] . " " . date("Y", $ts); ?></small>
                                </div>
                                <ul class="info-list">
                                    <li>
                                        <i class="fa-solid fa-location-dot"></i>
                                        <span><?php echo t('wilaya_label'); ?>: <strong><?php echo sprintf('%02d', $next["wilaya_id"]) . ' - ' . htmlspecialchars($next["wilaya_name"]); ?></strong></span>
                                    </li>
                                    <li>
                                        <i class="fa-solid fa-id-card"></i>
                                        <span><?php echo t('service_label'); ?>: <strong><?php echo htmlspecialchars($next["service_name"]); ?></strong></span>
                                    </li>
                                    <li>
                                        <i class="fa-regular fa-clock"></i>
                                        <span><?php echo t('time_label'); ?>: <strong class="ltr"><?php echo date("H:i", $start) . " - " . date("H:i", $start + 600); ?></strong></span>
                                    </li>
                                </ul>
                            </div>
                                                       <div class="card-actions">
                                <a href="ticket.php?id=<?php echo $next['id']; ?>" class="btn btn-outline btn-small">
                                    <i class="fa-solid fa-ticket"></i> <?php echo t('view_ticket'); ?>
                                </a>
                                <a href="documents.php?id=<?php echo $next['id']; ?>" class="btn btn-outline btn-small">
                                    <i class="fa-solid fa-folder-open"></i> <?php echo t('docs_button'); ?>
                                </a>
                            </div>
                        <?php else: ?>
                            <p class="empty-note"><?php echo t('no_next'); ?></p>
                        <?php endif; ?>
                    </div>
                </section>

                <section class="info-card">
                    <h3><i class="fa-solid fa-circle-info"></i> <?php echo t('reception_info'); ?></h3>
                    <div class="info-body">
                        <ul class="info-list">
                            <li>
                                <i class="fa-regular fa-clock"></i>
                                <span><?php echo t('reception_days'); ?><br><?php echo t('reception_hours'); ?></span>
                            </li>
                            <li>
                                <i class="fa-solid fa-hourglass-half"></i>
                                <span><?php echo t('appt_duration'); ?></span>
                            </li>
                            <li>
                                <i class="fa-solid fa-person-walking"></i>
                                <span><?php echo t('time_note'); ?></span>
                            </li>
                            <li>
                                <i class="fa-solid fa-headset"></i>
                                <span><?php echo t('help_center'); ?>: <strong class="ltr"><?php echo help_phone(); ?></strong></span>
                            </li>
                        </ul>
                    </div>
                </section>

            </div>
        </div>

    </div>

    <?php require __DIR__ . "/../includes/citizen_nav.php"; ?>

</main>

<?php require __DIR__ . "/../includes/footer.php"; ?>