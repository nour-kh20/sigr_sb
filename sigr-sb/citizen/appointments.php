<?php
require_once __DIR__ . "/../includes/lang.php";
require __DIR__ . "/../config/database.php";
date_default_timezone_set('Africa/Algiers');

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "citizen") {
    header("Location: ../login.php");
    exit;
}

$userId = (int)$_SESSION["user_id"];

// إلغاء موعد (للمواعيد المحجوزة التي لم يحن وقتها فقط)
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $result = "failed";
    if (csrf_check()) {
        $stmt = $pdo->prepare(
            "UPDATE appointments SET status = 'cancelled'
             WHERE id = ? AND user_id = ? AND status = 'pending'
               AND CONCAT(appt_date, ' ', appt_time) > ?"
        );
        $stmt->execute([(int)($_POST["id"] ?? 0), $userId, date("Y-m-d H:i:s")]);
        if ($stmt->rowCount() === 1) {
            $result = "cancelled";
        }
    }
    header("Location: appointments.php?msg=" . $result);
    exit;
}
$msg = $_GET["msg"] ?? "";

$col  = "name_" . $currentLang;
$stmt = $pdo->prepare(
    "SELECT a.id, a.appt_date, a.appt_time, a.status, a.created_at,
            s.$col AS service_name, m.$col AS wilaya_name, m.id AS wilaya_id
     FROM appointments a
     JOIN services s ON s.id = a.service_id
     JOIN municipalities m ON m.id = a.municipality_id
     WHERE a.user_id = ?
     ORDER BY a.appt_date DESC, a.appt_time DESC"
);
$stmt->execute([$userId]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

// نفصل القادمة عن السابقة
$now = date("Y-m-d H:i:s");
$upcoming = [];
$past = [];
foreach ($rows as $r) {
    $isUpcoming = in_array($r["status"], ["pending", "confirmed"]) && ($r["appt_date"] . " " . $r["appt_time"]) >= $now;
    if ($isUpcoming) { $upcoming[] = $r; } else { $past[] = $r; }
}
$upcoming = array_reverse($upcoming);   // الأقرب أولاً

$groups = [
    ["title" => t('upcoming_appts'), "rows" => $upcoming, "empty" => t('no_upcoming')],
    ["title" => t('past_appts'),     "rows" => $past,     "empty" => ""],
];
$months = t('months');
$days   = t('days_full');

$activePage = 'appointments';
$pageTitle  = "SIGR-SB";
require __DIR__ . "/../includes/header.php";
?>

<main class="citizen-layout">
    <div class="citizen-main">
        <div class="citizen-content">

            <div class="page-title">
                <h2><i class="fa-solid fa-calendar-check"></i> <?php echo t('my_appointments'); ?></h2>
                <p><?php echo t('appt_subtitle'); ?></p>
            </div>

            <?php if ($msg === 'cancelled'): ?>
                <div class="alert alert-success"><?php echo t('msg_cancelled'); ?></div>
            <?php elseif ($msg === 'failed'): ?>
                <div class="alert alert-error"><?php echo t('msg_cancel_failed'); ?></div>
            <?php endif; ?>

            <?php if (!$rows): ?>
                <div class="book-card"><p class="empty-note"><?php echo t('no_appts'); ?></p></div>
            <?php else: ?>
                <?php foreach ($groups as $g): ?>
                    <?php if (!$g["rows"] && $g["empty"] === ""): continue; endif; ?>
                    <h3 class="section-title"><?php echo $g["title"]; ?></h3>

                    <?php if (!$g["rows"]): ?>
                        <p class="empty-note"><?php echo $g["empty"]; ?></p>
                    <?php else: ?>
                        <div class="table-wrap">
                            <table class="appt-table">
                                <thead>
                                    <tr>
                                        <th><?php echo t('ticket_ref'); ?></th>
                                        <th><?php echo t('wilaya_label'); ?></th>
                                        <th><?php echo t('service_label'); ?></th>
                                        <th><?php echo t('date_label'); ?></th>
                                        <th><?php echo t('time_label'); ?></th>
                                        <th><?php echo t('status_label'); ?></th>
                                        <th><?php echo t('actions_label'); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($g["rows"] as $r): ?>
                                    <?php
                                        $ts        = strtotime($r["appt_date"]);
                                        $start     = strtotime($r["appt_time"]);
                                        $ref       = sprintf("RDV-%s-%05d", date("Y", strtotime($r["created_at"])), $r["id"]);
                                        $canCancel = $r["status"] === "pending" && ($r["appt_date"] . " " . $r["appt_time"]) > $now;
                                    ?>
                                    <tr>
                                        <td data-label="<?php echo t('ticket_ref'); ?>"><span class="ltr"><?php echo $ref; ?></span></td>
                                        <td data-label="<?php echo t('wilaya_label'); ?>"><?php echo sprintf('%02d', $r['wilaya_id']) . ' - ' . htmlspecialchars($r['wilaya_name']); ?></td>
                                        <td data-label="<?php echo t('service_label'); ?>"><?php echo htmlspecialchars($r['service_name']); ?></td>
                                        <td data-label="<?php echo t('date_label'); ?>"><?php echo $days[(int)date("w", $ts)] . " " . date("j", $ts) . " " . $months[(int)date("n", $ts) - 1] . " " . date("Y", $ts); ?></td>
                                        <td data-label="<?php echo t('time_label'); ?>"><span class="ltr"><?php echo date("H:i", $start) . " - " . date("H:i", $start + 600); ?></span></td>
                                        <td data-label="<?php echo t('status_label'); ?>"><span class="badge badge-<?php echo $r['status']; ?>"><?php echo t('status_' . $r['status']); ?></span></td>
                                        <td data-label="<?php echo t('actions_label'); ?>">
                                            <div class="appt-actions">
                                                <a href="ticket.php?id=<?php echo $r['id']; ?>" class="btn-mini"><i class="fa-solid fa-ticket"></i> <?php echo t('view_ticket'); ?></a>
                                                                                                <a href="documents.php?id=<?php echo $r['id']; ?>" class="btn-mini"><i class="fa-solid fa-folder-open"></i> <?php echo t('docs_button'); ?></a>
                                                <?php if ($canCancel): ?>
                                                    <form method="post" action="appointments.php" class="cancel-form">
                                                        <?php echo csrf_field(); ?>
                                                        <input type="hidden" name="id" value="<?php echo $r['id']; ?>">
                                                        <button type="submit" class="btn-mini danger"><i class="fa-solid fa-xmark"></i> <?php echo t('cancel_appt'); ?></button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            <?php endif; ?>

        </div>
    </div>

    <?php require __DIR__ . "/../includes/citizen_nav.php"; ?>
</main>

<script>
const CONFIRM_TEXT = <?php echo json_encode(t('cancel_confirm'), JSON_UNESCAPED_UNICODE); ?>;
document.querySelectorAll("form.cancel-form").forEach(f => {
    f.addEventListener("submit", e => { if (!confirm(CONFIRM_TEXT)) e.preventDefault(); });
});
</script>

<?php require __DIR__ . "/../includes/footer.php"; ?>