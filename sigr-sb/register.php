<?php
$pageTitle = "SIGR-SB";
require "config/database.php";
require_once "includes/lang.php";

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $first_name = trim($_POST["first_name"] ?? "");
    $last_name  = trim($_POST["last_name"] ?? "");
    $phone      = trim($_POST["phone"] ?? "");
    $email      = trim($_POST["email"] ?? "");
    $birth_cert = trim($_POST["birth_cert_number"] ?? "");
    $password   = $_POST["password"] ?? "";
    $confirm    = $_POST["password_confirm"] ?? "";

    if (!preg_match('/^[0-9]{5}$/', $birth_cert)) {
        $error = t('err_birth_cert');
    } elseif ($password !== $confirm) {
        $error = t('err_password_match');
    } elseif (strlen($password) < 6) {
        $error = t('err_password_short');
    } else {
        try {
            $check = $pdo->prepare("SELECT id FROM users WHERE birth_cert_number = ? OR email = ?");
            $check->execute([$birth_cert, $email]);

            if ($check->fetch()) {
                $error = t('err_exists');
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $insert = $pdo->prepare(
                    "INSERT INTO users (birth_cert_number, first_name, last_name, email, phone, password, role)
                     VALUES (?, ?, ?, ?, ?, ?, 'citizen')"
                );
                $insert->execute([$birth_cert, $first_name, $last_name, $email, $phone, $hash]);
                $success = t('success_register');
            }
        } catch (PDOException $e) {
            $error = t('err_server');
        }
    }
}

require "includes/header.php";
?>

<main class="auth-layout">

    <section class="form-side">
        <div class="card">
            <div class="card-icon"><i class="fa-solid fa-user"></i></div>
            <h2><?php echo t('register_title'); ?></h2>
            <p class="subtitle"><?php echo t('register_subtitle'); ?></p>
                        <?php if ($error): ?><div class="alert alert-error"><?php echo $error; ?></div><?php endif; ?>
            <?php if ($success): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>

            <form method="post" action="register.php">
                <div class="form-grid">

                    <div class="field">
                        <label><?php echo t('first_name'); ?></label>
                        <div class="input-wrap">
                            <i class="fa-solid fa-user"></i>
                            <input type="text" name="first_name" placeholder="<?php echo t('first_name_ph'); ?>" required>
                        </div>
                    </div>

                    <div class="field">
                        <label><?php echo t('last_name'); ?></label>
                        <div class="input-wrap">
                            <i class="fa-solid fa-user"></i>
                            <input type="text" name="last_name" placeholder="<?php echo t('last_name_ph'); ?>" required>
                        </div>
                    </div>

                    <div class="field">
                        <label><?php echo t('phone'); ?></label>
                        <div class="input-wrap">
                            <i class="fa-solid fa-phone"></i>
                            <input type="text" name="phone" placeholder="<?php echo t('phone_ph'); ?>" required>
                        </div>
                    </div>

                    <div class="field">
                        <label><?php echo t('email'); ?></label>
                        <div class="input-wrap">
                            <i class="fa-solid fa-envelope"></i>
                            <input type="email" name="email" placeholder="<?php echo t('email_ph'); ?>" required>
                        </div>
                    </div>

                    <div class="field full">
                        <label><?php echo t('birth_cert'); ?></label>
                        <div class="input-wrap">
                            <i class="fa-solid fa-file-lines"></i>
                            <input type="text" name="birth_cert_number" placeholder="<?php echo t('birth_cert_ph'); ?>" pattern="[0-9]{5}" maxlength="5" inputmode="numeric" title="<?php echo t('birth_cert_title'); ?>" required>
                        </div>
                    </div>

                    <div class="field">
                        <label><?php echo t('password'); ?></label>
                        <div class="input-wrap">
                            <i class="fa-solid fa-lock"></i>
                            <input type="password" name="password" placeholder="<?php echo t('password_ph'); ?>" required>
                        </div>
                    </div>

                    <div class="field">
                        <label><?php echo t('password_confirm'); ?></label>
                        <div class="input-wrap">
                            <i class="fa-solid fa-lock"></i>
                            <input type="password" name="password_confirm" placeholder="<?php echo t('password_confirm_ph'); ?>" required>
                        </div>
                    </div>

                </div>

                <label class="check-row">
                    <input type="checkbox" name="terms" required>
                    <?php echo t('terms'); ?>
                </label>

                <button type="submit" class="btn"><i class="fa-solid fa-user-plus"></i> <?php echo t('register_btn'); ?></button>

                <div class="divider"><span><?php echo t('or'); ?></span></div>

                <a href="login.php" class="btn btn-outline"><?php echo t('have_account'); ?></a>
            </form>
        </div>
    </section>

    <section class="hero">
        <h2><?php echo t('hero_title'); ?></h2>
        <p><?php echo t('hero_sub'); ?></p>

        <div class="hero-features">
            <div class="hero-feature">
                <i class="fa-solid fa-passport"></i>
                <strong><?php echo t('passport'); ?></strong>
                <?php echo t('passport_sub'); ?>
            </div>
            <div class="hero-feature">
                <i class="fa-solid fa-id-card"></i>
                <strong><?php echo t('id_card'); ?></strong>
                <?php echo t('id_card_sub'); ?>
            </div>
            <div class="hero-feature">
                <i class="fa-solid fa-car"></i>
                <strong><?php echo t('license'); ?></strong>
                <?php echo t('license_sub'); ?>
            </div>
        </div>
    </section>

</main>

<?php require "includes/footer.php"; ?>