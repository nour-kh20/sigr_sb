<?php
require __DIR__ . "/../includes/staff.php";
$u = require_staff('employee');
$col = "name_" . $currentLang;
$view = $_GET["view"] ?? "today";
$q = (int)preg_replace('/^.*-/', '', trim($_GET["q"] ?? ""));
$today = date("Y-m-d");

$base = " FROM appointments a
  JOIN employee_services es ON es.service_id = a.service_id AND es.user_id = ?
  JOIN services s ON s.id = a.service_id
  JOIN users c ON c.id = a.user_id
  WHERE a.municipality_id = ?";
$p = [$u["id"], $u["municipality_id"]];
$open = " AND a.status IN ('pending','confirmed')";

function run($sql, $args) { global $pdo; $s = $pdo->prepare($sql); $s->execute($args); return $s; }
$stats = [
    L('مواعيد اليوم', "Aujourd'hui") => run("SELECT COUNT(*)$base AND a.appt_date = ? AND a.status <> 'cancelled'", array_merge($p, [$today]))->fetchColumn(),
    L('في الانتظار', 'En attente') => run("SELECT COUNT(*)$base$open", $p)->fetchColumn(),
    L('ملفات منجزة', 'Terminés') => run("SELECT COUNT(*)$base AND a.status = 'done'", $p)->fetchColumn(),
];

$where = "";
$args = $p;
if ($q) { $where = " AND a.id = ?"; $args[] = $q; }
elseif ($view === "today") { $where = " AND a.appt_date = ?"; $args[] = $today; }
elseif ($view === "upcoming") { $where = " AND a.appt_date > ?$open"; $args[] = $today; }
elseif ($view === "mine") { $where = " AND a.taken_by = ?$open"; $args[] = $u["id"]; }
$rows = run("SELECT a.id, a.appt_date, a.appt_time, a.status, s.$col service, c.first_name, c.last_name, (SELECT first_name FROM users t WHERE t.id = a.taken_by) taker $base $where ORDER BY a.appt_date, a.appt_time", $args)->fetchAll(PDO::FETCH_ASSOC);

page_start(L('قائمة المواعيد', 'Rendez-vous'), true);
?>
<div class="info-grid">
<?php foreach ($stats as $name => $n): ?>
  <section class="info-card"><h3><?= e($name) ?></h3><div class="info-body"><strong><?= (int)$n ?></strong></div></section>
<?php endforeach; ?>
</div>
<form method="get">
  <div class="input-wrap"><i class="fa-solid fa-magnifying-glass"></i><input name="q" placeholder="RDV-2026-00003" required></div>
  <button class="btn btn-small"><?= L('بحث', 'Rechercher') ?></button>
</form>
<?php if (!$rows): ?>
  <p class="empty-note"><?= L('لا توجد مواعيد.', 'Aucun rendez-vous.') ?></p>
<?php else: ?>
  <div class="table-wrap"><table class="appt-table"><tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= e($r["appt_date"] . ' | ' . substr($r["appt_time"], 0, 5)) ?></td>
      <td><?= e($r["first_name"] . ' ' . $r["last_name"]) ?></td>
            <td><?= $r["taker"] ? L('يتولاه: ', 'Pris par : ') . e($r["taker"]) : L('متاح', 'Libre') ?></td>
      <td><span class="badge badge-<?= e($r["status"]) ?>"><?= t('status_' . $r["status"]) ?></span></td>
      <td><a class="btn-mini" href="review.php?id=<?= (int)$r["id"] ?>"><?= L('فتح الملف', 'Ouvrir') ?></a></td>
    </tr>
  <?php endforeach; ?>
  </tbody></table></div>
<?php endif;
page_end($view);