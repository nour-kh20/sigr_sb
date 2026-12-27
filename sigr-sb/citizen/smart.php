<?php
require_once __DIR__ . "/../includes/lang.php";
require __DIR__ . "/../config/database.php";
date_default_timezone_set('Africa/Algiers');
if (($_SESSION["role"] ?? "") !== "citizen") { header("Location: ../login.php"); exit; }
require __DIR__ . "/../includes/auto_cancel.php";
$ar = $currentLang === 'ar';
$me = $_SESSION["user_id"];
function run($sql, $p) { global $pdo; $s = $pdo->prepare($sql); $s->execute($p); return $s; }

function offer($a) {
    return run("SELECT c.appt_date, c.appt_time FROM appointments c
      WHERE c.status = 'cancelled' AND c.service_id = ? AND c.municipality_id = ?
      AND TIMESTAMP(c.appt_date, c.appt_time) > ? AND TIMESTAMP(c.appt_date, c.appt_time) < ?
      AND (SELECT COUNT(*) FROM appointments x WHERE x.service_id = c.service_id AND x.municipality_id = c.municipality_id
           AND x.appt_date = c.appt_date AND x.appt_time = c.appt_time AND x.status <> 'cancelled')
        < (SELECT staff_count FROM service_capacity k WHERE k.service_id = c.service_id AND k.municipality_id = c.municipality_id)
      ORDER BY c.appt_date, c.appt_time LIMIT 1",
      [$a["service_id"], $a["municipality_id"], date('Y-m-d H:i:s', time() + 3600), $a["appt_date"] . ' ' . $a["appt_time"]])->fetch(PDO::FETCH_ASSOC);
}
$mine = "SELECT * FROM appointments WHERE user_id = ? AND status IN ('pending','confirmed') AND TIMESTAMP(appt_date, appt_time) > ?";

if ($_SERVER["REQUEST_METHOD"] === "POST" && csrf_check()) {
    $a = run("$mine AND id = ?", [$me, date('Y-m-d H:i:s'), (int)$_POST["id"]])->fetch(PDO::FETCH_ASSOC);
    $do = $_POST["do"] ?? "";
    if ($a) {
        if ($do === "yes") run("UPDATE appointments SET status = 'confirmed' WHERE id = ?", [$a["id"]]);
        if ($do === "no") run("UPDATE appointments SET status = 'cancelled' WHERE id = ?", [$a["id"]]);
        if ($do === "wait") run("UPDATE appointments SET wants_earlier = 1 WHERE id = ?", [$a["id"]]);
        if ($do === "take" && ($o = offer($a)))
            run("UPDATE appointments SET appt_date = ?, appt_time = ?, status = 'confirmed', wants_earlier = 0 WHERE id = ?", [$o["appt_date"], $o["appt_time"], $a["id"]]);
    }
    header("Location: smart.php");
    exit;
}
$list = run("$mine ORDER BY appt_date, appt_time", [$me, date('Y-m-d H:i:s')])->fetchAll(PDO::FETCH_ASSOC);
$pageTitle = "SIGR-SB";
require __DIR__ . "/../includes/header.php";
function btn($do, $text) { echo '<button class="btn btn-small" name="do" value="' . $do . '">' . $text . '</button> '; }
?>
<main class="citizen-content">
  <div class="page-title"><h2><?= $ar ? 'تأكيد المواعيد وقائمة الانتظار' : "Confirmation et liste d'attente" ?></h2></div>
  <?php if (!$list): ?><p class="empty-note"><?= $ar ? 'لا توجد مواعيد قادمة.' : 'Aucun rendez-vous.' ?></p><?php endif; ?>
  <?php foreach ($list as $a):
      $left = strtotime($a["appt_date"] . ' ' . $a["appt_time"]) - time(); ?>
    <section class="info-card"><h3><?= $a["appt_date"] . ' | ' . substr($a["appt_time"], 0, 5) ?></h3><div class="info-body">
      <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$a["id"] ?>">
      <?php
      if ($a["status"] === 'pending' && $left <= 172800) {
          echo '<p>' . ($ar ? 'هل ستحضر؟' : 'Serez-vous présent ?') . '</p>';
          btn('yes', $ar ? 'سأحضر' : 'Oui'); btn('no', $ar ? 'أعتذر' : 'Non');
      }
      if (!$a["wants_earlier"]) btn('wait', $ar ? 'أريد موعداً أقرب' : 'Liste d’attente');
      elseif ($o = offer($a)) {
          echo '<p>' . ($ar ? 'توفر موعد أقرب: ' : 'Créneau libre : ') . $o["appt_date"] . ' | ' . substr($o["appt_time"], 0, 5) . '</p>';
          btn('take', $ar ? 'أقبله' : 'Accepter');
      } else echo '<p>' . ($ar ? 'أنت في قائمة الانتظار.' : "Vous êtes en liste d'attente.") . '</p>';
      ?>
      </form>
    </div></section>
  <?php endforeach; ?>
  <a class="btn-mini" href="dashboard.php"><?= $ar ? 'رجوع' : 'Retour' ?></a>
</main>
<?php require __DIR__ . "/../includes/footer.php"; ?>