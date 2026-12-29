<?php
/**
 * Kazanç Defteri hesapları. Yalnızca okur; sipariş, masa ve rezervasyon akışına dokunmaz.
 *
 * Kazanç kuralı: yalnızca hesabı kapatılmış (status = 'closed') fişler cirodur. Açık fişler
 * (received, preparing, served) ciroya girmez, "Masalarda bekleyen açık tutar" olarak ayrı gösterilir.
 * Tarih olarak hesabın kapandığı an kullanılır (PAID_AT, includes/auth.php): dün verilip bugün kapanan fiş bugüne yazılır.
 * Saat dilimi config/db.php'de ayarlıdır: PHP Europe/Istanbul, MySQL oturumu +03:00.
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

const LEDGER_PERIODS = ['daily' => 'Günlük', 'weekly' => 'Haftalık', 'monthly' => 'Aylık', 'yearly' => 'Yıllık'];
const LEDGER_MONTHS  = ['Oca', 'Şub', 'Mar', 'Nis', 'May', 'Haz', 'Tem', 'Ağu', 'Eyl', 'Eki', 'Kas', 'Ara'];
const LEDGER_DAYS    = ['Pzt', 'Sal', 'Çar', 'Per', 'Cum', 'Cmt', 'Paz'];

/** YYYY-MM-DD biçimindeki geçerli bir tarih; değilse bugün. */
function ledger_date($value): DateTimeImmutable
{
    $today = new DateTimeImmutable('today');
    if (!is_string($value) || !preg_match('/^(20\d\d)-(\d\d)-(\d\d)$/', $value, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
        return $today;
    }
    return new DateTimeImmutable($value);
}

/** Dönemin [başlangıç, bitiş) aralığı ve başlığı. Haftalık döküm, seçilen günle biten son 7 gündür. */
function ledger_range(string $period, DateTimeImmutable $day): array
{
    $label = static fn(DateTimeImmutable $d): string => (int) $d->format('j') . ' ' . LEDGER_MONTHS[(int) $d->format('n') - 1] . ' ' . $d->format('Y');
    switch ($period) {
        case 'weekly':
            $from = $day->modify('-6 days');
            return [$from, $day->modify('+1 day'), $label($from) . ' – ' . $label($day)];
        case 'monthly':
            $from = $day->modify('first day of this month');
            return [$from, $from->modify('+1 month'), LEDGER_MONTHS[(int) $from->format('n') - 1] . ' ' . $from->format('Y')];
        case 'yearly':
            $from = $day->setDate((int) $day->format('Y'), 1, 1);
            return [$from, $from->modify('+1 year'), $from->format('Y') . ' yılı'];
        default:
            return [$day, $day->modify('+1 day'), $label($day)];
    }
}

function ledger_query(string $sql, DateTimeImmutable $from, DateTimeImmutable $to): array
{
    $st = db()->prepare($sql);
    $st->execute(['a' => $from->format('Y-m-d 00:00:00'), 'b' => $to->format('Y-m-d 00:00:00')]);
    return $st->fetchAll();
}

/** Aralıktaki ciro, fiş adedi ve ortalama adisyon. */
function ledger_total(DateTimeImmutable $from, DateTimeImmutable $to): array
{
    $row = ledger_query(
        "SELECT COUNT(*) AS n, COALESCE(SUM(total_amount), 0) AS total FROM table_orders
          WHERE status = 'closed' AND " . PAID_AT . ' >= :a AND ' . PAID_AT . ' < :b',
        $from,
        $to
    )[0];
    $n = (int) $row['n'];
    return ['total' => (float) $row['total'], 'count' => $n, 'average' => $n ? round((float) $row['total'] / $n, 2) : 0.0];
}

/** Bugün, bu hafta (Pzt–Paz), bu ay, bu yıl ve açık fişler. */
function ledger_summary(): array
{
    $today    = new DateTimeImmutable('today');
    $tomorrow = $today->modify('+1 day');
    $monday   = $today->modify('monday this week');
    $month    = $today->modify('first day of this month');
    $year     = $today->setDate((int) $today->format('Y'), 1, 1);

    $now       = ledger_total($today, $tomorrow);
    $yesterday = ledger_total($today->modify('-1 day'), $today);
    $now['change'] = $yesterday['total'] > 0 ? (int) round(($now['total'] - $yesterday['total']) / $yesterday['total'] * 100) : null;

    $open = db()->query(
        "SELECT COUNT(DISTINCT table_id) AS tables, COUNT(*) AS n, COALESCE(SUM(total_amount), 0) AS total
           FROM table_orders WHERE status <> 'closed'"
    )->fetch();

    return [
        'today' => $now,
        'week'  => ledger_total($monday, $monday->modify('+7 days')),
        'month' => ledger_total($month, $month->modify('+1 month')),
        'year'  => ledger_total($year, $year->modify('+1 year')),
        'open'  => ['total' => (float) $open['total'], 'tables' => (int) $open['tables'], 'count' => (int) $open['n']],
    ];
}

/** Grafik sütunları: satış olmayan saat, gün ve aylar sıfır olarak sırada kalır. */
function ledger_series(string $period, DateTimeImmutable $from, DateTimeImmutable $to): array
{
    $key = ['daily' => 'HOUR', 'weekly' => 'DATE', 'monthly' => 'DAY', 'yearly' => 'MONTH'][$period] . '(' . PAID_AT . ')';
    $found = [];
    foreach (ledger_query(
        "SELECT $key AS k, COUNT(*) AS n, SUM(total_amount) AS total FROM table_orders
          WHERE status = 'closed' AND " . PAID_AT . ' >= :a AND ' . PAID_AT . ' < :b GROUP BY k',
        $from,
        $to
    ) as $r) {
        $found[(string) $r['k']] = ['total' => (float) $r['total'], 'count' => (int) $r['n']];
    }

    $slots = [];
    if ($period === 'daily') {
        // Çalışma saatleri 08–23; bu saatlerin dışında bir satış varsa o saat de eklenir (toplam tutsun)
        $hours = array_unique(array_merge(range(8, 23), array_map('intval', array_keys($found))));
        sort($hours);
        foreach ($hours as $h) {
            $slots[(string) $h] = sprintf('%02d:00', $h);
        }
    } elseif ($period === 'weekly') {
        for ($d = $from; $d < $to; $d = $d->modify('+1 day')) {
            $slots[$d->format('Y-m-d')] = LEDGER_DAYS[(int) $d->format('N') - 1] . ' ' . (int) $d->format('j') . ' ' . LEDGER_MONTHS[(int) $d->format('n') - 1];
        }
    } elseif ($period === 'monthly') {
        for ($i = 1; $i <= (int) $from->format('t'); $i++) {
            $slots[(string) $i] = (string) $i;
        }
    } else {
        foreach (LEDGER_MONTHS as $i => $name) {
            $slots[(string) ($i + 1)] = $name;
        }
    }

    $out = [];
    foreach ($slots as $k => $label) {
        $out[] = ['label' => $label] + ($found[(string) $k] ?? ['total' => 0.0, 'count' => 0]);
    }
    return $out;
}

/** En çok kazandıran 5 ürün. */
function ledger_top_items(DateTimeImmutable $from, DateTimeImmutable $to): array
{
    return array_map(static fn($r) => ['name' => $r['name'], 'quantity' => (int) $r['quantity'], 'total' => (float) $r['total']], ledger_query(
        "SELECT m.name, SUM(i.quantity) AS quantity, SUM(i.quantity * i.unit_price) AS total
           FROM table_orders o
           JOIN table_order_items i ON i.table_order_id = o.id
           JOIN menu_items m ON m.id = i.menu_item_id
          WHERE o.status = 'closed' AND " . PAID_AT . ' >= :a AND ' . PAID_AT . " < :b
          GROUP BY m.id, m.name
          ORDER BY total DESC, quantity DESC, m.name
          LIMIT 5",
        $from,
        $to
    ));
}

/** Kazancın menü kategorilerine dağılımı. */
function ledger_categories(DateTimeImmutable $from, DateTimeImmutable $to): array
{
    return array_map(static fn($r) => ['name' => $r['category'], 'total' => (float) $r['total']], ledger_query(
        "SELECT m.category, SUM(i.quantity * i.unit_price) AS total
           FROM table_orders o
           JOIN table_order_items i ON i.table_order_id = o.id
           JOIN menu_items m ON m.id = i.menu_item_id
          WHERE o.status = 'closed' AND " . PAID_AT . ' >= :a AND ' . PAID_AT . " < :b
          GROUP BY m.category
         HAVING total > 0
          ORDER BY total DESC",
        $from,
        $to
    ));
}

/** Kapanmış fişler, en yeni başta; kalemleri tek satırda özetlenir. $limit 0 ise hepsi. */
function ledger_orders(DateTimeImmutable $from, DateTimeImmutable $to, int $limit = 0): array
{
    $orders = [];
    foreach (ledger_query(
        "SELECT o.id, " . PAID_AT . " AS paid_at, o.total_amount, t.table_code
           FROM table_orders o JOIN cafe_tables t ON t.id = o.table_id
          WHERE o.status = 'closed' AND " . PAID_AT . ' >= :a AND ' . PAID_AT . " < :b
          ORDER BY paid_at DESC, o.id DESC" . ($limit > 0 ? ' LIMIT ' . $limit : ''),
        $from,
        $to
    ) as $r) {
        $orders[(int) $r['id']] = [
            'id'    => (int) $r['id'],
            'date'  => date('d.m.Y', strtotime($r['paid_at'])),
            'time'  => date('H:i', strtotime($r['paid_at'])),
            'table' => $r['table_code'],
            'total' => (float) $r['total_amount'],
            'items' => [],
        ];
    }
    foreach (array_chunk(array_keys($orders), 500) as $ids) {
        $st = db()->prepare(
            'SELECT i.table_order_id, i.quantity, i.variant, m.name
               FROM table_order_items i JOIN menu_items m ON m.id = i.menu_item_id
              WHERE i.table_order_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY i.id'
        );
        $st->execute($ids);
        foreach ($st->fetchAll() as $r) {
            $orders[(int) $r['table_order_id']]['items'][] = (int) $r['quantity'] . ' × ' . line_name($r);
        }
    }
    return array_values(array_map(static function ($o) {
        $o['items'] = implode(', ', $o['items']);
        return $o;
    }, $orders));
}

/** Sayfanın tek veri paketi: özet kartları ve seçili dönemin ayrıntıları. */
function ledger_report(string $period, DateTimeImmutable $day): array
{
    [$from, $to, $title] = ledger_range($period, $day);
    return [
        'success'    => true,
        'period'     => $period,
        'date'       => $day->format('Y-m-d'),
        'title'      => $title,
        'summary'    => ledger_summary(),
        'selected'   => ledger_total($from, $to),
        'series'     => ledger_series($period, $from, $to),
        'top'        => ledger_top_items($from, $to),
        'categories' => ledger_categories($from, $to),
        'recent'     => ledger_orders($from, $to, 10),
    ];
}

/** Excel'in Türkçe ayarında doğru açılan CSV: UTF-8 BOM, noktalı virgül, virgüllü ondalık. */
function ledger_csv(string $period, DateTimeImmutable $day): void
{
    [$from, $to] = ledger_range($period, $day);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="kazanc-' . $period . '-' . $day->format('Y-m-d') . '.csv"');
    header('Cache-Control: no-store');

    // = + - @ ile başlayan hücre Excel'de formül sayılmasın
    $safe  = static fn(string $v): string => preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;
    $money = static fn(float $v): string => number_format($v, 2, ',', '');
    $out = fopen('php://output', 'w');
    $put = static function (array $row) use ($out): void {
        fputcsv($out, $row, ';', '"', '');
    };

    fwrite($out, "\xEF\xBB\xBF");
    $put(['Tarih', 'Saat', 'Adisyon No', 'Masa', 'Ürünler', 'Tutar (TL)']);
    $sum = 0.0;
    foreach (array_reverse(ledger_orders($from, $to)) as $o) {
        $sum += $o['total'];
        $put([$o['date'], $o['time'], $o['id'], $safe($o['table']), $safe($o['items']), $money($o['total'])]);
    }
    $put(['Toplam', '', '', '', '', $money($sum)]);
    fclose($out);
    exit;
}
