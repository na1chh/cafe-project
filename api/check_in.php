<?php
/**
 * POST: table_id. QR kodla gelen misafir "oturdum" der.
 * Kendi rezervasyonu varsa seated olur; masa herkese "Oturuyor" görünür.
 * Giriş zorunlu değildir. Başkasına ayrılmış masa reddedilir.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
api_boot();
require_api_post();
expire_reservations();

$user   = current_user();
$userId = $user ? (int) $user['id'] : null;
$table  = lock_visit((int) post_text('table_id'), $userId);
if ($table === null) {
    json_error('Masa bulunamadı. QR kodu yeniden okutun.', 404);
}
seat_visitor($table, $userId);
db()->commit();
set_active_table((int) $table['id']);

// Bu masada açık siparişi (ön sipariş dahil) olan misafir yeniden menüye zorlanmaz.
$orders = open_table_orders((int) $table['id']);
if ($orders) {
    $waiting = array_filter($orders, static fn($o) => $o['preorder'] && $o['status'] === 'received');
    json_response([
        'success'  => true,
        'message'  => 'Hoş geldiniz! ' . $table['table_name'] . ' oturumunuz başladı.' . ($waiting ? ' Ön siparişiniz baristaya iletildi, hazırlanıyor.' : ''),
        'redirect' => 'siparis_durum.php?order=' . $orders[0]['id'] . '&geldin=1',
    ]);
}

json_response([
    'success'  => true,
    'message'  => 'Hoş geldiniz! ' . $table['table_code'] . ' masası sizin, dilediğiniz kadar oturun.',
    'redirect' => 'menu.php?mode=dine_in&table_id=' . (int) $table['id'],
]);
