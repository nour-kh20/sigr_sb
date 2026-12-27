<?php
require_once __DIR__ . "/../includes/lang.php";
require __DIR__ . "/../config/database.php";
date_default_timezone_set('Africa/Algiers');
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "citizen") {
    http_response_code(403);
    echo json_encode(["error" => "auth"]);
    exit;
}

$service = (int)($_GET["service"] ?? 0);
$muni    = (int)($_GET["municipality"] ?? 0);
$date    = $_GET["date"] ?? "";

$d = DateTime::createFromFormat("Y-m-d", $date);
if (!$d || $d->format("Y-m-d") !== $date) {
    echo json_encode(["slots" => []]);
    exit;
}

$dow = (int)$d->format("w"); // الجمعة=5 السبت=6
$minDate = date("Y-m-d", strtotime("+1 day"));
$maxDate = date("Y-m-d", strtotime("+60 days"));
if ($dow === 5 || $dow === 6 || $date < $minDate || $date > $maxDate) {
    echo json_encode(["slots" => []]);
    exit;
}

$stmt = $pdo->prepare("SELECT staff_count FROM service_capacity WHERE municipality_id = ? AND service_id = ?");
$stmt->execute([$muni, $service]);
$staff = (int)$stmt->fetchColumn();

$taken = [];
$stmt = $pdo->prepare(
    "SELECT appt_time, COUNT(*) AS c FROM appointments
     WHERE service_id = ? AND municipality_id = ? AND appt_date = ? AND status <> 'cancelled'
     GROUP BY appt_time"
);
$stmt->execute([$service, $muni, $date]);
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $taken[substr($row["appt_time"], 0, 5)] = (int)$row["c"];
}

// 08:00-12:00 و 14:00-16:00 كل 10 دقائق
$ranges = [[8 * 60, 12 * 60], [14 * 60, 16 * 60]];
$slots = [];
foreach ($ranges as [$from, $to]) {
    for ($m = $from; $m < $to; $m += 10) {
        $time = sprintf("%02d:%02d", intdiv($m, 60), $m % 60);
        $left = max(0, $staff - ($taken[$time] ?? 0));
        $slots[] = ["time" => $time, "left" => $left];
    }
}

echo json_encode(["slots" => $slots]);