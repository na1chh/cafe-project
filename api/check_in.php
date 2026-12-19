<?php
/**
 * POST: table (masa kodu, ör. P1) ya da table_id; isteğe bağlı join=1, move=1.
 * Masaya oturma yalnızca QR okutmayla (ya da demo seçiciyle) buradan yapılır.
 *  - Kendi rezervasyonu: seated olur, ön sipariş fişe döner.
 *  - Müsait masa: hemen oturulur.
 *  - Başkasına ayrılmış masa reddedilir.
 *  - Dolu masaya katılmak (join) ve başka masadaki rezervasyonu bırakmak (move) onay ister.
 * Giriş zorunlu değildir.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
api_boot();
require_api_post();
expire_reservations();

$user    = current_user();
$userId  = $user ? (int) $user['id'] : null;
$tableId = (int) post_text('table_id');
$code    = mb_strtoupper(post_text('table'), 'UTF-8');
if ($code !== '') {
    $st = db()->prepare('SELECT id FROM cafe_tables WHERE table_code = :c');
    $st->execute(['c' => $code]);
    $tableId = (int) $st->fetchColumn();
}

$table = lock_visit($tableId, $userId);
if ($table === null) {
    json_error('Bu koda ait bir masa bulunamadı. QR kodu yeniden okutun ya da kodu kontrol edin.', 404);
}

$held = table_reservation((int) $table['id']);
$mine = $userId ? active_reservation($userId) : null;
$here = seated_here($table);
if (!$held && !$here && $table['status'] === 'occupied' && post_text('join') !== '1') {
    json_error('Bu masada oturan var. Arkadaşlarınızın yanına katılıyorsanız onaylayın.', 409, ['confirm' => 'join']);
}
if ($mine && (int) $mine['table_id'] !== (int) $table['id'] && (!$held || (int) $held['user_id'] === $userId) && post_text('move') !== '1') {
    json_error('Adınıza ' . $mine['table_code'] . ' masası ayrılmış. ' . $table['table_code'] . ' masasına oturursanız o rezervasyon iptal edilir.', 409, ['confirm' => 'move']);
}

seat_visitor($table, $userId); // başkasına ayrılmış masayı burada reddeder
db()->commit();
set_active_table((int) $table['id']);

// Bu masada açık siparişi (ön sipariş dahil) olan misafir yeniden menüye zorlanmaz.
$orders = open_table_orders((int) $table['id']);
if ($orders) {
    $waiting = array_filter($orders, static fn($o) => $o['preorder'] && $o['status'] === 'received');
    json_response([
        'success'  => true,
        'message'  => 'Hoş geldiniz! ' . $table['table_name'] . ' oturumunuz başladı.' . ($waiting ? ' Ön siparişiniz Fare\'ye iletildi.' : ''),
        'redirect' => 'siparis_durum.php?order=' . $orders[0]['id'] . '&geldin=1',
    ]);
}

json_response([
    'success'  => true,
    'message'  => 'Hoş geldiniz! ' . $table['table_code'] . ' masası sizin, dilediğiniz kadar oturun.',
    'redirect' => 'menu.php?mode=dine_in&table_id=' . (int) $table['id'],
]);
