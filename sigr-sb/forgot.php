<?php
require_once __DIR__ . "/includes/lang.php";
require __DIR__ . "/config/database.php";
$ar = $currentLang === 'ar';
$msg = ""; $ok = false;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!csrf_check()) $msg = t('bk_err_csrf');
    elseif (isset($_POST["send"])) {
        $s = $pdo->prepare("SELECT id, phone FROM users WHERE birth_cert_number = ? AND phone = ?");
        $s->execute([trim($_POST["cert"]), trim($_POST["phone"])]);
        $user = $s->fetch(PDO::FETCH_ASSOC);
        $code = (string)random_int(100000, 999999);
        $_SESSION["reset"] = ["id" => $user["id"] ?? 0, "hash" => password_hash($code, PASSWORD_DEFAULT), "exp" => time() + 600, "tries" => 0];
        if ($user) {
            $folder = __DIR__ . "/storage";
            if (!is_dir($folder)) mkdir($folder, 0755, true);
            file_put_contents("$folder/.htaccess", "Require all denied");
            file_put_contents("$folder/sms.log", date("H:i") . " | " . $user["phone"] . " | " . $code . PHP_EOL, FILE_APPEND);
        }
        $msg = $ar ? "إن كانت المعلومات صحيحة فقد أُرسل الرمز." : "Si les informations sont exactes, le code a été envoyé.";
    } elseif (isset($_SESSION["reset"])) {
        $r = $_SESSION["reset"];
        $_SESSION["reset"]["tries"]++;
        $pass = $_POST["password"] ?? "";
        if (time() > $r["exp"] || $r["tries"] >= 5) { unset($_SESSION["reset"]); $msg = $ar ? "انتهت صلاحية الرمز." : "Code expiré."; }
        elseif (strlen($pass) < 8) $msg = $ar ? "كلمة المرور 8 أحرف على الأقل." : "8 caractères minimum.";
        elseif (!$r["id"] || !password_verify(trim($_POST["code"]), $r["hash"])) $msg = $ar ? "رمز خاطئ." : "Code incorrect.";
        else {
            $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([password_hash($pass, PASSWORD_DEFAULT), $r["id"]]);
            unset($_SESSION["reset"]);
            $ok = true;
            $msg = $ar ? "تم تغيير كلمة المرور." : "Mot de passe modifié.";
        }
    }
}
$pageTitle = "SIGR-SB";
require __DIR__ . "/includes/header.php";

function field($name, $label, $type = "text") {
    echo '<div class="field"><label>' . $label . '</label><div class="input-wrap"><i class="fa-solid fa-pen"></i><input type="' . $type . '" name="' . $name . '" required></div></div>';
}
?>
<main class="form-side">
  <div class="card" style="padding-top:1.5rem">
    <h2><?= $ar ? "استرجاع كلمة المرور" : "Mot de passe oublié" ?></h2>
    <?php if ($msg): ?><div class="alert <?= $ok ? 'alert-success' : 'alert-error' ?>"><?= $msg ?></div><?php endif; ?>
    <form method="post"><?= csrf_field() ?>
    <?php if (isset($_SESSION["reset"])) {
        field("code", $ar ? "الرمز" : "Code");
        field("password", $ar ? "كلمة المرور الجديدة" : "Nouveau mot de passe", "password");
        echo '<button class="btn" name="save">' . ($ar ? "حفظ" : "Enregistrer") . '</button>';
    } elseif (!$ok) {
        field("cert", t('birth_cert'));
        field("phone", $ar ? "رقم الهاتف" : "Téléphone");
        echo '<button class="btn" name="send">' . ($ar ? "إرسال الرمز" : "Envoyer le code") . '</button>';
    } ?>
    </form>
    <p><a href="login.php"><?= $ar ? "رجوع لتسجيل الدخول" : "Retour" ?></a></p>
  </div>
</main>
<?php require __DIR__ . "/includes/footer.php"; ?>