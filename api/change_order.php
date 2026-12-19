<?php
/**
 * Verilmiş siparişi değiştirme: masa taşıma, kalem düzenleme, iptal.
 *  GET  : what=tables  taşınabilecek müsait masalar
 *         what=items   order_id siparişinin kalemleri ve menü
 *  POST : action = move (order_id, table_id) | update (order_id, items) | cancel (order_id)
 * Yalnız siparişi görebilen ziyaretçi ve kapanmamış sipariş için çalışır.
 * Kalemler yalnız "received" durumunda değişir. Kilit sırası: masa -> sipariş.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
api_boot();

const LOCKED_ITEMS_MESSAGE = 'Siparişiniz hazırlanmaya başlandığı için mevcut ürünler değiştirilemez; dilerseniz masanıza ek ürün ekleyebilirsiniz.';

$pdo    = db();
$isPost = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
if ($isPost) {
    require_api_post();
}

/** Ziyaretçinin kapanmamış siparişi; değilse hata döner. */
function my_open_order(int $orderId, bool $lock = false): array
{
    if ($orderId < 1 || !can_view_order($orderId)) {
        json_error('Sipariş bulunamadı.', 404);
    }
    $st = db()->prepare('SELECT * FROM table_orders WHERE id = :id' . ($lock ? ' FOR UPDATE' : ''));
    $st->execute(['id' => $orderId]);
    $order = $st->fetch();
    if (!$order) {
        json_error('Sipariş bulunamadı.', 404);
    }
    if ($order['status'] === 'closed') {
        json_error('Bu hesap kapatıldı; sipariş artık değiştirilemez.', 409);
    }
    return $order;
}

/** Siparişin masasını ve ardından kendisini kilitler. */
function lock_my_order(int $orderId): array
{
    $tableId = (int) my_open_order($orderId)['table_id'];
    db()->beginTransaction();
    lock_table($tableId);
    $order = my_open_order($orderId, true);
    if ((int) $order['table_id'] !== $tableId) {
        json_error('Siparişiniz az önce başka bir masaya taşındı. Sayfayı yenileyin.', 409);
    }
    return $order;
}

function order_lines(int $orderId): array
{
    $st = db()->prepare(
        'SELECT i.id, i.menu_item_id, i.quantity, i.unit_price, i.variant, m.name
           FROM table_order_items i JOIN menu_items m ON m.id = i.menu_item_id
          WHERE i.table_order_id = :o ORDER BY i.id'
    );
    $st->execute(['o' => $orderId]);
    return $st->fetchAll();
}

function line_key(array $row): string
{
    return $row['menu_item_id'] . (($row['variant'] ?? '') !== '' ? ':' . $row['variant'] : '');
}

if (!$isPost) {
    if (($_GET['what'] ?? '') === 'tables') {
        expire_reservations();
        $rows = $pdo->query(
            "SELECT t.id, t.table_code, t.table_name, t.zone, t.capacity FROM cafe_tables t
              WHERE t.status = 'available'
                AND NOT EXISTS (SELECT 1 FROM table_orders o WHERE o.table_id = t.id AND o.status <> 'closed')
              ORDER BY t.zone, t.table_code"
        )->fetchAll();
        json_response(['success' => true, 'tables' => $rows]);
    }

    $order = my_open_order((int) ($_GET['order_id'] ?? 0));
    $lines = array_map(static fn($r) => [
        'key'   => line_key($r),
        'name'  => line_name($r),
        'qty'   => (int) $r['quantity'],
        'price' => (float) $r['unit_price'],
        'gift'  => (float) $r['unit_price'] == 0.0,
    ], order_lines((int) $order['id']));

    $menu = [];
    foreach ($pdo->query('SELECT id, name, category, price, options FROM menu_items WHERE is_available = 1 ORDER BY category, name') as $m) {
        foreach (item_options($m['options']) ?: [''] as $v) {
            $menu[] = [
                'key'      => $m['id'] . ($v !== '' ? ':' . $v : ''),
                'name'     => line_name(['name' => $m['name'], 'variant' => $v]),
                'category' => $m['category'],
                'price'    => (float) $m['price'],
            ];
        }
    }
    json_response([
        'success'  => true,
        'status'   => $order['status'],
        'editable' => $order['status'] === 'received',
        'message'  => $order['status'] === 'received' ? '' : LOCKED_ITEMS_MESSAGE,
        'table_id' => (int) $order['table_id'],
        'max'      => MAX_QTY,
        'lines'    => $lines,
        'menu'     => $menu,
    ]);
}

