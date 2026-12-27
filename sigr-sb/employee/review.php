<?php
require __DIR__ . "/../includes/staff.php";
$u = require_staff('employee');
$col = "name_" . $currentLang;
$id = (int)($_GET["id"] ?? 0);
function run($sql, $args) { global $pdo; $s = $pdo->prepare($sql); $s->execute($args); return $s; }

$a = run("SELECT a.*, s.$col service, c.first_name, c.last_name, c.phone, c.birth_cert_number
  FROM appointments a
  JOIN employee_services es ON es.service_id = a.service_id AND es.user_id = ?
  JOIN services s ON s.id = a.service_id
  JOIN users c ON c.id = a.user_id
  WHERE a.id = ? AND a.municipality_id = ?", [$u["id"], $id, $u["municipality_id"]])->fetch(PDO::FETCH_ASSOC);
if (!$a) { header("Location: dashboard.php"); exit; }

if (isset($_GET["file"])) {
    $f = run("SELECT stored_name, mime FROM appointment_documents WHERE id = ? AND appointment_id = ?", [(int)$_GET["file"], $id])->fetch(PDO::FETCH_ASSOC);
    $path = __DIR__ . "/../storage/documents/" . basename($f["stored_name"] ?? "");
    if (!$f || !is_file($path)) { http_response_code(404); exit; }
    header("Content-Type: " . $f["mime"]);
    header("X-Content-Type-Options: nosniff");
    readfile($path);
    exit;
}

$open = in_array($a["status"], ["pending", "confirmed"]);
$mine = $a["taken_by"] == $u["id"];
$today = date("Y-m-d");
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $do = $_POST["do"] ?? "";
    $reason = mb_substr(trim($_POST["reason"] ?? ""), 0, 255);
    $note = mb_substr(trim($_POST["note"] ?? $a["staff_note"] ?? ""), 0, 500);
    if (!csrf_check()) $error = t('bk_err_csrf');
    elseif (!$open) $error = L('الملف مغلق.', 'Dossier clos.');
    elseif ($do === "take") run("UPDATE appointments SET taken_by = ? WHERE id = ? AND taken_by IS NULL", [$u["id"], $id]);
    elseif (!$mine) $error = L('تولَّ الملف أولاً.', "Prenez d'abord le dossier.");
    elseif ($do === "accepted" || $do === "rejected") {
        if ($do === "rejected" && $reason === "") $error = L('اكتبي سبب الرفض.', 'Indiquez le motif.');
        else run("UPDATE appointment_documents SET status = ?, reject_reason = ?, reviewed_at = NOW(), reviewed_by = ? WHERE id = ? AND appointment_id = ?",
            [$do, $do === "rejected" ? $reason : null, $u["id"], (int)($_POST["file"] ?? 0), $id]);
    }
    elseif ($do === "release") run("UPDATE appointments SET taken_by = NULL WHERE id = ?", [$id]);
    elseif ($do === "note") run("UPDATE appointments SET staff_note = ? WHERE id = ?", [$note, $id]);
    elseif ($do === "confirmed" || $do === "cancelled") run("UPDATE appointments SET status = ?, staff_note = ? WHERE id = ?", [$do, $note, $id]);
    elseif ($do === "done" && $a["appt_date"] <= $today) run("UPDATE appointments SET status = 'done', staff_note = ? WHERE id = ?", [$note, $id]);
    elseif ($do === "present" && $a["appt_date"] === $today) run("UPDATE appointments SET attendance = 'present', staff_note = ? WHERE id = ?", [$note, $id]);
    elseif ($do === "absent" && $a["appt_date"] <= $today) run("UPDATE appointments SET attendance = 'absent', status = 'cancelled', staff_note = ? WHERE id = ?", [$note, $id]);
    elseif ($do === "postponed" && $note !== "") run("UPDATE appointments SET attendance = 'postponed', staff_note = ? WHERE id = ?", [$note, $id]);
    else $error = L('لا يمكن: تحققي من تاريخ الموعد، أو اكتبي سبب التأجيل.', 'Action impossible : vérifiez la date ou le motif.');

    if (!$error) {
        run("INSERT INTO audit_logs (user_id, appointment_id, action) VALUES (?, ?, ?)", [$u["id"], $id, $do]);
        header("Location: review.php?id=$id");
        exit;
    }
}

