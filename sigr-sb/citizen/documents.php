<?php
require_once __DIR__ . "/../includes/lang.php";
require __DIR__ . "/../config/database.php";
date_default_timezone_set('Africa/Algiers');

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "citizen") {
    header("Location: ../login.php");
    exit;
}

$userId  = (int)$_SESSION["user_id"];
$apptId  = (int)($_GET["id"] ?? 0);
$col     = "name_" . $currentLang;
$noteCol = "note_" . $currentLang;
$maxSize = 5 * 1024 * 1024;                       // 5 ميغابايت
$storage = __DIR__ . "/../storage/documents";
$self    = "documents.php?id=" . $apptId;

// حذف ملف من القرص (باسم عشوائي صالح فقط)
function delete_stored($dir, $name) {
    if (preg_match('/^[a-f0-9]{32}\.(pdf|jpg|png)$/', $name)) {
        @unlink($dir . "/" . $name);
    }
}
function file_size_text($bytes) {
    return $bytes >= 1048576 ? round($bytes / 1048576, 1) . " MB" : max(1, (int)round($bytes / 1024)) . " KB";
}

// الموعد (يجب أن يخص هذا المواطن)
$stmt = $pdo->prepare(
    "SELECT a.id, a.service_id, a.request_type_id, a.appt_date, a.appt_time, a.status, a.created_at,
            s.$col AS service_name, m.$col AS wilaya_name, m.id AS wilaya_id
     FROM appointments a
     JOIN services s ON s.id = a.service_id
     JOIN municipalities m ON m.id = a.municipality_id
     WHERE a.id = ? AND a.user_id = ?"
);
$stmt->execute([$apptId, $userId]);
$a = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$a) {
    header("Location: appointments.php");
    exit;
}

// التعديل مسموح للمواعيد المحجوزة التي لم يحن وقتها
$editable = in_array($a["status"], ["pending", "confirmed"])
    && ($a["appt_date"] . " " . $a["appt_time"]) > date("Y-m-d H:i:s");