$action  = post_text('action');
$orderId = (int) post_text('order_id');

if ($action === 'move') {
    $newId = (int) post_text('table_id');
    expire_reservations();
    $oldId = (int) my_open_order($orderId)['table_id'];
    if ($newId === $oldId) {
        json_error('Zaten bu masadasınız.');
    }
    $user = current_user();

    $pdo->beginTransaction();
    $ids = [$oldId, $newId];
    sort($ids);
    $tables = [];
    foreach ($ids as $id) {
        $tables[$id] = lock_table($id);
    }
    if ($user) {
        lock_user((int) $user['id']);
    }
    if ((int) my_open_order($orderId, true)['table_id'] !== $oldId) {
        json_error('Siparişiniz az önce başka bir masaya taşındı. Sayfayı yenileyin.', 409);
    }
    $new = $tables[$newId];
    if ($new === null) {
        json_error('Masa bulunamadı.', 404);
    }
    if ($new['status'] !== 'available' || open_order_count($newId) > 0 || table_reservation($newId)) {
        json_error($new['table_code'] . ' masası az önce doldu. Lütfen başka bir masa seçin.', 409, ['taken' => true]);
    }

    // Ziyaretçinin bu masadaki bütün açık fişleri birlikte taşınır.
    $moving = array_values(array_unique(array_merge(
        [$orderId],
        array_column(array_filter(orders_payload(open_order_ids()), static fn($o) => $o['table_id'] === $oldId), 'id')
    )));
    $marks = implode(',', array_fill(0, count($moving), '?'));
    $st = $pdo->prepare("SELECT reservation_id FROM table_orders WHERE id IN ($marks) AND reservation_id IS NOT NULL");
    $st->execute($moving);
    $resIds = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN)) ?: [0];

    $st = $pdo->prepare("UPDATE table_orders SET table_id = ? WHERE status <> 'closed' AND id IN ($marks)");
    $st->execute(array_merge([$newId], $moving));

    $resMarks = implode(',', array_fill(0, count($resIds), '?'));
    $st = $pdo->prepare("UPDATE reservations SET table_id = ? WHERE table_id = ? AND status IN ('reserved','seated') AND (user_id = ? OR id IN ($resMarks))");
    $st->execute(array_merge([$newId, $oldId, $user ? (int) $user['id'] : 0], $resIds));

    set_table_status($newId, 'occupied');
    $st = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE table_id = :t AND status IN ('reserved','seated')");
    $st->execute(['t' => $oldId]);
    if (open_order_count($oldId) === 0 && (int) $st->fetchColumn() === 0) {
        set_table_status($oldId, 'available');
    }
    $pdo->commit();
    set_active_table($newId);

    json_response([
        'success'  => true,
        'message'  => 'Masanız ' . $new['table_name'] . ' olarak değiştirildi.',
        'redirect' => 'siparis_durum.php?order=' . $orderId . '&tasindi=1',
    ]);
}

