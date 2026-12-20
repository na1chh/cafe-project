<?php
/**
 * Menü satırlarındaki 48x48 hareketli minyatürler, üzerlerine gelince açılan bilgi kartı
 * ve "bugün kaç kişi söyledi / haftanın gözdesi" canlı istatistikleri.
 * Çizimler satır içi SVG'dir; hareket yalnızca transform ve opacity ile yapılır,
 * body.motion-off altında durur.
 */

declare(strict_types=1);

/** Ürünün hangi minyatürü alacağı: v60 | cold | cup | cake | bake */
// Matcha ve sıcak çikolata fincanı, bitki çayı da buharlı fincanı kullanır.
function mini_kind(array $item): string
{
    $name = mb_strtolower((string) $item['name'], 'UTF-8');
    $has  = static function (string ...$w) use ($name): bool {
        foreach ($w as $x) {
            if (mb_strpos($name, $x) !== false) {
                return true;
            }
        }
        return false;
    };
    if (!in_array($item['category'], DRINK_CATEGORIES, true)) {
        return $has('cheesecake', 'san sebastian', 'tiramisu', 'pasta', 'pankek') ? 'cake' : 'bake';
    }
    if ($item['temp_type'] === 'cold' || $has('cold brew', 'buzlu', 'tonik', 'tonic')) {
        return 'cold';
    }
    if ($has('v60', 'pour', 'chemex', 'filtre', 'aeropress')) {
        return 'v60';
    }
    return 'cup';
}

function mini_svg(string $kind, int $id): string
{
    $ink  = '#1F1C18';
    $open = '<svg class="mini__svg" viewBox="0 0 48 48" width="48" height="48" fill="none" stroke="' . $ink . '" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">';
    $steam = static fn(string $d, string $cls = 'm-steam'): string => '<path class="' . $cls . '" d="' . $d . '" stroke="#8C7A65" stroke-width="1.4"/>';
    $star  = static fn(int $x, int $y, string $cls): string => '<g transform="translate(' . $x . ' ' . $y . ')"><path class="m-star ' . $cls . '" fill="#C98A3C" stroke="none" d="M0-4Q.7-.7 4 0Q.7.7 0 4Q-.7.7-4 0Q-.7-.7 0-4Z"/></g>';

    switch ($kind) {
        case 'v60':
            $body = '<path d="M9 9h30l-9 13H18z" fill="#FBF8F2"/><path d="M9 9h30" stroke="#B84A39" stroke-width="2.2"/><path d="M19 13h10l-4 6h-2z" fill="#5B3A2A" stroke="none"/>'
                . '<path class="m-drip" d="M24 23.500v3" stroke="#5B3A2A" stroke-width="2.4"/>'
                . '<path d="M15 29h18l3.500 14H11.500z" fill="#FBF8F2"/><path d="M13 38h22l1 5H12z" fill="#7A4A30" stroke="none"/>'
                . $steam('M41 14c-2.500-2 2.500-3.500 0-6') . $steam('M44 16c-2-2 2-3 0-5', 'm-steam m-steam--b');
            break;
        case 'cold':
            $body = '<path d="M12 8h24l-3 35H15z" fill="#FBF8F2"/><path d="M13.200 17h21.600l-1.800 26H15z" fill="#8A5636" stroke="none"/>'
                . '<g class="m-ice" fill="#FBF8F2" fill-opacity=".85" stroke-width="1.2"><rect x="16" y="14" width="8" height="8" rx="1.500" transform="rotate(-12 20 18)"/></g>'
                . '<g class="m-ice m-ice--b" fill="#FBF8F2" fill-opacity=".85" stroke-width="1.2"><rect x="25" y="17" width="8" height="8" rx="1.500" transform="rotate(14 29 21)"/></g>'
                . '<g class="m-ice m-ice--c" fill="#FBF8F2" fill-opacity=".85" stroke-width="1.2"><rect x="19" y="24" width="7" height="7" rx="1.500" transform="rotate(8 22 27)"/></g>'
                . '<path d="M12 8h24l-3 35H15z"/><path class="m-drop" d="M39 17c1.600 2.200 2 3.400 0 4.600-2-1.200-1.600-2.400 0-4.600z" fill="#6AA3B8" stroke="#6AA3B8" stroke-width="1"/>'
                . '<path d="M30 3l-4 18" stroke="#B84A39" stroke-width="2.400"/>';
            break;
        case 'cake':
            $cid  = 'mc' . $id;
            $body = '<defs><clipPath id="' . $cid . '"><path d="M6 36h36v-8c0-3.500-2-5-4.500-5h-27C8 23 6 24.500 6 28z"/></clipPath></defs>'
                . '<path d="M6 36h36v-8c0-3.500-2-5-4.500-5h-27C8 23 6 24.500 6 28z" fill="#F7E3B5"/><path d="M6 28c0-3.500 2-5 4.500-5h27c2.500 0 4.500 1.500 4.500 5z" fill="#8A5636"/><path d="M6 28h36" stroke-width="1.2"/>'
                . '<g clip-path="url(#' . $cid . ')"><path class="m-sheen" d="M-6 22h8l-10 16h-8z" fill="#fff" fill-opacity=".7" stroke="none"/></g>'
                . '<path d="M3 40h42"/><path d="M6 36h36"/>' . $star(11, 12, '') . $star(38, 10, 'm-star--b');
            break;
        case 'bake':
            $body = '<g class="m-wobble"><path d="M4 33c0-10 8-16 20-16s20 6 20 16c-3 2.500-6 1.500-9-.500-6.500 3-15.500 3-22 0-3 2-6 3-9 .5z" fill="#D9A25F"/>'
                . '<path d="M17 19c-2 5-2 9-.5 13M24 17.500c-1 5-1 9 0 14M31 19c1.500 4.500 1.500 9 .5 13" stroke-width="1.300"/></g>'
                . '<path d="M3 41h42"/>'
                . $steam('M15 12c-2-2.500 2-3.500 0-6.500', 'm-steam m-aroma') . $steam('M24 11c-2-2.500 2-3.500 0-6.500', 'm-steam m-aroma m-steam--b') . $steam('M33 12c-2-2.500 2-3.500 0-6.500', 'm-steam m-aroma m-steam--c');
            break;
        default: // cup
            $body = $steam('M17 14c-2.500-2.500 2.500-4 0-7') . $steam('M24 14c-2.500-2.500 2.500-4 0-7', 'm-steam m-steam--b') . $steam('M31 14c-2.500-2.500 2.500-4 0-7', 'm-steam m-steam--c')
                . '<path d="M9 19h26v6.500A11.500 11.500 0 0 1 23.500 37h-3A11.500 11.500 0 0 1 9 25.500z" fill="#E7B99E"/><path d="M35 21h2.500a4.500 4.500 0 0 1 0 9H33.500"/>'
                . '<ellipse cx="22" cy="19.500" rx="13" ry="2.600" fill="#5B3A2A"/><path d="M5 42h34"/><path d="M12 37.500 11 42M32 37.500l1 4.500"/>';
    }
    return $open . $body . '</svg>';
}

