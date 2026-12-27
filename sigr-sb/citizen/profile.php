<?php
require_once __DIR__ . "/../includes/lang.php";
require __DIR__ . "/../config/database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "citizen") {
    header("Location: ../login.php");
    exit;
}

$userId  = (int)$_SESSION["user_id"];
$errInfo = "";
$errPass = "";
$saved   = $_GET["saved"] ?? "";

$stmt = $pdo->prepare("SELECT first_name, last_name, birth_cert_number, email, phone, password FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$user) {
    header("Location: ../logout.php");
    exit;
}

$phoneVal = $user["phone"];
$emailVal = $user["email"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $form = $_POST["form"] ?? "";

    if (!csrf_check()) {
        if ($form === "password") { $errPass = t('bk_err_csrf'); } else { $errInfo = t('bk_err_csrf'); }

    } elseif ($form === "info") {
        $phoneVal = trim($_POST["phone"] ?? "");
        $emailVal = trim($_POST["email"] ?? "");
        if (!preg_match('/^[0-9+ ]{8,20}$/', $phoneVal)) {
            $errInfo = t('err_phone');
        } elseif (!filter_var($emailVal, FILTER_VALIDATE_EMAIL) || strlen($emailVal) > 100) {
            $errInfo = t('err_email');
        } else {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id <> ?");
            $stmt->execute([$emailVal, $userId]);
            if ($stmt->fetch()) {
                $errInfo = t('err_email_used');
            } else {
                try {
                    $stmt = $pdo->prepare("UPDATE users SET phone = ?, email = ? WHERE id = ?");
                    $stmt->execute([$phoneVal, $emailVal, $userId]);
                    header("Location: profile.php?saved=info");
                    exit;
                } catch (PDOException $e) {
                    $errInfo = t('err_server');
                }
            }
        }

    } elseif ($form === "password") {
        $old  = $_POST["old_password"] ?? "";
        $new  = $_POST["new_password"] ?? "";
        $conf = $_POST["confirm_password"] ?? "";
        if (!password_verify($old, $user["password"])) {
            $errPass = t('err_old_password');
        } elseif ($new !== $conf) {
            $errPass = t('err_password_match');
        } elseif (strlen($new) < 6) {
            $errPass = t('err_password_short');
        } else {
            try {
                $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->execute([password_hash($new, PASSWORD_DEFAULT), $userId]);
                session_regenerate_id(true);
                header("Location: profile.php?saved=password");
                exit;
            } catch (PDOException $e) {
                $errPass = t('err_server');
            }
        }
    }
}

$activePage = 'profile';
$pageTitle  = "SIGR-SB";
require __DIR__ . "/../includes/header.php";
?>

<main class="citizen-layout">
    <div class="citizen-main">
        <div class="citizen-content">

            <div class="page-title">
                <h2><i class="fa-solid fa-user-gear"></i> <?php echo t('my_profile'); ?></h2>
                <p><?php echo t('profile_hint'); ?></p>
            </div>

            <div class="profile-grid">

                <section class="form-card">
                    <h3><?php echo t('personal_info'); ?></h3>

                    <?php if ($saved === 'info'): ?><div class="alert alert-success"><?php echo t('msg_info_saved'); ?></div><?php endif; ?>
                    <?php if ($errInfo): ?><div class="alert alert-error"><?php echo $errInfo; ?></div><?php endif; ?>

                    <form method="post" action="profile.php">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="form" value="info">
                        <div class="form-stack">

                            <div class="field">
                                <label><?php echo t('first_name'); ?></label>
                                <div class="input-wrap readonly">
                                    <i class="fa-solid fa-user"></i>
                                    <input type="text" value="<?php echo htmlspecialchars($user['first_name']); ?>" disabled>
                                </div>
                            </div>
                            <div class="field">
                                <label><?php echo t('last_name'); ?></label>
                                <div class="input-wrap readonly">
                                    <i class="fa-solid fa-user"></i>
                                    <input type="text" value="<?php echo htmlspecialchars($user['last_name']); ?>" disabled>
                                </div>
                            </div>
                            <div class="field">
                                <label><?php echo t('birth_cert'); ?></label>
                                <div class="input-wrap readonly">
                                    <i class="fa-solid fa-file-lines"></i>
                                    <input type="text" value="<?php echo htmlspecialchars($user['birth_cert_number']); ?>" disabled>
                                </div>
                            </div>
                            <div class="field">
                                <label><?php echo t('phone'); ?></label>
                                <div class="input-wrap">
                                    <i class="fa-solid fa-phone"></i>
                                    <input type="text" name="phone" value="<?php echo htmlspecialchars($phoneVal); ?>" maxlength="20" inputmode="tel" required>
                                </div>
                            </div>
                            <div class="field">
                                <label><?php echo t('email'); ?></label>
                                <div class="input-wrap">
                                    <i class="fa-solid fa-envelope"></i>
                                    <input type="email" name="email" value="<?php echo htmlspecialchars($emailVal); ?>" maxlength="100" required>
                                </div>
                            </div>

                        </div>
                        <button type="submit" class="btn"><i class="fa-solid fa-floppy-disk"></i> <?php echo t('save_changes'); ?></button>
                    </form>
                </section>

                <section class="form-card">
                    <h3><?php echo t('change_password'); ?></h3>

                    <?php if ($saved === 'password'): ?><div class="alert alert-success"><?php echo t('msg_pass_saved'); ?></div><?php endif; ?>
                    <?php if ($errPass): ?><div class="alert alert-error"><?php echo $errPass; ?></div><?php endif; ?>

                    <form method="post" action="profile.php">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="form" value="password">
                        <div class="form-stack">

                            <div class="field">
                                <label><?php echo t('current_password'); ?></label>
                                <div class="input-wrap">
                                    <i class="fa-solid fa-lock"></i>
                                    <input type="password" name="old_password" autocomplete="current-password" required>
                                </div>
                            </div>
                            <div class="field">
                                <label><?php echo t('new_password'); ?></label>
                                <div class="input-wrap">
                                    <i class="fa-solid fa-key"></i>
                                    <input type="password" name="new_password" autocomplete="new-password" required>
                                </div>
                            </div>
                            <div class="field">
                                <label><?php echo t('confirm_new_password'); ?></label>
                                <div class="input-wrap">
                                    <i class="fa-solid fa-key"></i>
                                    <input type="password" name="confirm_password" autocomplete="new-password" required>
                                </div>
                            </div>

                        </div>
                        <button type="submit" class="btn"><i class="fa-solid fa-floppy-disk"></i> <?php echo t('save_changes'); ?></button>
                    </form>
                </section>

            </div>
        </div>
    </div>

    <?php require __DIR__ . "/../includes/citizen_nav.php"; ?>
</main>

<?php require __DIR__ . "/../includes/footer.php"; ?>