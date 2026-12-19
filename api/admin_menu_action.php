<?php
/**
 * POST: action = list | save | toggle | delete
 * Menü ürünü ekleme/düzenleme, stok ve Fare'nin Tavsiyesi durumu, silme.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
api_boot();
require_api_post();
require_api_admin();

$pdo = db();
$id  = (int) post_text('id');

switch (post_text('action')) {

    case 'list':
        $rows = $pdo->query('SELECT * FROM menu_items ORDER BY category, id')->fetchAll();
        json_response(['success' => true, 'items' => array_map(static fn($m) => [
            'id'              => (int) $m['id'],
            'price'           => (float) $m['price'],
            'is_barista_pick' => (int) $m['is_barista_pick'],
            'is_available'    => (int) $m['is_available'],
        ] + $m, $rows)]);

    case 'save':
        $d = [
            'category'        => post_text('category'),
            'name'            => post_text('name'),
            'origin_or_tag'   => post_text('origin_or_tag'),
            'tasting_notes'   => post_text('tasting_notes'),
            'description'     => post_text('description'),
            'pairing_tip'     => post_text('pairing_tip'),
            'price'           => str_replace(',', '.', post_text('price')),
            'roast_intensity' => post_text('roast_intensity'),
            'temp_type'       => post_text('temp_type'),
            'is_barista_pick' => post_text('is_barista_pick') === '1' ? 1 : 0,
            'is_available'    => post_text('is_available') === '1' ? 1 : 0,
            // Formda virgülle yazılır, veritabanında "|" ile saklanır.
            'options'         => implode('|', item_options(str_replace(',', '|', post_text('options')))) ?: null,
        ];
        foreach (item_options($d['options']) as $option) {
            if (mb_strlen($option) > 60 || str_contains($option, ':')) {
                json_error('Her çeşit adı en fazla 60 karakter olmalı ve iki nokta içermemeli.');
            }
        }
        if (mb_strlen((string) $d['options']) > 255) {
            json_error('Çeşit listesi en fazla 255 karakter olabilir.');
        }
        if (!in_array($d['category'], MENU_CATEGORIES, true)) {
            json_error('Lütfen listeden bir kategori seçin.');
        }
        foreach (['name' => ['Ürün adı', 100], 'origin_or_tag' => ['Çekirdek kökeni ya da etiket', 100], 'tasting_notes' => ['Tadım notları', 150],
                  'description' => ['Hikâye', 1500], 'pairing_tip' => ['Eşlikçi tavsiyesi', 150]] as $key => [$label, $max]) {
            if ($d[$key] === '' || mb_strlen($d[$key]) > $max) {
                json_error($label . ' alanını doldurun (en fazla ' . $max . ' karakter).');
            }
        }
        if (!preg_match('/^\d{1,6}(\.\d{1,2})?$/', $d['price']) || (float) $d['price'] <= 0) {
            json_error('Fiyatı rakamla yazın (ör. 145 veya 145,50).');
        }
        if (!in_array($d['roast_intensity'], ['soft', 'balanced', 'strong', 'none'], true) || !in_array($d['temp_type'], ['hot', 'cold', 'none'], true)) {
            json_error('Kavrum ve servis bilgisini listeden seçin.');
        }

        if ($id > 0) {
            $st = $pdo->prepare('SELECT COUNT(*) FROM menu_items WHERE id = :id');
            $st->execute(['id' => $id]);
            if ((int) $st->fetchColumn() === 0) {
                json_error('Ürün bulunamadı.', 404);
            }
            $sets = implode(', ', array_map(static fn($k) => "$k = :$k", array_keys($d)));
            $st = $pdo->prepare("UPDATE menu_items SET $sets WHERE id = :id");
            $st->execute($d + ['id' => $id]);
            json_response(['success' => true, 'message' => $d['name'] . ' güncellendi.']);
        }
        $cols = array_keys($d);
        $st = $pdo->prepare('INSERT INTO menu_items (' . implode(', ', $cols) . ') VALUES (:' . implode(', :', $cols) . ')');
        $st->execute($d);
        json_response(['success' => true, 'message' => $d['name'] . ' menüye eklendi.']);

    case 'toggle':
        $sql = [
            'is_available'    => 'UPDATE menu_items SET is_available = 1 - is_available WHERE id = :id',
            'is_barista_pick' => 'UPDATE menu_items SET is_barista_pick = 1 - is_barista_pick WHERE id = :id',
        ][post_text('field')] ?? null;
        if ($sql === null) {
            json_error('Geçersiz alan.', 400);
        }
        $st = $pdo->prepare($sql);
        $st->execute(['id' => $id]);
        if ($st->rowCount() === 0) {
            json_error('Ürün bulunamadı.', 404);
        }
        json_response(['success' => true, 'message' => post_text('field') === 'is_available' ? 'Stok durumu güncellendi.' : 'Fare\'nin Tavsiyesi güncellendi.']);

    case 'delete':
        // Siparişlerde geçen ürün silinirse eski hesapların kalemleri de kaybolurdu.
        $st = $pdo->prepare('SELECT (SELECT COUNT(*) FROM table_order_items WHERE menu_item_id = :a) + (SELECT COUNT(*) FROM reservation_orders WHERE menu_item_id = :b)');
        $st->execute(['a' => $id, 'b' => $id]);
        if ((int) $st->fetchColumn() > 0) {
            json_error('Bu ürün geçmiş siparişlerde yer aldığı için silinemez. Menüden kaldırmak için "Tükendi" olarak işaretleyin.', 409);
        }
        $st = $pdo->prepare('DELETE FROM menu_items WHERE id = :id');
        $st->execute(['id' => $id]);
        if ($st->rowCount() === 0) {
            json_error('Ürün bulunamadı.', 404);
        }
        json_response(['success' => true, 'message' => 'Ürün menüden silindi.']);

    default:
        json_error('Bilinmeyen işlem.', 400);
}
