<?php
/**
 * POST: action = list | save | toggle | delete | bulk_price_update | bulk_price_undo
 * Menü ürünü ekleme/düzenleme, stok ve Fare'nin Tavsiyesi durumu, silme,
 * toplu zam/indirim ve son toplu işlemi geri alma.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
api_boot();
require_api_post();
require_api_admin();

const BULK_ROUNDING  = ['none' => 1, 'integer' => 100, 'five' => 500]; // yuvarlama adımı, kuruş
const BULK_MAX_PRICE = 99999999;                                       // kuruş; ürün formunun kabul ettiği en yüksek fiyat

/**
 * Yeni fiyat (kuruş). Tam sayıyla hesaplanır; assets/js/admin.js içindeki önizleme aynı formülü kullanır.
 * $basis: yüzde x 100 (%12,5 = 1250), indirimde eksi.
 */
function bulk_price(int $old, int $basis, int $step): int
{
    $den = 10000 * $step;
    $new = intdiv(2 * $old * (10000 + $basis) + $den, 2 * $den) * $step; // yarımlar yukarı
    return max(100, $new);
}

/** Paneldeki "geri al" satırı için son toplu işlemin özeti; yedek yoksa null. */
function bulk_undo_info(): ?array
{
    $b = $_SESSION['last_bulk_price_backup'] ?? null;
    return is_array($b) && !empty($b['prices']) ? ['time' => $b['time'], 'summary' => $b['summary'], 'count' => $b['count']] : null;
}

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
        ] + $m, $rows), 'undo' => bulk_undo_info()]);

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

    // Yalnız menu_items.price değişir. Siparişler kendi unit_price kopyasını taşıdığı için etkilenmez.
    case 'bulk_price_update':
        $mode     = post_text('mode');
        $category = post_text('category') ?: 'all';
        $rounding = post_text('rounding') ?: 'integer';
        $percent  = str_replace(',', '.', post_text('percent'));
        if (!in_array($mode, ['increase', 'decrease'], true)) {
            json_error('İşlem türünü seçin: zam ya da indirim.');
        }
        if ($category !== 'all' && !in_array($category, MENU_CATEGORIES, true)) {
            json_error('Lütfen listeden bir kapsam seçin.');
        }
        if (!isset(BULK_ROUNDING[$rounding])) {
            json_error('Lütfen listeden bir yuvarlama seçin.');
        }
        $basis = preg_match('/^\d{1,3}(\.\d{1,2})?$/', $percent) ? (int) round((float) $percent * 100) : 0;
        $limit = $mode === 'increase' ? 500 : 90;
        if ($basis < 1 || $basis > $limit * 100) {
            json_error(($mode === 'increase' ? 'Zam' : 'İndirim') . ' oranı 0,01 ile ' . $limit . ' arasında olmalı, en fazla iki ondalık yazın.');
        }

        $label   = '%' . str_replace('.', ',', (string) ($basis / 100)) . ($mode === 'increase' ? ' zam' : ' indirim');
        $summary = ($category === 'all' ? 'Tüm ürünlere ' : $category . ' ürünlerine ') . $label;
        $before  = $_SESSION['last_bulk_price_backup'] ?? null;

        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare('SELECT id, name, price FROM menu_items' . ($category === 'all' ? '' : ' WHERE category = :c') . ' ORDER BY id FOR UPDATE');
            $st->execute($category === 'all' ? [] : ['c' => $category]);
            $old = $new = [];
            foreach ($st->fetchAll() as $m) {
                $was = (int) round((float) $m['price'] * 100);
                $now = bulk_price($was, $mode === 'increase' ? $basis : -$basis, BULK_ROUNDING[$rounding]);
                if ($now > BULK_MAX_PRICE) {
                    json_error($m['name'] . ' için yeni fiyat çok yüksek çıkıyor. Oranı düşürün.');
                }
                if ($now !== $was) {
                    $old[(int) $m['id']] = $m['price'];
                    $new[(int) $m['id']] = number_format($now / 100, 2, '.', '');
                }
            }
            if (!$new) {
                json_error('Bu seçimle hiçbir ürünün fiyatı değişmiyor. Oranı ya da yuvarlamayı değiştirin.');
            }
            $_SESSION['last_bulk_price_backup'] = [
                'time'     => date('d.m.Y H:i'),
                'mode'     => $mode,
                'percent'  => $basis / 100,
                'category' => $category,
                'rounding' => $rounding,
                'count'    => count($new),
                'summary'  => $summary,
                'prices'   => $old,
            ];
            $st = $pdo->prepare('UPDATE menu_items SET price = :p WHERE id = :id');
            foreach ($new as $itemId => $price) {
                $st->execute(['p' => $price, 'id' => $itemId]);
            }
            $pdo->commit();
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $_SESSION['last_bulk_price_backup'] = $before; // hiçbir şey değişmedi, önceki yedek geçerli kalır
            throw $ex;
        }
        json_response([
            'success' => true,
            'updated' => count($new),
            'undo'    => bulk_undo_info(),
            'message' => $summary . ' uygulandı, ' . count($new) . ' ürünün fiyatı güncellendi.',
        ]);

    case 'bulk_price_undo':
        $backup = bulk_undo_info() ? $_SESSION['last_bulk_price_backup'] : null;
        if ($backup === null) {
            json_error('Geri alınacak bir toplu fiyat işlemi yok.', 409);
        }
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare('UPDATE menu_items SET price = :p WHERE id = :id');
            foreach ($backup['prices'] as $itemId => $price) {
                $st->execute(['p' => $price, 'id' => $itemId]);
            }
            $pdo->commit();
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex; // yedek durur, yeniden denenebilir
        }
        unset($_SESSION['last_bulk_price_backup']);
        json_response(['success' => true, 'restored' => count($backup['prices']), 'message' => 'Toplu işlem geri alındı, ' . count($backup['prices']) . ' ürün eski fiyatına döndü.']);

    default:
        json_error('Bilinmeyen işlem.', 400);
}
