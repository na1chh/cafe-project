<?php
/**
 * POST: action = list | status | close
 *  list   : kapanmamış siparişler ve okunmamış mesaj sayısı (canlı ekran yoklaması)
 *  status : order_id siparişini preparing ya da served durumuna ilerletir
 *  close  : table_id masasının hesabını kapatır ve masayı boşaltır (force=1: servis edilmemişler dahil)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
api_boot();
require_api_post();
$admin = require_api_admin();
$pdo   = db();

switch (post_text('action')) {

    case 'list':
        $ids  = $pdo->query("SELECT id FROM table_orders WHERE status <> 'closed'")->fetchAll(PDO::FETCH_COLUMN);
        $today = $pdo->prepare("SELECT COUNT(*) AS n, COALESCE(SUM(total_amount), 0) AS total FROM table_orders WHERE status = 'closed' AND " . PAID_AT . ' >= :d');
        $today->execute(['d' => date('Y-m-d') . ' 00:00:00']);
        $closed = $today->fetch();
        json_response([
            'success'      => true,
            'orders'       => array_reverse(orders_payload(array_map('intval', $ids))),   // en uzun bekleyen başta
            'closed_today' => (int) $closed['n'],
            'sales_today'  => (float) $closed['total'],
            'unread'       => unread_count($admin),
        ]);

    case 'status':
        $next = post_text('status');
        if (!in_array($next, ['preparing', 'served'], true)) {
            json_error('Geçersiz sipariş durumu.');
        }
        $pdo->beginTransaction();
        $st = $pdo->prepare('SELECT id, status FROM table_orders WHERE id = :id FOR UPDATE');
        $st->execute(['id' => (int) post_text('order_id')]);
        $order = $st->fetch();
        if (!$order) {
            json_error('Sipariş bulunamadı.', 404);
        }
        $rank = array_flip(array_keys(ORDER_STATUS));
        if ($rank[$next] <= $rank[$order['status']]) {
            json_error('Bu sipariş zaten "' . ORDER_STATUS[$order['status']] . '" durumunda.', 409);
        }
        $st = $pdo->prepare('UPDATE table_orders SET status = :s WHERE id = :id');
        $st->execute(['s' => $next, 'id' => $order['id']]);
        $pdo->commit();
        json_response(['success' => true, 'message' => '#' . $order['id'] . ': ' . ORDER_STATUS[$next] . '.']);

    case 'close':
        $pdo->beginTransaction();
        $table = lock_table((int) post_text('table_id'));
        if ($table === null) {
            json_error('Masa bulunamadı.', 404);
        }
        $st = $pdo->prepare("SELECT id, user_id, status, total_amount FROM table_orders WHERE table_id = :t AND status <> 'closed' FOR UPDATE");
        $st->execute(['t' => $table['id']]);
        $open = $st->fetchAll();
        if (!$open) {
            json_error('Bu masada açık hesap yok.', 409);
        }
        $waiting = count(array_filter($open, static fn($o) => $o['status'] !== 'served'));
        if ($waiting > 0 && post_text('force') !== '1') {
            json_error($table['table_code'] . ' masasında henüz servis edilmemiş ' . $waiting . ' sipariş var.', 409, ['needs_confirm' => true]);
        }
        // Kapanış saati de yazılır: tutar, siparişin verildiği güne değil hesabın kapandığı güne sayılır (PAID_AT).
        $st = $pdo->prepare("UPDATE table_orders SET status = 'closed', bill_requested_at = NOW() WHERE table_id = :t AND status <> 'closed'");
        $st->execute(['t' => $table['id']]);
        release_table((int) $table['id']);

        // Sadakat: bu ziyarette sipariş veren her üye bir damga kazanır.
        $members = array_unique(array_filter(array_map(static fn($o) => (int) $o['user_id'], $open)));
        $st = $pdo->prepare("UPDATE users SET stamps = stamps + 1 WHERE id = :id AND role = 'customer'");
        foreach ($members as $uid) {
            $st->execute(['id' => $uid]);
        }
        $pdo->commit();
        $total = array_sum(array_map(static fn($o) => (float) $o['total_amount'], $open));
        json_response([
            'success' => true,
            'total'   => $total,
            'message' => $table['table_code'] . ' hesabı kapatıldı (' . tr_money($total) . '). Masa müsait.',
        ]);

    default:
        json_error('Bilinmeyen işlem.', 400);
}
