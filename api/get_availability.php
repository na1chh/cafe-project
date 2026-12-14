<?php
/**
 * GET: Salonun herkese açık canlı durumu.
 * Her masa için available | reserved (kalan dakikayla) | occupied; giriş yapmış
 * misafir için kendi rezervasyonu ve varsa gelmeme sınırının kalan süresi.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
api_boot();
expire_reservations();

$user   = current_user();
$tables = live_tables();
$counts = ['available' => 0, 'reserved' => 0, 'occupied' => 0];
foreach ($tables as $t) {
    $counts[$t['status']]++;
}
$percent = $tables ? (int) round(($counts['reserved'] + $counts['occupied']) * 100 / count($tables)) : 0;
$mine    = $user ? active_reservation((int) $user['id']) : null;

json_response([
    'success' => true,
    'light'   => light_for(now_minutes()),
    'percent' => $percent,
    'counts'  => $counts,
    'mood'    => $percent < 25 ? 'Sakin, odaklanmaya uygun' : ($percent < 60 ? 'Tatlı bir hareket var' : 'Salon kalabalık'),
    'mine'    => $mine ? ['table_id' => (int) $mine['table_id'], 'code' => $mine['table_code'], 'minutes' => minutes_left($mine['seconds_left'])] : null,
    'blocked' => $user ? no_show_block((int) $user['id']) : 0,
    'tables'  => $tables,
]);
