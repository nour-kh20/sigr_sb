<?php
require __DIR__ . "/../includes/staff.php";
$u = require_staff('employee');
header('Content-Type: application/json');
header('Cache-Control: no-store');

$join = "FROM appointments a JOIN employee_services es ON es.service_id = a.service_id AND es.user_id = ?
  JOIN users c ON c.id = a.user_id WHERE a.municipality_id = ?";
$args = [$u['id'], $u['municipality_id']];
function run($sql, $p) { global $pdo; $s = $pdo->prepare($sql); $s->execute($p); return $s; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true);
    if (!hash_equals(csrf_token(), (string)($body['csrf'] ?? ''))) { http_response_code(403); exit; }
    $results = [];
    foreach ($body['ops'] ?? [] as $op) {
        if ($op['uid'] != $u['id']) continue;
        $do = $op['do'];
        $at = min(time(), (int)$op['at']);
        $day = date('Y-m-d', $at);
        $a = run("SELECT a.* $join AND a.id = ?", array_merge($args, [(int)$op['id']]))->fetch(PDO::FETCH_ASSOC);
        $error = '';
        // التحقق من الصلاحيات والتعارض قبل اعتماد العملية
        if (!$a) $error = 'لا توجد صلاحية';
                elseif (!in_array($a['status'], ['pending', 'confirmed'])) $error = 'عولج من قبل';
                elseif ($a['attendance'] === 'absent' || ($a['attendance'] === 'present' && in_array($do, ['present', 'absent']))) $error = 'عولج من قبل';
        elseif ($a['taken_by'] && $a['taken_by'] != $u['id']) $error = 'الملف مع موظف آخر';
        elseif ($do === 'present' && $a['appt_date'] === $day)
            run("UPDATE appointments SET attendance = 'present' WHERE id = ?", [$a['id']]);
        elseif ($do === 'absent' && $a['appt_date'] <= $day)
            run("UPDATE appointments SET attendance = 'absent', status = 'cancelled' WHERE id = ?", [$a['id']]);
               elseif ($do === 'done' && $a['appt_date'] <= $day)
            run("UPDATE appointments SET status = 'done' WHERE id = ?", [$a['id']]);
                elseif ($do === 'accepted' || $do === 'rejected') {
            $reason = mb_substr(trim($op['reason'] ?? ''), 0, 255);
            run("UPDATE appointment_documents SET status = ?, reject_reason = ?, reviewed_at = NOW(), reviewed_by = ? WHERE appointment_id = ? AND status = 'pending'",
                [$do, $do === 'rejected' ? $reason : null, $u['id'], $a['id']]);
            if ($do === 'rejected') run("UPDATE appointments SET staff_note = ? WHERE id = ?", [$reason, $a['id']]);
        }
               else $error = 'تاريخ الموعد لا يسمح';
        if (!$error) run("INSERT INTO audit_logs (user_id, appointment_id, action, created_at) VALUES (?, ?, ?, ?)",
            [$u['id'], $a['id'], $do, date('Y-m-d H:i:s', $at)]);
        $results[] = ['key' => $op['key'], 'id' => (int)$op['id'], 'error' => $error];
    }
    echo json_encode(['results' => $results]);
    exit;
}

$list = run("SELECT a.id, a.appt_date, a.appt_time, a.attendance, c.first_name, c.last_name,
  (SELECT name_ar FROM services s WHERE s.id = a.service_id) service,
  (SELECT name_ar FROM request_types t WHERE t.id = a.request_type_id) type,
  (SELECT GROUP_CONCAT(CONCAT(r.name_ar, ': ', CASE d.status WHEN 'accepted' THEN 'مقبول' WHEN 'rejected' THEN 'مرفوض' ELSE 'قيد المراجعة' END) SEPARATOR ' | ')
     FROM appointment_documents d JOIN required_documents r ON r.id = d.document_id WHERE d.appointment_id = a.id) docs
  $join
  AND a.status IN ('pending','confirmed') AND a.appt_date BETWEEN ? AND ? ORDER BY a.appt_date, a.appt_time",
  array_merge($args, [date('Y-m-d'), date('Y-m-d', strtotime('+7 days'))]))->fetchAll(PDO::FETCH_ASSOC);
echo json_encode(['uid' => (int)$u['id'], 'csrf' => csrf_token(), 'list' => $list]);