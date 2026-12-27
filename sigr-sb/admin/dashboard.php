<?php
require __DIR__ . "/../includes/staff.php";
$chk = $pdo->prepare("SELECT 1 FROM users WHERE id = ? AND role = 'admin' AND municipality_id IS NULL");
$chk->execute([$_SESSION["user_id"] ?? 0]);
if ($chk->fetchColumn()) { header("Location: wilayas.php"); exit; }
$u = require_staff('admin');
$m = $u["municipality_id"];
$col = "name_" . $currentLang;
$services = $pdo->query("SELECT id, $col name FROM services ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $do = $_POST["do"] ?? "";
    if (!csrf_check()) $error = t('bk_err_csrf');
    elseif ($do === "capacity") {
        $s = $pdo->prepare("UPDATE service_capacity SET staff_count = ? WHERE municipality_id = ? AND service_id = ?");
        foreach ($services as $sv) $s->execute([max(0, min(50, (int)($_POST["cap"][$sv["id"]] ?? 0))), $m, $sv["id"]]);
    } else {
        // إضافة موظف أو تعديل اختصاصه: مواطن مسجل، أو موظف من نفس البلدية فقط
        $s = $pdo->prepare("SELECT id FROM users WHERE birth_cert_number = ? AND (role = 'citizen' OR (role = 'employee' AND municipality_id = ?))");
        $s->execute([trim($_POST["cert"] ?? ""), $m]);
        $emp = $s->fetchColumn();
        if (!$emp) $error = L('الحساب غير موجود أو غير مسموح.','Compte introuvable ou non autorisé.');
        else {
            $pdo->beginTransaction();
            $pdo->prepare("DELETE FROM employee_services WHERE user_id = ?")->execute([$emp]);
            $off = $do === "disable";
            $pdo->prepare("UPDATE users SET role = ?, municipality_id = ? WHERE id = ?")->execute([$off ? 'citizen' : 'employee', $off ? null : $m, $emp]);
            if (!$off) foreach ((array)($_POST["srv"] ?? []) as $sid)
                $pdo->prepare("INSERT INTO employee_services VALUES (?, ?)")->execute([$emp, (int)$sid]);
            $pdo->commit();
        }
    }
    if (!$error) { header("Location: dashboard.php"); exit; }
}
function rows($sql, $p) { global $pdo; $s = $pdo->prepare($sql); $s->execute($p); return $s->fetchAll(PDO::FETCH_ASSOC); }
$st = rows("SELECT COUNT(*) total, COALESCE(SUM(appt_date = ?),0) today, COALESCE(SUM(status='done'),0) done, COALESCE(SUM(status='cancelled'),0) cancelled FROM appointments WHERE municipality_id = ?", [date("Y-m-d"), $m])[0];
$cap = array_column(rows("SELECT service_id, staff_count FROM service_capacity WHERE municipality_id = ?", [$m]), 'staff_count', 'service_id');
$emps = rows("SELECT u.first_name, u.last_name, u.birth_cert_number cert, GROUP_CONCAT(s.$col SEPARATOR ' / ') srv FROM users u LEFT JOIN employee_services es ON es.user_id = u.id LEFT JOIN services s ON s.id = es.service_id WHERE u.role = 'employee' AND u.municipality_id = ? GROUP BY u.id", [$m]);

page_start(L('لوحة المدير','Tableau de bord'));
if ($error) echo '<div class="alert alert-error">' . e($error) . '</div>';
?>
<div class="info-grid">
<?php foreach (['total' => L('كل المواعيد','Total'), 'today' => L('اليوم',"Aujourd'hui"), 'done' => L('المنجزة','Terminés'), 'cancelled' => L('الملغاة','Annulés')] as $k => $n): ?>
  <section class="info-card"><h3><?= e($n) ?></h3><div class="info-body"><strong><?= (int)$st[$k] ?></strong></div></section>
<?php endforeach; ?>
</div>
<section class="info-card"><h3><?= L('الموظفون','Agents') ?></h3><div class="info-body">
<div class="table-wrap"><table class="appt-table"><tbody>
<?php foreach ($emps as $x): ?>
<tr><td><?= e($x["first_name"] . ' ' . $x["last_name"]) ?></td><td><?= e($x["cert"]) ?></td><td><?= e($x["srv"]) ?></td>
<td><form method="post"><?= csrf_field() ?><input type="hidden" name="cert" value="<?= e($x["cert"]) ?>"><button class="btn-mini danger" name="do" value="disable"><?= L('تعطيل','Désactiver') ?></button></form></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<form method="post"><?= csrf_field() ?>
  <div class="field"><label><?= t('birth_cert') ?></label><div class="input-wrap"><i class="fa-solid fa-file-lines"></i><input name="cert" pattern="[0-9]{5}" maxlength="5" required></div></div>
  <?php foreach ($services as $sv): ?><label><input type="checkbox" name="srv[]" value="<?= (int)$sv["id"] ?>"> <?= e($sv["name"]) ?></label> <?php endforeach; ?>
  <button class="btn btn-small" name="do" value="save"><?= L('حفظ الموظف','Enregistrer') ?></button>
</form></div></section>
<section class="info-card"><h3><?= L('عدد الموظفين لكل خدمة (الطاقة الاستيعابية)','Capacité par service') ?></h3><div class="info-body">
<form method="post"><?= csrf_field() ?>
<?php foreach ($services as $sv): ?><div class="field"><label><?= e($sv["name"]) ?></label><div class="input-wrap"><i class="fa-solid fa-users"></i><input type="number" min="0" max="50" name="cap[<?= (int)$sv["id"] ?>]" value="<?= (int)($cap[$sv["id"]] ?? 0) ?>"></div></div><?php endforeach; ?>
<button class="btn btn-small" name="do" value="capacity"><?= L('حفظ','Enregistrer') ?></button>
</form></div></section>
<section class="info-card"><h3><?= L('سجل العمليات', 'Journal') ?></h3><div class="info-body">
<?php foreach (rows("SELECT l.created_at, l.action, l.appointment_id, u.first_name FROM audit_logs l JOIN users u ON u.id = l.user_id JOIN appointments a ON a.id = l.appointment_id WHERE a.municipality_id = ? ORDER BY l.id DESC LIMIT 20", [$m]) as $l): ?>
  <p><?= e($l["created_at"] . ' | ' . $l["first_name"] . ' | ' . $l["action"] . ' | #' . $l["appointment_id"]) ?></p>
<?php endforeach; ?>
</div></section>
<?php page_end('home');