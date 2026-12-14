<?php
/**
 * GET: order_id (isteğe bağlı)
 * Ziyaretçinin açık siparişleri ve istenen siparişin güncel durumu.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
api_boot();

$ids = open_order_ids();
$id  = (int) ($_GET['order_id'] ?? 0);

if ($id > 0 && !in_array($id, $ids, true)) {
    if (!can_view_order($id)) {
        json_error('Sipariş bulunamadı.', 404);
    }
    $ids[] = $id;
}

$orders = orders_payload($ids);
foreach ($orders as $o) {
    // Hesabı kapanan masanın oturumu da biter; menü yeniden masa sorar.
    if ($o['id'] === $id && $o['status'] === 'closed' && (int) ($_SESSION['active_table'] ?? 0) === $o['table_id']) {
        clear_active_table();
    }
}

json_response(['success' => true, 'orders' => $orders]);