$error = "";
$msg   = $_GET["msg"] ?? "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $form = $_POST["form"] ?? "";

    if (!csrf_check()) {
        $error = t('bk_err_csrf');
    } elseif (!$editable) {
        $error = t('docs_err_closed');

    // ---- حفظ نوع الطلب ----
    } elseif ($form === "type") {
        $typeId = (int)($_POST["request_type"] ?? 0);
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM appointment_documents WHERE appointment_id = ?");
        $stmt->execute([$apptId]);
        if ((int)$stmt->fetchColumn() > 0) {
            $error = t('docs_type_locked');
        } else {
            $stmt = $pdo->prepare("SELECT id FROM request_types WHERE id = ? AND service_id = ? AND active = 1");
            $stmt->execute([$typeId, $a["service_id"]]);
            if (!$stmt->fetch()) {
                $error = t('docs_err_invalid');
            } else {
                $pdo->prepare("UPDATE appointments SET request_type_id = ? WHERE id = ? AND user_id = ?")
                    ->execute([$typeId, $apptId, $userId]);
                header("Location: " . $self . "&msg=type");
                exit;
            }
        }

    // ---- رفع أو استبدال ملف ----
    } elseif ($form === "upload") {
        if (!$a["request_type_id"]) {
            $error = t('docs_err_no_type');
        } else {
            $docId = (int)($_POST["doc"] ?? 0);
            $stmt = $pdo->prepare("SELECT id, mode FROM required_documents WHERE id = ? AND request_type_id = ? AND active = 1");
            $stmt->execute([$docId, $a["request_type_id"]]);
            $doc = $stmt->fetch(PDO::FETCH_ASSOC);

            $stmt = $pdo->prepare("SELECT id, stored_name, status FROM appointment_documents WHERE appointment_id = ? AND document_id = ?");
            $stmt->execute([$apptId, $docId]);
            $old = $stmt->fetch(PDO::FETCH_ASSOC);

            $f       = $_FILES["file"] ?? null;
            $allowed = ["application/pdf" => "pdf", "image/jpeg" => "jpg", "image/png" => "png"];

            if (!$doc) {
                $error = t('docs_err_invalid');
            } elseif ($doc["mode"] === "onsite") {
                $error = t('docs_err_onsite');
            } elseif ($old && $old["status"] === "accepted") {
                $error = t('docs_err_locked');
            } elseif (!$f || $f["error"] === UPLOAD_ERR_NO_FILE) {
                $error = t('docs_err_file');
            } elseif ($f["error"] === UPLOAD_ERR_INI_SIZE || $f["error"] === UPLOAD_ERR_FORM_SIZE || $f["size"] > $maxSize) {
                $error = t('docs_err_size');
            } elseif ($f["error"] !== UPLOAD_ERR_OK || $f["size"] < 1 || !is_uploaded_file($f["tmp_name"])) {
                $error = t('docs_err_file');
            } else {
                // نتحقق من المحتوى الفعلي للملف لا من امتداده
                $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f["tmp_name"]);
                $head = (string)file_get_contents($f["tmp_name"], false, null, 0, 5);
                $valid = isset($allowed[$mime])
                    && ($mime === "application/pdf" ? $head === "%PDF-" : @getimagesize($f["tmp_name"]) !== false);

                if (!$valid) {
                    $error = t('docs_err_format');
                } else {
                    // اسم الملف الأصلي (للعرض فقط): ننظّفه ونقصّه قبل أي كتابة على القرص
                    $parts = preg_split('#[\\\\/]#', (string)$f["name"]);
                    $orig  = (string)preg_replace('/[\x00-\x1F\x7F]/u', '', (string)end($parts));
                    $orig  = preg_match('/^.{0,120}/us', $orig, $cut) ? $cut[0] : substr($orig, 0, 120);
                    if ($orig === "") {
                        $orig = "document." . $allowed[$mime];
                    }

                    if (!is_dir($storage)) {
                        mkdir($storage, 0775, true);
                    }
                    $stored = bin2hex(random_bytes(16)) . "." . $allowed[$mime];
                    if (!move_uploaded_file($f["tmp_name"], $storage . "/" . $stored)) {
                        $error = t('docs_err_file');
                    } else {
                        try {
                            if ($old) {
                                $pdo->prepare(
                                    "UPDATE appointment_documents
                                     SET original_name = ?, stored_name = ?, mime = ?, size = ?, status = 'pending',
                                         reject_reason = NULL, uploaded_at = NOW(), reviewed_at = NULL, reviewed_by = NULL
                                     WHERE id = ?"
                                )->execute([$orig, $stored, $mime, (int)$f["size"], $old["id"]]);
                                delete_stored($storage, $old["stored_name"]);
                            } else {
                                $pdo->prepare(
                                    "INSERT INTO appointment_documents (appointment_id, document_id, original_name, stored_name, mime, size)
                                     VALUES (?, ?, ?, ?, ?, ?)"
                                )->execute([$apptId, $docId, $orig, $stored, $mime, (int)$f["size"]]);
                            }
                            header("Location: " . $self . "&msg=uploaded");
                            exit;
                        } catch (PDOException $e) {
                            delete_stored($storage, $stored);
                            $error = t('bk_err_server');
                        }
                    }
                }
            }
        }

    // ---- حذف ملف ----
    } elseif ($form === "delete") {
        $stmt = $pdo->prepare("SELECT id, stored_name, status FROM appointment_documents WHERE id = ? AND appointment_id = ?");
        $stmt->execute([(int)($_POST["file"] ?? 0), $apptId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            $error = t('docs_err_invalid');
        } elseif ($row["status"] === "accepted") {
            $error = t('docs_err_locked');
        } else {
            $pdo->prepare("DELETE FROM appointment_documents WHERE id = ?")->execute([$row["id"]]);
            delete_stored($storage, $row["stored_name"]);
            header("Location: " . $self . "&msg=deleted");
            exit;
        }
    }
}

// أنواع الطلب المتاحة لهذه الخدمة
$stmt = $pdo->prepare("SELECT id, $col AS name FROM request_types WHERE service_id = ? AND active = 1 ORDER BY sort_order, id");
$stmt->execute([$a["service_id"]]);
$types = $stmt->fetchAll(PDO::FETCH_ASSOC);

