<?php
require_once __DIR__ . "/../includes/lang.php";
require __DIR__ . "/../config/database.php";
date_default_timezone_set('Africa/Algiers');

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "citizen") {
    header("Location: ../login.php");
    exit;
}
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: book.php");
    exit;
}

$userId  = (int)$_SESSION["user_id"];
$muni    = (int)($_POST["municipality"] ?? 0);
$service = (int)($_POST["service"] ?? 0);
$date    = $_POST["date"] ?? "";
$time    = $_POST["time"] ?? "";
$error   = "";
$apptId  = 0;

// 1) التحقق من صحة الطلب
if (!csrf_check()) {
    $error = t('bk_err_csrf');
} else {
    $d  = DateTime::createFromFormat("Y-m-d", $date);
    $ok = $d && $d->format("Y-m-d") === $date
        && preg_match('/^\d{2}:\d{2}$/', $time) && $muni > 0 && $service > 0;
    if ($ok) {
        $dow     = (int)$d->format("w");   // الجمعة=5 السبت=6
        $minutes = (int)substr($time, 0, 2) * 60 + (int)substr($time, 3, 2);
        $inHours = ($minutes >= 480 && $minutes < 720) || ($minutes >= 840 && $minutes < 960);
        $ok = $dow !== 5 && $dow !== 6
            && $date >= date("Y-m-d", strtotime("+1 day"))
            && $date <= date("Y-m-d", strtotime("+60 days"))
            && $inHours && $minutes % 10 === 0;
    }
    if (!$ok) {
        $error = t('bk_err_invalid');
    }
}

// 2) الحجز داخل معاملة، مع قفل (الولاية + الخدمة) حتى لا يتجاوز مواطنان العدد في نفس اللحظة
if ($error === "") {
    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("SELECT staff_count FROM service_capacity WHERE municipality_id = ? AND service_id = ? FOR UPDATE");
        $stmt->execute([$muni, $service]);
        $staff = $stmt->fetchColumn();

        // هل عند المواطن موعد قائم لنفس الخدمة؟
        $stmt = $pdo->prepare(
            "SELECT id, municipality_id, appt_date, appt_time FROM appointments
             WHERE user_id = ? AND service_id = ? AND status IN ('pending', 'confirmed')
               AND CONCAT(appt_date, ' ', appt_time) >= ?
             LIMIT 1"
        );
        $stmt->execute([$userId, $service, date("Y-m-d H:i:s")]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);
        $same = $existing
            && (int)$existing["municipality_id"] === $muni
            && $existing["appt_date"] === $date
            && substr($existing["appt_time"], 0, 5) === $time;

        // هل عنده موعد آخر في نفس اليوم والوقت؟
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM appointments
             WHERE user_id = ? AND appt_date = ? AND appt_time = ? AND status IN ('pending', 'confirmed')"
        );
        $stmt->execute([$userId, $date, $time . ":00"]);
        $overlap = (int)$stmt->fetchColumn();

        // كم مكاناً امتلأ في هذا الوقت؟
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM appointments
             WHERE service_id = ? AND municipality_id = ? AND appt_date = ? AND appt_time = ? AND status <> 'cancelled'"
        );
        $stmt->execute([$service, $muni, $date, $time . ":00"]);
        $taken = (int)$stmt->fetchColumn();

        if ($staff === false || (int)$staff < 1) {
            $error = t('bk_err_unavailable');
        } elseif ($same) {
            $apptId = (int)$existing["id"];          // ضغطة مزدوجة: نفس الموعد، نعرض تذكرته
        } elseif ($existing) {
            $error = t('bk_err_same_service');
        } elseif ($overlap > 0) {
            $error = t('bk_err_overlap');
        } elseif ($taken >= (int)$staff) {
            $error = t('bk_err_taken');
        } else {
            $stmt = $pdo->prepare(
                "INSERT INTO appointments (user_id, service_id, municipality_id, appt_date, appt_time, status)
                 VALUES (?, ?, ?, ?, ?, 'pending')"
            );
            $stmt->execute([$userId, $service, $muni, $date, $time . ":00"]);
            $apptId = (int)$pdo->lastInsertId();
        }

        if ($error === "") {
            $pdo->commit();
        } else {
            $pdo->rollBack();
        }
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = t('bk_err_server');
    }
}

if ($error === "" && $apptId > 0) {
    header("Location: ticket.php?id=" . $apptId . "&new=1");
    exit;
}

$activePage = 'book';
$pageTitle  = "SIGR-SB";
require __DIR__ . "/../includes/header.php";
?>

<main class="citizen-layout">
    <div class="citizen-main">
        <div class="citizen-content">

            <div class="page-title">
                <h2><i class="fa-solid fa-triangle-exclamation"></i> <?php echo t('booking_failed_title'); ?></h2>
            </div>

            <div class="book-card">
                <div class="alert alert-error"><?php echo $error; ?></div>
                <a href="book.php" class="btn btn-small"><i class="fa-solid fa-calendar-days"></i> <?php echo t('back_to_booking'); ?></a>
            </div>

        </div>
    </div>

    <?php require __DIR__ . "/../includes/citizen_nav.php"; ?>
</main>

<?php require __DIR__ . "/../includes/footer.php"; ?>