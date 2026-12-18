<?php
/**
 * POST: action = list | occupy | release | add | delete | reservations | reservation_status
 *  occupy  : masayı "Oturuyor" yapar; bekleyen rezervasyon varsa misafiri gelmiş sayar
 *  release : masayı "Müsait" yapar; oturan kaydı tamamlar, bekleyeni cezasız iptal eder
 * Ayrıca masa ekleme/silme ve rezervasyon listesi.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
api_boot();
require_api_post();
require_api_admin();
$pdo = db();

switch (post_text('action')) {

    case 'list':
        expire_reservations();
        $open = $pdo->query("SELECT table_id, COUNT(*) AS n, SUM(total_amount) AS total FROM table_orders WHERE status <> 'closed' GROUP BY table_id")->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
        $people = [];
        foreach ($pdo->query("SELECT r.table_id, r.guest_count, u.full_name FROM reservations r JOIN users u ON u.id = r.user_id WHERE r.status IN ('reserved','seated') ORDER BY r.id")->fetchAll() as $r) {
            $people[(int) $r['table_id']] = ['name' => $r['full_name'], 'guests' => (int) $r['guest_count']];
        }
        json_response(['success' => true, 'tables' => array_map(static fn($t) => [
            'id'      => $t['id'],
            'code'    => $t['code'],
            'status'  => $t['status'],
            'minutes' => $t['minutes'],
            'person'  => $people[$t['id']] ?? null,
            'orders'  => (int) ($open[$t['id']]['n'] ?? 0),
            'total'   => (float) ($open[$t['id']]['total'] ?? 0),
        ], live_tables())]);

    case 'occupy':
    case 'release':
        expire_reservations();
        $occupy = post_text('action') === 'occupy';
        $pdo->beginTransaction();
        $t = lock_table((int) post_text('table_id'));
        if ($t === null) {
            json_error('Masa bulunamadı.', 404);
        }
        if ($occupy) {
            $held = table_reservation((int) $t['id']);
            if ($held) {
                seat_reservation((int) $held['id']);
            }
            set_table_status((int) $t['id'], 'occupied');
        } else {
            if (open_order_count((int) $t['id']) > 0) {
                json_error($t['table_code'] . ' masasında açık sipariş var. Boşaltmak için önce hesabı kapatın.', 409);
            }
            release_table((int) $t['id']);
        }
        $pdo->commit();
        json_response(['success' => true, 'message' => $t['table_code'] . ($occupy ? ' masasında misafir oturuyor.' : ' müsait.')]);

    case 'add':
        $d = [
            'table_code'  => mb_strtoupper(post_text('table_code'), 'UTF-8'),
            'table_name'  => post_text('table_name'),
            'zone'        => post_text('zone'),
            'capacity'    => (int) post_text('capacity'),
            'has_outlet'  => post_text('has_outlet') === '1' ? 1 : 0,
            'is_quiet'    => post_text('is_quiet') === '1' ? 1 : 0,
            'pos_x'       => (int) post_text('pos_x'),
            'pos_y'       => (int) post_text('pos_y'),
            'shape'       => post_text('shape'),
            'description' => post_text('description'),
        ];
        if (!preg_match('/^[A-Z0-9]{1,6}$/', $d['table_code'])) {
            json_error('Masa kodu 1-6 harf ya da rakam olmalı (ör. S7).');
        }
        if ($d['table_name'] === '' || mb_strlen($d['table_name']) > 80) {
            json_error('Masaya bir ad verin (en fazla 80 karakter).');
        }
        if (!in_array($d['zone'], TABLE_ZONES, true) || !isset(TABLE_SHAPES[$d['shape']])) {
            json_error('Bölge ve biçimi listeden seçin.');
        }
        if ($d['capacity'] < 1 || $d['capacity'] > 6) {
            json_error('Kapasite 1 ile 6 arasında olmalı.');
        }
        if ($d['pos_x'] < 50 || $d['pos_x'] > 1150 || $d['pos_y'] < 50 || $d['pos_y'] > 700) {
            json_error('Masanın yerini kroki üzerinde tıklayarak seçin.');
        }
        $st = $pdo->prepare('SELECT table_code FROM cafe_tables WHERE ABS(pos_x - :x) < 55 AND ABS(pos_y - :y) < 45 LIMIT 1');
        $st->execute(['x' => $d['pos_x'], 'y' => $d['pos_y']]);
        $near = $st->fetchColumn();
        if ($near !== false) {
            json_error('Seçtiğiniz nokta ' . $near . ' masasının üstüne geliyor. Krokide daha boş bir yer seçin.', 409);
        }
        if ($d['description'] === '' || mb_strlen($d['description']) > 1000) {
            json_error('Misafirlerin göreceği kısa bir atmosfer açıklaması yazın.');
        }
        try {
            $st = $pdo->prepare(
                'INSERT INTO cafe_tables (table_code, table_name, zone, capacity, has_outlet, is_quiet, pos_x, pos_y, shape, description)
                 VALUES (:table_code, :table_name, :zone, :capacity, :has_outlet, :is_quiet, :pos_x, :pos_y, :shape, :description)'
            );
            $st->execute($d);
        } catch (PDOException $ex) {
            if ($ex->getCode() !== '23000') {
                throw $ex;
            }
            json_error($d['table_code'] . ' kodlu bir masa zaten var.', 409);
        }
        json_response(['success' => true, 'message' => $d['table_code'] . ' krokiye eklendi.']);

    case 'delete':
        $pdo->beginTransaction();
        $t = lock_table((int) post_text('table_id'));
        if ($t === null) {
            json_error('Masa bulunamadı.', 404);
        }
        // Geçmişi olan masa silinirse sipariş ve rezervasyon kayıtları da silinirdi; buna izin verilmez.
        $st = $pdo->prepare('SELECT (SELECT COUNT(*) FROM table_orders WHERE table_id = :a) + (SELECT COUNT(*) FROM reservations WHERE table_id = :b)');
        $st->execute(['a' => $t['id'], 'b' => $t['id']]);
        if ((int) $st->fetchColumn() > 0) {
            json_error($t['table_code'] . ' masasının sipariş ya da rezervasyon kaydı olduğu için silinemez.', 409);
        }
        $st = $pdo->prepare('DELETE FROM cafe_tables WHERE id = :id');
        $st->execute(['id' => $t['id']]);
        $pdo->commit();
        json_response(['success' => true, 'message' => $t['table_code'] . ' krokiden kaldırıldı.']);

    case 'reservations':
        expire_reservations();
        $filters = [
            'active' => "r.status IN ('reserved','seated') ORDER BY r.status = 'seated', r.expires_at",
            'today'  => 'r.created_at >= CURDATE() ORDER BY r.id DESC',
            'past'   => "r.status NOT IN ('reserved','seated') ORDER BY r.id DESC",
        ];
        $rows = $pdo->query(
            'SELECT r.*, u.full_name, u.phone, t.table_code, t.table_name, TIMESTAMPDIFF(SECOND, NOW(), r.expires_at) AS seconds_left
               FROM reservations r JOIN users u ON u.id = r.user_id JOIN cafe_tables t ON t.id = r.table_id
              WHERE ' . ($filters[post_text('filter')] ?? $filters['active']) . ' LIMIT 200'
        )->fetchAll();
        $pre = preorders_for(array_map(static fn($r) => (int) $r['id'], $rows));
        // Ön siparişten açılan fişlerin güncel aşaması: listede "Masada · Hazırlanıyor" gibi görünür.
        $stage = $pdo->query('SELECT reservation_id, status FROM table_orders WHERE reservation_id IS NOT NULL')->fetchAll(PDO::FETCH_KEY_PAIR);
        $names = ['received' => 'Yeni sipariş', 'preparing' => 'Hazırlanıyor', 'served' => 'Servis edildi', 'closed' => 'Hesap kapandı'];
        json_response(['success' => true, 'reservations' => array_map(static fn($r) => [
            'id'         => (int) $r['id'],
            'when'       => date('H:i', strtotime($r['created_at'])),
            'date_label' => date('Y-m-d', strtotime($r['created_at'])) === date('Y-m-d') ? 'Bugün' : tr_date($r['created_at']),
            'hold'       => (int) $r['hold_minutes'],
            'minutes'    => $r['status'] === 'reserved' ? minutes_left($r['seconds_left']) : 0,
            'guests'     => (int) $r['guest_count'],
            'customer'   => $r['full_name'],
            'phone'      => $r['phone'],
            'table_code' => $r['table_code'],
            'table_name' => $r['table_name'],
            'note'       => (string) $r['note'],
            'status'     => $r['status'],
            'label'      => RES_STATUS[$r['status']] . ((int) $r['is_late_cancel'] === 1 ? ' (geç)' : ''),
            'items'      => $pre[(int) $r['id']] ?? [],
            'stage'      => $r['status'] === 'seated' && isset($stage[$r['id']]) ? 'Masada · ' . $names[$stage[$r['id']]] : '',
        ], $rows)]);

    case 'reservation_status':
        // İzin verilen geçişler: reserved -> seated | cancelled, seated -> completed
        expire_reservations();
        $id   = (int) post_text('reservation_id');
        $next = post_text('status');
        $st   = $pdo->prepare('SELECT table_id FROM reservations WHERE id = :id');
        $st->execute(['id' => $id]);
        $tableId = $st->fetchColumn();
        if ($tableId === false) {
            json_error('Rezervasyon bulunamadı.', 404);
        }
        $pdo->beginTransaction();
        $t  = lock_table((int) $tableId);
        $st = $pdo->prepare('SELECT status FROM reservations WHERE id = :id FOR UPDATE');
        $st->execute(['id' => $id]);
        $now = $st->fetchColumn();
        if (!in_array($next, ['reserved' => ['seated', 'cancelled'], 'seated' => ['completed']][$now] ?? [], true)) {
            json_error('Bu rezervasyon "' . RES_STATUS[$now] . '" durumunda; istenen değişiklik yapılamaz.', 409);
        }
        if ($next === 'seated') {
            seat_reservation($id);
            set_table_status((int) $t['id'], 'occupied');
        } else {
            if ($next === 'completed' && open_order_count((int) $t['id']) > 0) {
                json_error($t['table_code'] . ' masasında açık sipariş var. Önce hesabı kapatın.', 409);
            }
            release_table((int) $t['id']);
        }
        $pdo->commit();
        json_response(['success' => true, 'message' => $t['table_code'] . ': ' . RES_STATUS[$next] . '.']);

    default:
        json_error('Bilinmeyen işlem.', 400);
}