// الوثائق المطلوبة لنوع الطلب المختار وما رُفع منها
$docs = [];
if ($a["request_type_id"]) {
    $stmt = $pdo->prepare(
        "SELECT r.id, r.$col AS name, r.$noteCol AS note, r.is_required, r.mode,
                d.id AS file_id, d.original_name, d.size, d.status AS file_status, d.reject_reason
         FROM required_documents r
         LEFT JOIN appointment_documents d ON d.document_id = r.id AND d.appointment_id = ?
         WHERE r.request_type_id = ? AND r.active = 1
         ORDER BY r.sort_order, r.id"
    );
    $stmt->execute([$apptId, $a["request_type_id"]]);
    $docs = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
$hasFiles = false;
$need = 0;
$done = 0;
foreach ($docs as $d) {
    if ($d["file_id"]) { $hasFiles = true; }
    if ($d["is_required"] && $d["mode"] !== "onsite") {
        $need++;
        if ($d["file_id"] && $d["file_status"] !== "rejected") { $done++; }   // المرفوضة تحتاج إعادة رفع
    }
}
$percent = $need ? (int)round($done * 100 / $need) : 0;

$modeIcon = ["upload" => "fa-cloud-arrow-up", "original" => "fa-clipboard-check", "onsite" => "fa-building-columns"];
$badgeOf  = ["none" => "badge-none", "pending" => "badge-review", "accepted" => "badge-ok", "rejected" => "badge-rej"];
$months   = t('months');
$days     = t('days_full');
$ts       = strtotime($a["appt_date"]);
$start    = strtotime($a["appt_time"]);
$ref      = sprintf("RDV-%s-%05d", date("Y", strtotime($a["created_at"])), $a["id"]);

$activePage = 'appointments';
$pageTitle  = "SIGR-SB";
require __DIR__ . "/../includes/header.php";
?>

<main class="citizen-layout">
    <div class="citizen-main">
        <div class="citizen-content">

            <div class="page-title">
                <h2><i class="fa-solid fa-folder-open"></i> <?php echo t('docs_title'); ?></h2>
                <p>
                    <span class="ltr"><?php echo $ref; ?></span> —
                    <?php echo htmlspecialchars($a["service_name"]); ?> —
                    <?php echo sprintf('%02d', $a["wilaya_id"]) . ' ' . htmlspecialchars($a["wilaya_name"]); ?> —
                    <?php echo $days[(int)date("w", $ts)] . " " . date("j", $ts) . " " . $months[(int)date("n", $ts) - 1] . " " . date("Y", $ts); ?>
                    (<span class="ltr"><?php echo date("H:i", $start) . " - " . date("H:i", $start + 600); ?></span>)
                </p>
            </div>

            <?php if ($msg === 'type'): ?><div class="alert alert-success"><?php echo t('docs_msg_type'); ?></div>
            <?php elseif ($msg === 'uploaded'): ?><div class="alert alert-success"><?php echo t('docs_msg_uploaded'); ?></div>
            <?php elseif ($msg === 'deleted'): ?><div class="alert alert-success"><?php echo t('docs_msg_deleted'); ?></div><?php endif; ?>
            <?php if ($error): ?><div class="alert alert-error"><?php echo $error; ?></div><?php endif; ?>

            <div class="notice" role="note">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <div>
                    <strong><?php echo t('docs_notice_title'); ?></strong>
                    <p><?php echo t('docs_notice'); ?></p>
                </div>
            </div>

            <?php if (!$editable): ?>
                <div class="alert alert-error"><?php echo t('docs_readonly'); ?></div>
            <?php endif; ?>

            <section class="form-card type-card">
                <h3><?php echo t('docs_request_type'); ?></h3>
                <form method="post" action="<?php echo $self; ?>">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="form" value="type">
                    <div class="type-row">
                        <select name="request_type" class="book-select" required<?php echo (!$editable || $hasFiles) ? ' disabled' : ''; ?>>
                            <option value="" disabled<?php echo $a["request_type_id"] ? '' : ' selected'; ?>><?php echo t('docs_choose_type'); ?></option>
                            <?php foreach ($types as $ty): ?>
                                <option value="<?php echo $ty['id']; ?>"<?php echo (int)$a["request_type_id"] === (int)$ty['id'] ? ' selected' : ''; ?>><?php echo htmlspecialchars($ty['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if ($editable && !$hasFiles): ?>
                            <button type="submit" class="btn btn-small"><i class="fa-solid fa-floppy-disk"></i> <?php echo t('docs_save'); ?></button>
                        <?php endif; ?>
                    </div>
                    <p class="hint"><?php echo $hasFiles ? t('docs_type_locked') : t('docs_type_hint'); ?></p>
                </form>
            </section>

            <?php if ($docs): ?>
                <section class="doc-section">

                    <?php if ($need): ?>
                        <div class="doc-progress">
                            <strong><span class="ltr"><?php echo $done . " / " . $need; ?></span></strong>
                            <span><?php echo t('docs_progress'); ?></span>
                            <div class="progress"><span style="width: <?php echo $percent; ?>%"></span></div>
                        </div>
                    <?php endif; ?>

                    <div class="doc-list">
                        <?php foreach ($docs as $d): ?>
                            <?php
                                $stKey = $d["file_id"] ? $d["file_status"] : "none";
                                $canEditFile = $editable && $d["mode"] !== "onsite" && $d["file_status"] !== "accepted";
                            ?>
                            <article class="doc-item">
                                <div class="doc-main">
                                    <div class="doc-name">
                                        <?php echo htmlspecialchars($d["name"]); ?>
                                        <?php if ($d["is_required"]): ?>
                                            <span class="chip chip-req"><?php echo t('docs_required'); ?></span>
                                        <?php else: ?>
                                            <span class="chip chip-cond"><?php echo t('docs_conditional'); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($d["note"]): ?><div class="doc-note"><?php echo htmlspecialchars($d["note"]); ?></div><?php endif; ?>
                                    <div class="doc-mode"><i class="fa-solid <?php echo $modeIcon[$d["mode"]]; ?>"></i> <?php echo t('docs_mode_' . $d["mode"]); ?></div>
                                </div>

                                <?php if ($d["mode"] !== "onsite"): ?>
                                    <div class="doc-side">
                                        <span class="badge <?php echo $badgeOf[$stKey]; ?>"><?php echo t('docs_st_' . ($stKey === "accepted" ? "accepted" : ($stKey === "rejected" ? "rejected" : ($stKey === "pending" ? "pending" : "none")))); ?></span>

                                        <?php if ($d["file_id"]): ?>
                                            <div class="doc-file">
                                                <i class="fa-regular fa-file"></i>
                                                <?php echo htmlspecialchars($d["original_name"]); ?>
                                                <span class="ltr">(<?php echo file_size_text((int)$d["size"]); ?>)</span>
                                            </div>
                                            <?php if ($d["file_status"] === "rejected" && $d["reject_reason"]): ?>
                                                <div class="doc-reason"><?php echo t('docs_reason'); ?> <?php echo htmlspecialchars($d["reject_reason"]); ?></div>
                                            <?php endif; ?>
                                            <div class="doc-actions">
                                                <a href="document.php?id=<?php echo $d['file_id']; ?>" target="_blank" rel="noopener" class="btn-mini"><i class="fa-regular fa-eye"></i> <?php echo t('docs_view'); ?></a>
                                                <?php if ($canEditFile): ?>
                                                    <form method="post" action="<?php echo $self; ?>" class="confirm-form" data-confirm="<?php echo htmlspecialchars(t('docs_delete_confirm')); ?>">
                                                        <?php echo csrf_field(); ?>
                                                        <input type="hidden" name="form" value="delete">
                                                        <input type="hidden" name="file" value="<?php echo $d['file_id']; ?>">
                                                        <button type="submit" class="btn-mini danger"><i class="fa-regular fa-trash-can"></i> <?php echo t('docs_delete'); ?></button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>

                                        <?php if ($canEditFile): ?>
                                            <form method="post" action="<?php echo $self; ?>" enctype="multipart/form-data" class="upload-form">
                                                <?php echo csrf_field(); ?>
                                                <input type="hidden" name="form" value="upload">
                                                <input type="hidden" name="doc" value="<?php echo $d['id']; ?>">
                                                <input type="file" name="file" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" required>
                                                <button type="submit" class="btn-mini"><i class="fa-solid fa-cloud-arrow-up"></i> <?php echo $d["file_id"] ? t('docs_replace') : t('docs_upload'); ?></button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </article>
                        <?php endforeach; ?>
                    </div>

                    <p class="hint"><?php echo t('docs_formats'); ?></p>
                </section>
            <?php endif; ?>

        </div>
    </div>

    <?php require __DIR__ . "/../includes/citizen_nav.php"; ?>
</main>

<script>
document.querySelectorAll("form.confirm-form").forEach(function (f) {
    f.addEventListener("submit", function (e) {
        if (!confirm(f.dataset.confirm)) { e.preventDefault(); }
    });
});
</script>

<?php require __DIR__ . "/../includes/footer.php"; ?>
<?php
require_once __DIR__ . "/../includes/lang.php";
require __DIR__ . "/../config/database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "citizen") {
    http_response_code(403);
    exit;
}

// الملف يُعرض لصاحب الموعد فقط
$stmt = $pdo->prepare(
    "SELECT d.stored_name, d.original_name, d.mime
     FROM appointment_documents d
     JOIN appointments a ON a.id = d.appointment_id
     WHERE d.id = ? AND a.user_id = ?"
);
$stmt->execute([(int)($_GET["id"] ?? 0), (int)$_SESSION["user_id"]]);
$f = $stmt->fetch(PDO::FETCH_ASSOC);

$path = __DIR__ . "/../storage/documents/" . ($f["stored_name"] ?? "");
if (!$f || !preg_match('/^[a-f0-9]{32}\.(pdf|jpg|png)$/', $f["stored_name"]) || !is_file($path)) {
    http_response_code(404);
    exit;
}

header("Content-Type: " . $f["mime"]);
header("Content-Length: " . filesize($path));
header("Content-Disposition: inline; filename*=UTF-8''" . rawurlencode($f["original_name"]));
header("X-Content-Type-Options: nosniff");
header("Cache-Control: private, no-store");
readfile($path);