/** Çeşidi olan ürünlerde küçük seçim düğmeleri; ilki seçili gelir. */
function variant_picker(array $item): string
{
    $options = item_options($item['options'] ?? null);
    if (!$options) {
        return '';
    }
    $html = '<fieldset class="variants"><legend class="sr-only">' . e($item['name']) . ' çeşidi</legend>';
    foreach ($options as $k => $option) {
        $html .= '<label><input type="radio" name="variant' . (int) $item['id'] . '" data-variant="' . (int) $item['id'] . '" value="' . e($option) . '"' . ($k ? '' : ' checked') . '><span>' . e($option) . '</span></label>';
    }
    return $html . '</fieldset>';
}

/**
 * Ürünün Fare'nin Evi animasyonu (mp4): addaki anahtar kelimeye göre seçilir. Dosya ya da durağan karesi yoksa null.
 * @return array{video:string, still:string}|null
 */
function product_gif(string $name): ?array
{
    // Sıra önemli: "matcha latte", "latte"den önce gelmeli.
    static $map = [
        'flat white' => 'flatwhite', 'matcha' => 'matcha latte', 'latte' => 'latte', 'cortado' => 'cortado',
        'americano' => 'americano', 'v60' => 'v60fare', 'aeropress' => 'Gemini_Generated_Gif', 'cold brew' => '18saatcoldbrew',
        'sıcak çikolata' => 'sicakcikolata', 'bitki çayı' => 'cayyapanfareler', 'cheesecake' => 'chessecake',
        'kruvasan' => 'kruvasan', 'tiramisu' => 'tiramisu', 'çilekli pasta' => 'cileklipastagif', 'tartı' => 'tarttaucfaregif',
        'pankek' => 'pankek', 'tuzlu kurabiye' => 'biscuits', 'tarçınlı' => 'kurabiyebardaginicinde',
    ];
    $lower = mb_strtolower($name, 'UTF-8');
    foreach ($map as $word => $file) {
        if (mb_strpos($lower, $word) === false) {
            continue;
        }
        $rel  = 'assets/images/cafe/fareninevi/';
        $root = dirname(__DIR__) . '/' . $rel;
        if (!is_file($root . $file . '.mp4') || !is_file($root . 'stills/' . $file . '.jpg')) {
            return null;
        }
        return [
            'video' => $rel . rawurlencode($file) . '.mp4',
            'still' => $rel . 'stills/' . rawurlencode($file) . '.jpg',
        ];
    }
    return null;
}

