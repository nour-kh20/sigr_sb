<?php
$pageTitle = "SIGR-SB";
require "config/database.php";
require_once "includes/lang.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $birth_cert = trim($_POST["birth_cert_number"] ?? "");
    $password   = $_POST["password"] ?? "";

    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE birth_cert_number = ?");
        $stmt->execute([$birth_cert]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user["password"])) {
            session_regenerate_id(true);
            $_SESSION["user_id"]   = $user["id"];
            $_SESSION["user_name"] = $user["first_name"] . " " . $user["last_name"];
            $_SESSION["role"]      = $user["role"];

            if ($user["role"] === "admin") {
                header("Location: admin/dashboard.php");
            } elseif ($user["role"] === "employee") {
                header("Location: employee/dashboard.php");
            } else {
                header("Location: citizen/dashboard.php");
            }
            exit;
        } else {
            $error = t('err_login');
        }
    } catch (PDOException $e) {
        $error = t('err_server');
    }
}

require "includes/header.php";
?>

<main class="auth-layout">

    <section class="form-side">
        <div class="card">
            <div class="card-icon"><i class="fa-solid fa-right-to-bracket"></i></div>
            <h2><?php echo t('login_title'); ?></h2>
            <p class="subtitle"><?php echo t('login_subtitle'); ?></p>

            <?php if ($error): ?><div class="alert alert-error"><?php echo $error; ?></div><?php endif; ?>

            <form method="post" action="login.php">
                <div class="form-grid">

                    <div class="field full">
                        <label><?php echo t('birth_cert'); ?></label>
                        <div class="input-wrap">
                            <i class="fa-solid fa-file-lines"></i>
                            <input type="text" name="birth_cert_number" placeholder="<?php echo t('birth_cert_ph'); ?>" pattern="[0-9]{5}" maxlength="5" inputmode="numeric" title="<?php echo t('birth_cert_title'); ?>" required>
                        </div>
                    </div>

                    <div class="field full">
                        <label><?php echo t('password'); ?></label>
                        <div class="input-wrap">
                            <i class="fa-solid fa-lock"></i>
                            <input type="password" name="password" placeholder="<?php echo t('password_ph'); ?>" required>
                        </div>
                    </div>

                </div>

                <br>
                <button type="submit" class="btn"><i class="fa-solid fa-right-to-bracket"></i> <?php echo t('login_btn'); ?></button>
                <p><a href="forgot.php"><?= $currentLang === 'ar' ? 'نسيت كلمة المرور؟' : 'Mot de passe oublié ?' ?></a></p>

                <div class="divider"><span><?php echo t('or'); ?></span></div>

                <a href="register.php" class="btn btn-outline"><?php echo t('no_account'); ?></a>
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