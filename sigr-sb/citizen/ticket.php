<?php
require_once __DIR__ . "/../includes/lang.php";
require __DIR__ . "/../config/database.php";
date_default_timezone_set('Africa/Algiers');

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "citizen") {
    header("Location: ../login.php");
    exit;
}

$id  = (int)($_GET["id"] ?? 0);
$col = "name_" . $currentLang;
$stmt = $pdo->prepare(
    "SELECT a.id, a.appt_date, a.appt_time, a.status, a.created_at,
            s.$col AS service_name, m.$col AS wilaya_name, m.id AS wilaya_id,
            u.first_name, u.last_name, u.birth_cert_number
     FROM appointments a
     JOIN services s ON s.id = a.service_id
     JOIN municipalities m ON m.id = a.municipality_id
     JOIN users u ON u.id = a.user_id
     WHERE a.id = ? AND a.user_id = ?"
);
$stmt->execute([$id, $_SESSION["user_id"]]);
$a = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$a) {
    header("Location: dashboard.php");
    exit;
}

$months = t('months');
$days   = t('days_full');
$ts     = strtotime($a["appt_date"]);
$start  = strtotime($a["appt_time"]);
$ref    = sprintf("RDV-%s-%05d", date("Y", strtotime($a["created_at"])), $a["id"]);
$isNew  = isset($_GET["new"]);

$activePage = 'appointments';
$pageTitle  = "SIGR-SB";
require __DIR__ . "/../includes/header.php";
?>

<main class="citizen-layout">
    <div class="citizen-main">
        <div class="citizen-content">

            <?php if ($isNew): ?>
                <div class="alert alert-success"><?php echo t('ticket_success'); ?></div>
            <?php endif; ?>

            <div class="ticket">
                <div class="ticket-head">
                    <div>
                        <span><?php echo t('ticket_title'); ?></span>
                        <strong>SIGR-SB</strong>
                    </div>
                    <div class="ticket-ref">
                        <span><?php echo t('ticket_ref'); ?></span>
                        <strong class="ltr"><?php echo $ref; ?></strong>
                    </div>
                </div>

                <div class="ticket-body">
                    <div class="date-box">
                        <span><?php echo $days[(int)date("w", $ts)]; ?></span>
                        <strong><?php echo date("j", $ts); ?></strong>
                        <small><?php echo $months[(int)date("n", $ts) - 1] . " " . date("Y", $ts); ?></small>
                    </div>

                    <ul class="ticket-list">
                        <li>
                            <span><?php echo t('wilaya_label'); ?></span>
                            <strong><?php echo sprintf('%02d', $a['wilaya_id']) . ' - ' . htmlspecialchars($a['wilaya_name']); ?></strong>
                        </li>
                        <li>
                            <span><?php echo t('service_label'); ?></span>
                            <strong><?php echo htmlspecialchars($a['service_name']); ?></strong>
                        </li>
                        <li>
                            <span><?php echo t('time_label'); ?></span>
                            <strong class="ltr"><?php echo date("H:i", $start) . " - " . date("H:i", $start + 600); ?></strong>
                        </li>
                        <li>
                            <span><?php echo t('status_label'); ?></span>
                            <strong><span class="badge badge-<?php echo $a['status']; ?>"><?php echo t('status_' . $a['status']); ?></span></strong>
                        </li>
                        <li>
                            <span><?php echo t('ticket_citizen'); ?></span>
                            <strong><?php echo htmlspecialchars($a['first_name'] . ' ' . $a['last_name']); ?></strong>
                        </li>
                        <li>
                            <span><?php echo t('birth_cert'); ?></span>
                            <strong class="ltr"><?php echo htmlspecialchars($a['birth_cert_number']); ?></strong>
                        </li>
                    </ul>
                </div>

                <p class="ticket-note"><i class="fa-solid fa-circle-info"></i> <?php echo t('time_note'); ?></p>
                <div id="qr" style="text-align:center;padding:16px"></div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcode-generator/1.4.4/qrcode.min.js"></script>
<script>
qrcode.stringToBytes = qrcode.stringToBytesFuncs['UTF-8'];
var qr = qrcode(0, 'M');
qr.addData(<?php echo json_encode($ref . "\n" . $a['first_name'] . ' ' . $a['last_name'] . "\n" . $a['service_name'] . "\n" . $a['appt_date'] . ' ' . date('H:i', $start), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG); ?>);
qr.make();
document.getElementById('qr').innerHTML = qr.createImgTag(4, 8);
</script>
            </div>

            <div class="ticket-actions">
                                <a href="documents.php?id=<?php echo $a['id']; ?>" class="btn btn-small">
                    <i class="fa-solid fa-folder-open"></i> <?php echo t('docs_button'); ?>
                </a>
                <button type="button" class="btn btn-small" onclick="window.print()">
                    <i class="fa-solid fa-print"></i> <?php echo t('print_ticket'); ?>
                </button>
                <a href="dashboard.php" class="btn btn-outline btn-small">
                    <i class="fa-solid fa-house"></i> <?php echo t('nav_home'); ?>
                </a>
            </div>

        </div>
    </div>

    <?php require __DIR__ . "/../includes/citizen_nav.php"; ?>
</main>

<?php require __DIR__ . "/../includes/footer.php"; ?>