/** Ürün ikonu + üzerine gelince / dokununca açılan kâğıt bilgi kartı. */
function menu_mini(array $item): string
{
    $dots = ['soft' => 1, 'balanced' => 2, 'strong' => 3][$item['roast_intensity']] ?? 0;
    $roast = '';
    if ($dots) {
        $roast = '<p class="mini__roast"><span aria-hidden="true">' . str_repeat('<i class="on"></i>', $dots) . str_repeat('<i></i>', 3 - $dots) . '</span>' . e(ROAST_LABELS[$item['roast_intensity']] ?? '') . '</p>';
    }
    $card = '<span class="mini__card" role="tooltip">'
        . '<b class="mini__origin">' . e($item['origin_or_tag']) . '</b>' . $roast
        . '<span class="mini__notes">' . e($item['tasting_notes']) . '</span>'
        . '<span class="mini__story">' . e($item['description']) . '</span>'
        . '<span class="mini__pair">' . e($item['pairing_tip']) . '</span></span>';
    $gif = product_gif($item['name']);
    // Dikey çizimler kırpılmaz; kenar boşlukları çizimin kendi kâğıt rengiyle dolar.
    $art = $gif
        ? '<video class="gif" poster="' . e($gif['still']) . '" data-still="' . e($gif['still']) . '" data-video="' . e($gif['video']) . '" width="640" height="360" muted loop playsinline preload="none" aria-hidden="true"></video>'
        : mini_svg(mini_kind($item), (int) $item['id']);
    return '<span class="mini mini--big" tabindex="0" role="button" aria-label="' . e($item['name']) . ': köken, kavrum ve hikâye">'
        . '<span class="mini__frame">' . $art . '</span><i class="mini__hint" aria-hidden="true"></i>' . $card . '</span>';
}

/**
 * Canlı istatistik: bugünkü ve son 7 gündeki adetler (masadan siparişler + ayırtmaya bağlı ön siparişler;
 * iptal edilen ve gelinmeyen kayıtlar sayılmaz).
 * @return array{today: array<int,int>, week: array<int,int>, star: array{coffee:?int, sweet:?int}, top: array{coffee:?string, sweet:?string}}
 */
function menu_stats(): array
{
    $pdo = db();
    $sum = static function (string $since) use ($pdo): array {
        $st = $pdo->prepare(
            "SELECT menu_item_id, SUM(qty) AS n FROM (
                SELECT i.menu_item_id, i.quantity AS qty FROM table_order_items i
                  JOIN table_orders o ON o.id = i.table_order_id WHERE o.created_at >= $since
                UNION ALL
                SELECT r.menu_item_id, r.quantity AS qty FROM reservation_orders r
                  JOIN reservations v ON v.id = r.reservation_id WHERE v.created_at >= $since AND v.status NOT IN ('cancelled','expired')
                   AND NOT EXISTS (SELECT 1 FROM table_orders x2 WHERE x2.reservation_id = v.id)
             ) x GROUP BY menu_item_id"
        );
        $st->execute();
        $out = [];
        foreach ($st->fetchAll() as $row) {
            $out[(int) $row['menu_item_id']] = (int) $row['n'];
        }
        return $out;
    };
    $today = $sum('CURDATE()');
    $week  = $sum('(NOW() - INTERVAL 7 DAY)');

    $items = [];
    foreach ($pdo->query('SELECT id, name, category FROM menu_items WHERE is_available = 1')->fetchAll() as $m) {
        $items[(int) $m['id']] = $m;
    }
    $best = static function (array $counts, bool $coffee) use ($items): ?int {
        $pick = null;
        $max  = 0;
        foreach ($counts as $id => $n) {
            if (!isset($items[$id]) || in_array($items[$id]['category'], DRINK_CATEGORIES, true) !== $coffee) {
                continue;
            }
            if ($n > $max || ($n === $max && $pick !== null && $id < $pick)) {
                $pick = $id;
                $max  = $n;
            }
        }
        return $max >= 1 ? $pick : null;
    };
    $name = static fn(?int $id): ?string => $id !== null ? $items[$id]['name'] : null;

    $star = ['coffee' => $best($week, true), 'sweet' => $best($week, false)];
    $topC = $best($today, true) ?? $star['coffee'];
    $topS = $best($today, false) ?? $star['sweet'];
    return ['today' => $today, 'week' => $week, 'star' => $star, 'top' => ['coffee' => $name($topC), 'sweet' => $name($topS)]];
}