if ($action === 'update') {
    $raw = json_decode(post_text('items'), true);
    if (!is_array($raw)) {
        json_error('Sipariş bilgisi okunamadı. Sayfayı yenileyip tekrar deneyin.');
    }
    $order = lock_my_order($orderId);
    if ($order['status'] !== 'received') {
        json_error(LOCKED_ITEMS_MESSAGE, 409, ['locked' => true]);
    }

    $paid    = [];   // anahtar => mevcut satır
    $extra   = [];   // aynı anahtarlı fazladan satırlar
    $perItem = [];   // ürün başına toplam (hediye dahil)
    $gifts   = 0;
    foreach (order_lines($orderId) as $r) {
        if ((float) $r['unit_price'] == 0.0) {
            $gifts++;
            $perItem[(int) $r['menu_item_id']] = ($perItem[(int) $r['menu_item_id']] ?? 0) + (int) $r['quantity'];
            continue;
        }
        $k = line_key($r);
        if (isset($paid[$k])) {
            $paid[$k]['quantity'] += (int) $r['quantity'];
            $extra[] = (int) $r['id'];
        } else {
            $paid[$k] = $r;
        }
    }

    $wanted = [];
    $check  = [];    // yeni eklenen ya da artırılan kalemler güncel menüye göre doğrulanır
    foreach ($raw as $key => $qty) {
        $key = (string) $key;
        if (!is_int($qty) || $qty < 0) {
            json_error('Sipariş bilgisi okunamadı. Sayfayı yenileyip tekrar deneyin.');
        }
        if ($qty === 0) {
            continue;
        }
        $id = (int) $key;
        $perItem[$id] = ($perItem[$id] ?? 0) + $qty;
        if ($perItem[$id] > MAX_QTY) {
            json_error('Bir üründen en fazla ' . MAX_QTY . ' adet ekleyebilirsiniz.');
        }
        $wanted[$key] = $qty;
        if (!isset($paid[$key]) || $qty > (int) $paid[$key]['quantity']) {
            $check[$key] = $qty;
        }
    }
    if (!$wanted && $gifts === 0) {
        json_error('Siparişte en az bir ürün kalmalı. Tümünden vazgeçtiyseniz siparişi iptal edebilirsiniz.', 422, ['empty' => true]);
    }
    $fresh = [];
    foreach ($check ? read_order_items(json_encode($check, JSON_UNESCAPED_UNICODE)) : [] as $i) {
        $fresh[$i['id'] . ($i['variant'] !== null ? ':' . $i['variant'] : '')] = $i;
    }

    $del = $pdo->prepare('DELETE FROM table_order_items WHERE id = :id');
    $upd = $pdo->prepare('UPDATE table_order_items SET quantity = :q WHERE id = :id');
    $ins = $pdo->prepare('INSERT INTO table_order_items (table_order_id, menu_item_id, quantity, unit_price, variant) VALUES (:o, :m, :q, :p, :v)');
    foreach ($extra as $id) {
        $del->execute(['id' => $id]);
    }
    foreach ($paid as $k => $r) {
        if (isset($wanted[$k])) {
            $upd->execute(['q' => $wanted[$k], 'id' => $r['id']]);
        } else {
            $del->execute(['id' => $r['id']]);
        }
    }
    foreach ($fresh as $k => $i) {
        if (!isset($paid[$k])) {
            $ins->execute(['o' => $orderId, 'm' => $i['id'], 'q' => $wanted[$k], 'p' => number_format((float) $i['price'], 2, '.', ''), 'v' => $i['variant']]);
        }
    }
    $st = $pdo->prepare('UPDATE table_orders SET total_amount = (SELECT COALESCE(SUM(quantity * unit_price), 0) FROM table_order_items WHERE table_order_id = :a) WHERE id = :b');
    $st->execute(['a' => $orderId, 'b' => $orderId]);
    $pdo->commit();
    json_response(['success' => true, 'message' => 'Siparişiniz güncellendi.']);
}

if ($action === 'cancel') {
    $order = lock_my_order($orderId);
    if ($order['status'] !== 'received') {
        json_error(LOCKED_ITEMS_MESSAGE, 409, ['locked' => true]);
    }
    // Hediye içecekli sipariş iptal edilirse harcanan damgalar geri verilir.
    $gifts = array_sum(array_map(static fn($r) => (float) $r['unit_price'] == 0.0 ? (int) $r['quantity'] : 0, order_lines($orderId)));
    if ($gifts > 0 && $order['user_id'] !== null) {
        $st = $pdo->prepare('UPDATE users SET stamps = stamps + :n WHERE id = :id');
        $st->execute(['n' => $gifts * STAMPS_FOR_FREE, 'id' => $order['user_id']]);
    }
    $st = $pdo->prepare('DELETE FROM table_orders WHERE id = :id');
    $st->execute(['id' => $orderId]);
    $pdo->commit();
    json_response(['success' => true, 'message' => 'Siparişiniz iptal edildi.', 'redirect' => 'siparis_durum.php?iptal=1']);
}

json_error('Bilinmeyen işlem.', 400);
