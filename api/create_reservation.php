<?php
/**
 * POST: table_id, minutes (15 | 20 | 30), guests, note, items = {"urunId": adet}
 * Şu an müsait olan masayı en fazla 30 dakika için ayırır. Sunucuda zorunlu kurallar:
 *  - Kullanıcı başına aynı anda tek aktif rezervasyon
 *  - Son 2 saatte 2 kez gelmeyen (ya da geç iptal eden) yeni masa ayırtamaz
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
api_boot();
require_api_post();
$user = require_api_login();

if ($user['role'] !== 'customer') {
    json_error('Masa ayırtmak için müşteri hesabıyla giriş yapın. Yönetici, masaları canlı salondan yönetir.', 403);
}
$minutes = (int) post_text('minutes');
$guests  = (int) post_text('guests');
$note    = post_text('note');

if (!in_array($minutes, HOLD_OPTIONS, true)) {
    json_error('Masa en fazla ' . max(HOLD_OPTIONS) . ' dakika önceden ayırtılabilir. Geliş sürenizi seçeneklerden seçin.');
}
if ($guests < 1 || $guests > 6) {
    json_error('Kişi sayısı 1 ile 6 arasında olmalıdır. Daha kalabalıksanız bize mesaj yazın.');
}
if (mb_strlen($note) > 255) {
    json_error('Notunuz en fazla 255 karakter olabilir.');
}
$items = read_order_items(post_text('items'));

expire_reservations();

$pdo = db();
$pdo->beginTransaction();

$table = lock_table((int) post_text('table_id'));
if ($table === null) {
    json_error('Masa bulunamadı.', 404);
}
// Kullanıcı satırı da kilitlenir: aynı kişi iki sekmeden iki masa birden ayırtamaz.
$st = $pdo->prepare('SELECT id FROM users WHERE id = :id FOR UPDATE');
$st->execute(['id' => $user['id']]);
$st->fetch();

$mine = active_reservation((int) $user['id']);
if ($mine) {
    json_error(
        'Adınıza ayrılmış bir masa zaten var: ' . $mine['table_code'] . ', ' . minutes_left($mine['seconds_left']) . ' dakikası kaldı. Başka masa için önce onu iptal edin.',
        409,
        ['active' => true]
    );
}
$wait = no_show_block((int) $user['id']);
if ($wait > 0) {
    json_error(no_show_message($wait), 429, ['wait_minutes' => $wait]);
}
if ($table['status'] !== 'available') {
    json_error('Bu masa az önce ' . ($table['status'] === 'reserved' ? 'başka bir misafire ayrıldı' : 'doldu') . '. Krokiden müsait bir masa seçin.', 409, ['conflict' => true]);
}
if ((int) $table['capacity'] < $guests) {
    json_error($table['table_code'] . ' masası en fazla ' . (int) $table['capacity'] . ' kişilik.');
}

$st = $pdo->prepare(
    "INSERT INTO reservations (user_id, table_id, guest_count, hold_minutes, expires_at, status, note)
     VALUES (:u, :t, :g, :m, NOW() + INTERVAL $minutes MINUTE, 'reserved', :n)"
);
$st->execute(['u' => $user['id'], 't' => $table['id'], 'g' => $guests, 'm' => $minutes, 'n' => $note === '' ? null : $note]);
$resId = (int) $pdo->lastInsertId();

$st = $pdo->prepare('INSERT INTO reservation_orders (reservation_id, menu_item_id, quantity, unit_price, variant) VALUES (:r, :m, :q, :p, :v)');
foreach ($items as $i) {
    $st->execute(['r' => $resId, 'm' => $i['id'], 'q' => $i['quantity'], 'p' => $i['price'], 'v' => $i['variant']]);
}
set_table_status((int) $table['id'], 'reserved');
$pdo->commit();

json_response([
    'success'        => true,
    'reservation_id' => $resId,
    'total'          => items_total($items),
    'message'        => $table['table_code'] . ' masası ' . $minutes . ' dakika sizi bekliyor. Gelince masadaki QR kodu okutmanız yeterli.',
]);
