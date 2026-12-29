<?php
/**
 * Menü fiyat geçmişi: her fiyat değişikliği fiyat_gecmisi tablosuna yazılır.
 * Tablo yoksa ilk kullanımda kendiliğinden oluşur; phpMyAdmin'de işlem gerekmez.
 * Ürün adı kopyalanır, böylece ürün silinse de kayıt okunur kalır.
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

const PRICE_LOG_KINDS = ['toplu' => 'Toplu', 'tekil' => 'Tek ürün', 'geri' => 'Geri alma'];
const PRICE_LOG_PAGE  = 20;

/**
 * Tablo hazır mı? CREATE TABLE açık transaction'ı kapattığı için beginTransaction'dan ÖNCE çağrılır.
 * Oluşturulamazsa false döner; fiyat işlemleri kayıtsız sürer.
 */
function price_log_ready(): bool
{
    static $ready = null;
    if ($ready === null) {
        try {
            db()->exec(
                "CREATE TABLE IF NOT EXISTS `fiyat_gecmisi` (
                    `id`           INT AUTO_INCREMENT PRIMARY KEY,
                    `batch`        CHAR(12)      NOT NULL,
                    `menu_item_id` INT           NOT NULL,
                    `item_name`    VARCHAR(100)  NOT NULL,
                    `old_price`    DECIMAL(10,2) NOT NULL,
                    `new_price`    DECIMAL(10,2) NOT NULL,
                    `kind`         ENUM('toplu','tekil','geri') NOT NULL,
                    `summary`      VARCHAR(200)  NOT NULL DEFAULT '',
                    `admin_name`   VARCHAR(100)  NOT NULL DEFAULT '',
                    `created_at`   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    KEY `idx_batch` (`batch`),
                    KEY `idx_item` (`menu_item_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci"
            );
            $ready = true;
        } catch (PDOException $ex) {
            error_log('Farenin Evi fiyat gecmisi: ' . $ex->getMessage());
            $ready = false;
        }
    }
    return $ready;
}

/** Tek işlemde değişen fiyatları aynı grup koduyla yazar. $changes: [[id, ad, eski, yeni], ...] */
function log_prices(array $changes, string $kind, string $summary, string $admin): void
{
    if (!$changes || !price_log_ready()) {
        return;
    }
    $batch = bin2hex(random_bytes(6));
    $st    = db()->prepare(
        'INSERT INTO fiyat_gecmisi (batch, menu_item_id, item_name, old_price, new_price, kind, summary, admin_name)
         VALUES (:b, :i, :n, :o, :p, :k, :s, :a)'
    );
    foreach ($changes as [$id, $name, $old, $new]) {
        $st->execute(['b' => $batch, 'i' => $id, 'n' => $name, 'o' => $old, 'p' => $new, 'k' => $kind, 's' => mb_substr($summary, 0, 200), 'a' => mb_substr($admin, 0, 100)]);
    }
}

/** Yeniden eskiye işlemler, her biri kendi ürün satırlarıyla. 'more': sonraki sayfa var mı. */
function price_log(int $itemId, string $kind, int $page): array
{
    $where = [];
    $args  = [];
    if ($itemId > 0) {
        $where[]   = 'menu_item_id = :i';
        $args['i'] = $itemId;
    }
    if ($kind !== '') {
        $where[]   = 'kind = :k';
        $args['k'] = $kind;
    }
    $sql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
    $st  = db()->prepare(
        "SELECT batch, MAX(id) AS last_id FROM fiyat_gecmisi$sql GROUP BY batch ORDER BY last_id DESC
         LIMIT " . (PRICE_LOG_PAGE + 1) . ' OFFSET ' . (($page - 1) * PRICE_LOG_PAGE)
    );
    $st->execute($args);
    $batches = $st->fetchAll(PDO::FETCH_COLUMN);
    $more    = count($batches) > PRICE_LOG_PAGE;
    $batches = array_slice($batches, 0, PRICE_LOG_PAGE);
    if (!$batches) {
        return ['events' => [], 'more' => false];
    }

    $marks = implode(',', array_fill(0, count($batches), '?'));
    $st    = db()->prepare("SELECT * FROM fiyat_gecmisi WHERE batch IN ($marks)" . ($itemId > 0 ? ' AND menu_item_id = ?' : '') . ' ORDER BY id');
    $st->execute($itemId > 0 ? array_merge($batches, [$itemId]) : $batches);
    $events = array_fill_keys($batches, []);
    foreach ($st->fetchAll() as $row) {
        $events[$row['batch']][] = $row;
    }
    return ['events' => array_values($events), 'more' => $more];
}

/** Süzgeç listesi: geçmişte yer alan ürünler (silinenler dahil). */
function price_log_items(): array
{
    return db()->query(
        'SELECT h.menu_item_id, COALESCE(MAX(m.name), MAX(h.item_name)) AS name
           FROM fiyat_gecmisi h LEFT JOIN menu_items m ON m.id = h.menu_item_id
          GROUP BY h.menu_item_id ORDER BY name'
    )->fetchAll(PDO::FETCH_KEY_PAIR);
}

/** "+%12,5" ya da "−%10" */
function price_change_label(float $old, float $new): string
{
    if ($old <= 0) {
        return '';
    }
    $pct = round(abs($new - $old) / $old * 100, 1);
    return ($new >= $old ? '+' : '−') . '%' . str_replace('.', ',', (string) $pct);
}
