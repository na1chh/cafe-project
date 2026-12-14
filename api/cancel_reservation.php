<?php
/**
 * POST: reservation_id. Müşteri bekleyen rezervasyonunu iptal eder, masa hemen açılır.
 * Ayırttıktan LATE_CANCEL_MINUTES dakika sonra yapılan iptal, gelmeme sınırına sayılır.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
api_boot();
require_api_post();
$user = require_api_login();
expire_reservations();

$pdo = db();
$id  = (int) post_text('reservation_id');

$st = $pdo->prepare('SELECT table_id FROM reservations WHERE id = :id AND user_id = :u');
$st->execute(['id' => $id, 'u' => $user['id']]);
$tableId = $st->fetchColumn();
if ($tableId === false) {
    json_error('Rezervasyon bulunamadı.', 404);
}

$pdo->beginTransaction();
lock_table((int) $tableId);
$st = $pdo->prepare(
    "UPDATE reservations
        SET status = 'cancelled', is_late_cancel = IF(created_at < NOW() - INTERVAL " . LATE_CANCEL_MINUTES . " MINUTE, 1, 0)
      WHERE id = :id AND status = 'reserved' AND expires_at > NOW()"
);
$st->execute(['id' => $id]);
if ($st->rowCount() === 0) {
    json_error('Bu rezervasyon artık iptal edilemez; süresi dolmuş ya da masaya oturulmuş.', 409);
}
$st = $pdo->prepare("UPDATE cafe_tables SET status = 'available' WHERE id = :id AND status = 'reserved'");
$st->execute(['id' => $tableId]);
$pdo->commit();

json_response(['success' => true, 'message' => 'Rezervasyonunuz iptal edildi, masa yeniden açıldı. Haber verdiğiniz için teşekkürler.']);
