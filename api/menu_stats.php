<?php
/**
 * GET: Menü sayfasının canlı sayaçları. Bugün her üründen kaç adet söylendi,
 * haftanın gözdesi olan kahve ve tatlı, tezgâh notunun metni.
 * Müşteri bilgisi içermez; herkese açıktır.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/menu_illustrations.php';
api_boot();

$stats = menu_stats();
json_response([
    'success' => true,
    'today'   => (object) $stats['today'],
    'star'    => array_values(array_filter($stats['star'])),
    'note'    => counter_note_html($stats),
]);
