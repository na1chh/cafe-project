<?php
/**
 * POST: table_id, customer_name, order_note, items = {"urunId": adet, "urunId:çeşit": adet}, use_free_coffee
 * Masadan verilen siparişi kaydeder ve masayı "oturuyor" yapar. Giriş zorunlu değildir.
 * Misafirin o masadaki rezervasyonu seated olur; başkasına ayrılmış masadan sipariş verilemez.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
api_boot();
require_api_post();

$user    = current_user();
$name    = $user ? $user['full_name'] : post_text('customer_name');
$note    = post_text('order_note');
$useFree = post_text('use_free_coffee') === '1';

if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
    json_error('Siparişi masanıza getirebilmemiz için adınızı yazın.');
}
if (mb_strlen($note) > 255) {
    json_error('Sipariş notu en fazla 255 karakter olabilir.');
}
$items = read_order_items(post_text('items'));
if (!$items) {
    json_error('Henüz bir ürün eklemediniz. Önce menüden bir şeyler ekleyin.');
}

expire_reservations();

$pdo   = db();
$table = lock_visit((int) post_text('table_id'), $user ? (int) $user['id'] : null);
if ($table === null) {
    json_error('Masa bulunamadı. Lütfen oturduğunuz masayı yeniden seçin.', 404);
}
$held = table_reservation((int) $table['id']);
$foreign = $held && (!$user || (int) $held['user_id'] !== (int) $user['id']); // bunu seat_visitor reddeder
if (!$foreign && !seated_here($table)) {
    json_error('Sipariş verebilmek için masanızdaki QR kodu okutun.', 403, ['qr' => true]);
}
seat_visitor($table, $user ? (int) $user['id'] : null);

// Aynı ziyaretçinin Fare'de bekleyen siparişlerini sınırla (yanlışlıkla art arda gönderimlere karşı).
$mine  = open_order_ids();
$fresh = 0;
foreach (orders_payload($mine) as $o) {
    $fresh += $o['status'] === 'received' ? 1 : 0;
}
if ($fresh >= MAX_OPEN_ORDERS) {
    json_error('Fare bekleyen siparişlerinize yetişsin; biri hazırlanmaya başlayınca yeniden sipariş verebilirsiniz.', 429);
}

$lines = array_map(static fn($i) => ['id' => (int) $i['id'], 'price' => (float) $i['price'], 'qty' => $i['quantity'], 'category' => $i['category'], 'variant' => $i['variant']], $items);

// Hediye: 6 damga karşılığında tepsideki en yüksek fiyatlı içeceğin bir adedi ücretsiz.
$gift = false;
if ($useFree) {
    if ($user === null || $user['role'] !== 'customer') {
        json_error('Hediye içecek için müşteri hesabınızla giriş yapın.', 403);
    }
    $best = null;
    foreach ($lines as $k => $l) {
        if (in_array($l['category'], DRINK_CATEGORIES, true) && ($best === null || $l['price'] > $lines[$best]['price'])) {
            $best = $k;
        }
    }
    if ($best === null) {
        json_error('Hediye hakkınızı kullanmak için siparişinize en az bir içecek ekleyin.');
    }
    $st = $pdo->prepare('UPDATE users SET stamps = stamps - :n WHERE id = :id AND stamps >= :min');
    $st->execute(['n' => STAMPS_FOR_FREE, 'id' => $user['id'], 'min' => STAMPS_FOR_FREE]);
    if ($st->rowCount() === 0) {
        json_error('Hediye içecek için ' . STAMPS_FOR_FREE . ' damga gerekiyor.');
    }
    $lines[$best]['qty']--;
    $lines[] = ['id' => $lines[$best]['id'], 'price' => 0.0, 'qty' => 1, 'category' => '', 'variant' => $lines[$best]['variant']];
    $lines   = array_values(array_filter($lines, static fn($l) => $l['qty'] > 0));
    $gift    = true;
}

$total = array_sum(array_map(static fn($l) => $l['price'] * $l['qty'], $lines));

$st = $pdo->prepare(
    "INSERT INTO table_orders (table_id, user_id, customer_name, order_note, total_amount, status)
     VALUES (:t, :u, :n, :note, :total, 'received')"
);
$st->execute([
    't'     => $table['id'],
    'u'     => $user ? $user['id'] : null,
    'n'     => $name,
    'note'  => $note === '' ? null : $note,
    'total' => number_format($total, 2, '.', ''),
]);
$orderId = (int) $pdo->lastInsertId();

$st = $pdo->prepare('INSERT INTO table_order_items (table_order_id, menu_item_id, quantity, unit_price, variant) VALUES (:o, :m, :q, :p, :v)');
foreach ($lines as $l) {
    $st->execute(['o' => $orderId, 'm' => $l['id'], 'q' => $l['qty'], 'p' => number_format($l['price'], 2, '.', ''), 'v' => $l['variant']]);
}
$pdo->commit();

remember_order($orderId);
set_active_table((int) $table['id']);

json_response([
    'success'  => true,
    'order_id' => $orderId,
    'total'    => $total,
    'gift'     => $gift,
    'message'  => 'Siparişiniz Fare\'ye ulaştı.',
    'redirect' => 'siparis_durum.php?order=' . $orderId,
]);
