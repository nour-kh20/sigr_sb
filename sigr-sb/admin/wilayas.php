<?php
require __DIR__ . "/../includes/staff.php";
function run($sql, $args = []) { global $pdo; $s = $pdo->prepare($sql); $s->execute($args); return $s; }

// المدير العام: دوره admin وبدون ولاية
if (!run("SELECT 1 FROM users WHERE id = ? AND role = 'admin' AND municipality_id IS NULL", [$_SESSION["user_id"] ?? 0])->fetchColumn()) {
    header("Location: ../login.php");
    exit;
}
$col = "name_" . $currentLang;
$error = "";
if (isset($_POST["help"]) && csrf_check() && preg_match('/^[0-9 +]{3,20}$/', $_POST["help"])) {
    file_put_contents(__DIR__ . "/../config/help.txt", $_POST["help"]);
    header("Location: wilayas.php");
    exit;
}
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $w = (int)($_POST["wilaya"] ?? 0);
    if (!csrf_check()) $error = t('bk_err_csrf');
    elseif (($_POST["do"] ?? "") === "remove") {
        run("UPDATE users SET role = 'citizen', municipality_id = NULL WHERE role = 'admin' AND municipality_id = ?", [$w]);
    } else {
        $new = run("SELECT id FROM users WHERE birth_cert_number = ? AND role = 'citizen'", [trim($_POST["cert"] ?? "")])->fetchColumn();
        if (!$new || !run("SELECT 1 FROM municipalities WHERE id = ?", [$w])->fetchColumn()) {
            $error = L('الحساب غير موجود أو ليس حساب مواطن.', 'Compte introuvable ou non citoyen.');
        } else {
            // مدير واحد لكل ولاية
            run("UPDATE users SET role = 'citizen', municipality_id = NULL WHERE role = 'admin' AND municipality_id = ?", [$w]);
            run("UPDATE users SET role = 'admin', municipality_id = ? WHERE id = ?", [$w, $new]);
        }
    }
    if (!$error) { header("Location: wilayas.php"); exit; }
}

$list = run("SELECT m.id, m.$col name,
  (SELECT COUNT(*) FROM appointments a WHERE a.municipality_id = m.id) appts,
  (SELECT COUNT(*) FROM users e WHERE e.municipality_id = m.id AND e.role = 'employee') emps,
  (SELECT CONCAT(first_name, ' ', last_name) FROM users x WHERE x.municipality_id = m.id AND x.role = 'admin' LIMIT 1) boss
  FROM municipalities m ORDER BY m.id")->fetchAll(PDO::FETCH_ASSOC);

page_start(L('إدارة الولايات', 'Gestion des wilayas'), true);
if ($error) echo '<div class="alert alert-error">' . e($error) . '</div>';
?>
<section class="info-card"><h3><?= L('رقم مركز المساعدة', "Centre d'aide") ?></h3><div class="info-body">
  <form method="post"><?= csrf_field() ?>
    <div class="input-wrap"><i class="fa-solid fa-headset"></i><input name="help" value="<?= help_phone() ?>" required></div>
    <button class="btn btn-small"><?= L('حفظ', 'Enregistrer') ?></button>
  </form>
</div></section>
<section class="info-card"><h3><?= L('تعيين مدير ولاية', 'Nommer un administrateur') ?></h3><div class="info-body">
  <form method="post"><?= csrf_field() ?>
    <select name="wilaya" class="book-select">
      <?php foreach ($list as $m): ?><option value="<?= (int)$m["id"] ?>"><?= e($m["id"] . ' - ' . $m["name"]) ?></option><?php endforeach; ?>
    </select>
    <div class="input-wrap"><i class="fa-solid fa-file-lines"></i><input name="cert" maxlength="5" required placeholder="<?= t('birth_cert') ?>"></div>
    <button class="btn btn-small" name="do" value="set"><?= L('تعيين', 'Nommer') ?></button>
  </form>
</div></section>
<div class="table-wrap"><table class="appt-table">
  <thead><tr><th><?= L('الولاية', 'Wilaya') ?></th><th><?= L('المدير', 'Admin') ?></th><th><?= L('الموظفون', 'Agents') ?></th><th><?= L('المواعيد', 'RDV') ?></th><th></th></tr></thead>
  <tbody>
  <?php foreach ($list as $m): ?>
    <tr><td><?= e($m["id"] . ' - ' . $m["name"]) ?></td><td><?= e($m["boss"] ?? '-') ?></td><td><?= (int)$m["emps"] ?></td><td><?= (int)$m["appts"] ?></td>
    <td><?php if ($m["boss"]): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="wilaya" value="<?= (int)$m["id"] ?>"><button class="btn-mini danger" name="do" value="remove"><?= L('عزل', 'Retirer') ?></button></form><?php endif; ?></td></tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php page_end('home');