
<?php
require_once __DIR__ . "/includes/lang.php";

if (isset($_SESSION["user_id"]) && ($_SESSION["role"] ?? "") === "citizen") {
    header("Location: citizen/dashboard.php");
} else {
    header("Location: login.php");
}
exit;