$docs = run("SELECT r.$col name, r.mode, d.id file_id, d.status, d.reject_reason
  FROM required_documents r
  LEFT JOIN appointment_documents d ON d.document_id = r.id AND d.appointment_id = ?
  WHERE r.request_type_id = ? AND r.active = 1 ORDER BY r.sort_order", [$id, $a["request_type_id"]])->fetchAll(PDO::FETCH_ASSOC);

function button($do, $text, $class = 'btn btn-small') { echo '<button class="' . $class . '" name="do" value="' . $do . '">' . e($text) . '</button> '; }
$info = [
    L('المواطن', 'Citoyen') => $a["first_name"] . ' ' . $a["last_name"],
    t('birth_cert') => $a["birth_cert_number"],
    L('الهاتف', 'Téléphone') => $a["phone"],
    t('service_label') => $a["service"],
    t('time_label') => $a["appt_date"] . ' | ' . substr($a["appt_time"], 0, 5),
    t('status_label') => t('status_' . $a["status"]),
    L('الحضور', 'Présence') => ['present' => L('حاضر', 'Présent'), 'absent' => L('غائب', 'Absent'), 'postponed' => L('مؤجل', 'Reporté')][$a["attendance"]] ?? '-',
];

page_start(sprintf("RDV-%s-%05d", substr($a["created_at"], 0, 4), $id), true);
if ($error) echo '<div class="alert alert-error">' . e($error) . '</div>';
?>
<section class="info-card"><h3><?= L('معلومات الملف', 'Dossier') ?></h3><div class="info-body">
  <ul class="info-list">
  <?php foreach ($info as $k => $v): ?><li><span><?= e($k) ?>: <strong><?= e($v) ?></strong></span></li><?php endforeach; ?>
  </ul>
  <?php if ($open): ?>
  <form method="post"><?= csrf_field() ?>
  <?php if (!$a["taken_by"]) button('take', L('تولّي الملف', 'Prendre en charge'));
  elseif (!$mine) echo '<p>' . L('الملف مع موظف آخر.', 'Pris par un autre agent.') . '</p>';
  else { ?>
    <div class="input-wrap"><i class="fa-solid fa-pen"></i><input name="note" maxlength="500" value="<?= e($a["staff_note"]) ?>" placeholder="<?= L('ملاحظة أو سبب التأجيل', 'Note ou motif') ?>"></div>
    <p>
    <?php button('present', L('حاضر', 'Présent')); button('absent', L('غائب', 'Absent')); button('postponed', L('مؤجل', 'Reporté')); button('note', L('حفظ الملاحظة', 'Enregistrer')); ?>
    </p>
    <?php button('confirmed', L('تأكيد الموعد', 'Confirmer')); button('done', L('إنهاء المعالجة', 'Terminer'));
    button('cancelled', L('إلغاء الموعد', 'Annuler'), 'btn btn-small btn-outline'); button('release', L('تحرير الملف', 'Libérer'), 'btn btn-small btn-outline');
  } ?>
  </form>
  <?php endif; ?>
</div></section>

<?php if (!$docs): ?><p class="empty-note"><?= L('لم يحدد المواطن نوع الطلب بعد.', 'Type non choisi.') ?></p><?php endif; ?>
<?php foreach ($docs as $d): ?>
<section class="info-card"><h3><?= e($d["name"]) ?></h3><div class="info-body">
  <?php if (!$d["file_id"]): ?>
    <span class="badge badge-none"><?= $d["mode"] === 'upload' ? L('لم يُرفع', 'Non envoyé') : L('يُفحص عند الشباك', 'Au guichet') ?></span>
  <?php else: ?>
    <span class="badge badge-<?= ['pending' => 'review', 'accepted' => 'ok', 'rejected' => 'rej'][$d["status"]] ?>"><?= ['pending' => L('قيد المراجعة', 'En examen'), 'accepted' => L('مقبول', 'Accepté'), 'rejected' => L('مرفوض', 'Rejeté')][$d["status"]] ?></span>
    <a class="btn-mini" target="_blank" href="review.php?id=<?= $id ?>&file=<?= (int)$d["file_id"] ?>"><?= L('معاينة', 'Voir') ?></a>
    <?= e($d["reject_reason"]) ?>
    <?php if ($open && $mine): ?>
    <form method="post"><?= csrf_field() ?>
      <input type="hidden" name="file" value="<?= (int)$d["file_id"] ?>">
      <div class="input-wrap"><i class="fa-solid fa-comment"></i><input name="reason" maxlength="255" placeholder="<?= L('سبب الرفض', 'Motif') ?>"></div>
      <?php button('accepted', L('قبول', 'Accepter'), 'btn-mini'); button('rejected', L('رفض', 'Rejeter'), 'btn-mini danger'); ?>
    </form>
    <?php endif; ?>
  <?php endif; ?>
</div></section>
<?php endforeach;
page_end();