/** Menü üstündeki tek satırlık tezgâh notu; veri yoksa boş döner. */
function counter_note_html(array $stats): string
{
    $c = $stats['top']['coffee'];
    $s = $stats['top']['sweet'];
    if ($c === null && $s === null) {
        return '';
    }
    $txt = 'Bugün tezgâhta ' . ($c !== null ? 'en çok <b>' . e($c) . '</b> demlendi' : 'tatlılar öne çıktı')
        . ($s !== null ? ', yanında <b>' . e($s) . '</b> tercih edildi.' : '.');
    return $txt;
}

/**
 * Büyük menü kartı; menu.php ile rezervasyon.php aynı kartı kullanır.
 * $stepper true ise "+ Ekle" yerine "− adet +" düğmeleri konur (ön sipariş).
 */
function menu_card(array $m, array $stats, bool $stepper = false): string
{
    $id     = (int) $m['id'];
    $out    = (int) $m['is_available'] === 0;
    $kahve  = in_array($m['category'], DRINK_CATEGORIES, true);
    $kind   = $kahve ? 'coffee' : 'sweet';
    $todayN = (int) ($stats['today'][$id] ?? 0);
    $isStar = in_array($id, $stats['star'], true);
    $live   = $todayN ? ($kahve ? 'Bugün ' . $todayN . ' fincan demlendi' : 'Bugün ' . $todayN . ' kişi tercih etti') : '';

    if ($out) {
        $action = '<span class="soldout">Bugün tükendi</span>';
    } elseif ($stepper) {
        $action = '<div class="stepper"><button type="button" data-step="-1" aria-label="' . e($m['name']) . ' azalt">−</button><output>0</output>'
            . '<button type="button" data-step="1" aria-label="' . e($m['name']) . ' artır">+</button></div>';
    } else {
        $action = '<button type="button" class="btn btn--small btn--ghost menu-card__add" data-add="' . $id . '">+ Ekle</button>';
    }

    return '<article class="menu-card' . ($out ? ' is-out' : '') . '" id="urun-' . $id . '" data-id="' . $id . '" data-pick="' . (int) $m['is_barista_pick'] . '" data-kind="' . $kind . '">'
        . '<div class="menu-card__media">' . menu_mini($m) . '<div class="menu-card__stamps">'
        . ((int) $m['is_barista_pick'] === 1 ? '<span class="menu-card__stamp">Fare\'nin Tavsiyesi</span>' : '')
        . '<span class="menu-card__stamp menu-card__stamp--star" data-star="' . $id . '"' . ($isStar ? '' : ' hidden') . '>Haftanın Gözdesi</span>'
        . '</div></div><div class="menu-card__body">'
        . '<h3 class="menu-card__name">' . e($m['name']) . '</h3>'
        . '<p class="menu-card__meta"><span class="menu-card__notes">' . e($m['tasting_notes']) . '</span><em class="menu-card__live" data-live="' . $id . '" data-kind="' . $kind . '"' . ($todayN ? '' : ' hidden') . '>' . $live . '</em></p>'
        . ($out ? '' : variant_picker($m))
        . '<div class="menu-card__row"><span class="menu-card__price price">' . e(tr_money($m['price'])) . '</span>' . $action . '</div>'
        . '</div></article>';
}

/** Menü filtresi düğmeleri (menu.php ve rezervasyon.php). */
function menu_filter_html(): string
{
    $html = '<nav class="menu-filter" aria-label="Menü filtresi"><button type="button" class="chip" data-cat="all" aria-pressed="true">Tümü</button>'
        . '<button type="button" class="chip" data-cat="pick" aria-pressed="false">' . icon('star') . 'Fare\'nin Tavsiyesi</button>';
    foreach (MENU_CATEGORIES as $cat) {
        $html .= '<button type="button" class="chip" data-cat="' . e($cat) . '" aria-pressed="false">' . e($cat) . '</button>';
    }
    return $html . '</nav>';
}
