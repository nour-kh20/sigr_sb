<?php
$cond = "status = 'pending' AND taken_by IS NULL
  AND TIMESTAMP(appt_date, appt_time) BETWEEN ? AND ?
  AND created_at < TIMESTAMP(appt_date, appt_time) - INTERVAL 48 HOUR";
$range = [date('Y-m-d H:i:s'), date('Y-m-d H:i:s', time() + 86400)];
$pdo->prepare("INSERT INTO audit_logs (user_id, appointment_id, action) SELECT 0, id, 'cancelled' FROM appointments WHERE $cond")->execute($range);
$pdo->prepare("UPDATE appointments SET status = 'cancelled' WHERE $cond")->execute($range);