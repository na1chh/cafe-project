<?php
/**
 * POST: table_id. Misafir hesabı ister; yalnız kendi açık siparişleri işaretlenir.
 * Hesabı yine yönetici kapatır, bu istek panelde haber verir.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
api_boot();
require_api_post();

$ids = array_column(open_table_orders((int) post_text('table_id')), 'id');
if (!$ids) {
    json_error('Bu masada size ait açık bir hesap bulunamadı.', 404);
}
$marks = implode(',', array_fill(0, count($ids), '?'));
$st = db()->prepare("UPDATE table_orders SET bill_requested_at = COALESCE(bill_requested_at, NOW()) WHERE status <> 'closed' AND id IN ($marks)");
$st->execute($ids);

json_response(['success' => true, 'message' => 'Hesap isteğiniz tezgâha ulaştı, hemen geliyoruz.']);
