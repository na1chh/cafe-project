<?php
/**
 * Oturum, yetki, aktif masa oturumu ve sayfalarla API'lerin paylaştığı iş kuralları.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

const HOLD_OPTIONS        = [15, 20, 30];  // Masa en fazla 30 dakika önceden ayırtılır
const LATE_CANCEL_MINUTES = 10;            // Bundan sonra yapılan iptal, gelmeme gibi sayılır
const NO_SHOW_LIMIT       = 2;             // Pencere içinde en fazla bu kadar gelmeme
const NO_SHOW_WINDOW      = 120;           // Dakika
const MAX_QTY           = 10;
const MAX_OPEN_ORDERS   = 5;             // Aynı ziyaretçinin Fare'de bekleyebilecek sipariş sayısı
const STAMPS_FOR_FREE   = 6;

const DRINK_CATEGORIES  = ['İmza & Klasik Kahveler', 'Demleme & Soğuk Kahve', 'Sıcak & Bitkisel Seçkiler'];
const MENU_CATEGORIES   = ['İmza & Klasik Kahveler', 'Demleme & Soğuk Kahve', 'Sıcak & Bitkisel Seçkiler', 'Fırından Tatlılar & Eşlikçiler'];
const TABLE_ZONES       = ['Pencere Kenarı', 'Orta Halka', 'Salon Köşesi'];
const TABLE_SHAPES      = ['round' => 'Yuvarlak', 'square' => 'Kare', 'booth' => 'Loca', 'bar' => 'Bar'];
const RES_STATUS        = ['reserved' => 'Rezerve, geliyor', 'seated' => 'Masada oturuyor', 'completed' => 'Tamamlandı', 'cancelled' => 'İptal edildi', 'expired' => 'Gelinmedi'];
const ORDER_STATUS      = ['received' => 'Sipariş alındı', 'preparing' => 'Siparişiniz Hazırlanıyor', 'served' => 'Masanıza servis edildi', 'closed' => 'Hesap kapatıldı'];
/**
 * Fişin kazanca yazıldığı an. Hesap kapanınca bill_requested_at kapanış saatini alır (api/admin_order_action.php);
 * bu kural gelmeden önce kapanmış fişlerde boştur, onlarda sipariş saati kullanılır.
 */
const PAID_AT           = 'COALESCE(bill_requested_at, created_at)';
const ROAST_LABELS      = ['soft' => 'Açık kavrum', 'balanced' => 'Orta kavrum', 'strong' => 'Koyu kavrum'];

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('ATELIERSESS');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

/* ---------------------------------------------------------------------
 * Genel yardımcılar
 * ------------------------------------------------------------------- */

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** <script> içine güvenle gömülebilen JSON. */
function js_json($value): string
{
    return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
}

/** Projenin kök yolu; alt klasöre de doğrudan public_html'e de kurulsa doğru çalışır. */
function base_url(string $path = ''): string
{
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    $dir = preg_replace('~/(admin|api)$~', '', rtrim($dir, '/'));
    return $dir . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    $file = __DIR__ . '/../' . $path;
    return base_url($path) . '?v=' . (is_file($file) ? filemtime($file) : '1');
}

/**
 * assets/images/cafe/ altındaki bir görseli arar (ör. 'hero-illustration' + ['png','webp']).
 * Bulursa sürüm parametreli adresi, bulamazsa null döndürür; sayfalar null'da SVG yedeğini çizer.
 */
function cafe_image(string $name, array $exts = ['png', 'webp', 'jpg', 'jpeg', 'gif']): ?string
{
    foreach ($exts as $ext) {
        $rel = 'assets/images/cafe/' . $name . '.' . $ext;
        if (is_file(__DIR__ . '/../' . $rel)) {
            return asset($rel);
        }
    }
    return null;
}

/**
 * Animasyon yuvası: assets/images/cafe/<ad>.(gif|webp|mp4|webm) hareketli, aynı adlı .png
 * ise animasyon kapalıyken gösterilen durağan karedir. Dosya yoksa null döner.
 */
function cafe_media(string $name, ?string $fallback = null, string $prefix = 'media'): ?string
{
    // Önce cafe/, orada yoksa ürün giflerinin durduğu cafe/fareninevi/ klasörüne bakılır.
    if (cafe_image($name, ['gif', 'webp', 'mp4', 'webm', 'png']) === null) {
        $name = 'fareninevi/' . $name;
    }
    $anim = cafe_image($name, ['gif', 'webp', 'mp4', 'webm']);
    $png  = cafe_image($name, ['png']);
    $img  = static fn(string $src, string $class): string => '<img' . ($class !== '' ? ' class="' . $class . '"' : '') . ' src="' . e($src) . '" alt="">';
    if ($anim === null) {
        return $png !== null ? $img($png, '') : null;
    }
    $move = preg_match('~\.(mp4|webm)\?~', $anim)
        ? '<video class="' . $prefix . '__anim" src="' . e($anim) . '" autoplay muted loop playsinline aria-hidden="true"></video>'
        : $img($anim, $prefix . '__anim');
    $still = $png !== null ? $img($png, $prefix . '__still') : ($fallback !== null ? '<span class="' . $prefix . '__still">' . $fallback . '</span>' : '');
    return $move . $still;
}

function redirect_to(string $path): void
{
    header('Location: ' . base_url($path));
    exit;
}

/** Yalnızca bu projedeki sayfalara dönüşe izin verir (açık yönlendirme engeli). */
function safe_redirect_target($target): string
{
    $target = is_string($target) ? $target : '';
    if ($target === 'admin/index.php'
        || preg_match('~^(index|qr_checkin|masa_sec|menu|siparis_durum|kroki|rezervasyon|checkin|musteri_paneli)\.php(\?[A-Za-z0-9=&:,_%\-]*)?(#[A-Za-z0-9_\-]*)?$~', $target)) {
        return $target;
    }
    return '';
}

function json_response(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

/** Açık bir transaction varsa geri alır ve Türkçe hata döndürür. */
function json_error(string $message, int $status = 422, array $extra = []): void
{
    if (db()->inTransaction()) {
        db()->rollBack();
    }
    json_response(['success' => false, 'message' => $message] + $extra, $status);
}

/** API'lerde beklenmeyen hatalar HTML değil, Türkçe JSON olarak dönsün. */
function api_boot(): void
{
    ini_set('display_errors', '0');
    set_exception_handler(function (Throwable $ex): void {
        error_log('Farenin Evi API: ' . $ex->getMessage() . ' @ ' . $ex->getFile() . ':' . $ex->getLine());
        json_error('Beklenmeyen bir sorun oluştu. Lütfen birazdan yeniden deneyin.', 500);
    });
}

/** POST alanını kırpılmış metin olarak okur; dizi gönderilirse boş döner. */
function post_text(string $key): string
{
    $v = $_POST[$key] ?? '';
    return is_string($v) ? trim($v) : '';
}

/* ---------------------------------------------------------------------
 * CSRF
 * ------------------------------------------------------------------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_valid(): bool
{
    $sent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf'] ?? '');
    return is_string($sent) && $sent !== '' && hash_equals(csrf_token(), $sent);
}

/** Yazma yapan API'lerin ortak girişi: yalnızca POST ve geçerli CSRF. */
function require_api_post(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        header('Allow: POST');
        json_error('Bu işlem yalnızca POST ile yapılabilir.', 405);
    }
    if (!csrf_valid()) {
        json_error('Oturum doğrulaması geçersiz. Sayfayı yenileyip tekrar deneyin.', 403);
    }
}

/* ---------------------------------------------------------------------
 * Kullanıcı ve yetki
 * ------------------------------------------------------------------- */

function current_user(bool $refresh = false): ?array
{
    static $user = null;
    static $loaded = false;
    if ($loaded && !$refresh) {
        return $user;
    }
    $loaded = true;
    $user   = null;
    if (!empty($_SESSION['user_id'])) {
        $st = db()->prepare('SELECT id, full_name, email, phone, role, stamps, created_at FROM users WHERE id = :id');
        $st->execute(['id' => $_SESSION['user_id']]);
        $user = $st->fetch() ?: null;
        if ($user === null) {
            unset($_SESSION['user_id']);
        }
    }
    return $user;
}

/** Girişte oturum kimliği yenilenir; misafirken verilen açık siparişler müşteri hesabına bağlanır. */
function login_user(int $userId): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
    unset($_SESSION['csrf']);
    $user = current_user(true);

    $ids = session_order_ids();
    if ($user !== null && $user['role'] === 'customer' && $ids) {
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $st = db()->prepare("UPDATE table_orders SET user_id = ? WHERE user_id IS NULL AND status <> 'closed' AND id IN ($marks)");
        $st->execute(array_merge([$userId], $ids));
    }
}

function require_login(string $returnTo = ''): array
{
    $user = current_user();
    if ($user === null) {
        redirect_to('login.php' . ($returnTo !== '' ? '?redirect=' . rawurlencode($returnTo) : ''));
    }
    return $user;
}

function require_admin(): array
{
    $user = require_login('admin/index.php');
    if ($user['role'] !== 'admin') {
        redirect_to('musteri_paneli.php');
    }
    return $user;
}

function require_api_login(): array
{
    $user = current_user();
    if ($user === null) {
        json_error('Bu işlem için giriş yapmanız gerekiyor.', 401);
    }
    return $user;
}

function require_api_admin(): array
{
    $user = require_api_login();
    if ($user['role'] !== 'admin') {
        json_error('Bu işlem için yönetici yetkisi gerekiyor.', 403);
    }
    return $user;
}

/* ---------------------------------------------------------------------
 * Aktif masa oturumu (giriş yapmadan da sipariş verilip takip edilebilir)
 * ------------------------------------------------------------------- */

function find_table(int $id): ?array
{
    $st = db()->prepare('SELECT * FROM cafe_tables WHERE id = :id');
    $st->execute(['id' => $id]);
    return $st->fetch() ?: null;
}

function set_active_table(int $tableId): void
{
    $_SESSION['active_table'] = $tableId;
}

function clear_active_table(): void
{
    unset($_SESSION['active_table']);
}

function active_table(): ?array
{
    return empty($_SESSION['active_table']) ? null : find_table((int) $_SESSION['active_table']);
}

/**
 * Ziyaretçi bu masada oturuyor mu? Oturma QR ile başlar (api/check_in.php); masada açık
 * fişi ya da "oturuyor" rezervasyonu olan da oturuyor sayılır.
 */
function seated_here(array $table): bool
{
    $id = (int) $table['id'];
    if ((int) ($_SESSION['active_table'] ?? 0) === $id && $table['status'] === 'occupied') {
        return true;
    }
    if (open_table_orders($id)) {
        return true;
    }
    $user = current_user();
    if ($user === null) {
        return false;
    }
    $st = db()->prepare("SELECT COUNT(*) FROM reservations WHERE user_id = :u AND table_id = :t AND status = 'seated'");
    $st->execute(['u' => $user['id'], 't' => $id]);
    return (int) $st->fetchColumn() > 0;
}

function session_order_ids(): array
{
    return array_map('intval', $_SESSION['orders'] ?? []);
}

function remember_order(int $orderId): void
{
    $_SESSION['orders'] = array_slice(array_merge(session_order_ids(), [$orderId]), -20);
}

/** Ziyaretçinin görebileceği siparişler: bu tarayıcıdan verilenler + hesabına ait olanlar. */
function can_view_order(int $orderId): bool
{
    if (in_array($orderId, session_order_ids(), true)) {
        return true;
    }
    $user = current_user();
    if ($user === null) {
        return false;
    }
    $st = db()->prepare('SELECT COUNT(*) FROM table_orders WHERE id = :id AND user_id = :uid');
    $st->execute(['id' => $orderId, 'uid' => $user['id']]);
    return (int) $st->fetchColumn() === 1;
}

/** Ziyaretçinin kapanmamış siparişleri, en yeni başta. */
function open_order_ids(): array
{
    $ids    = session_order_ids() ?: [0];
    $user   = current_user();
    $marks  = implode(',', array_fill(0, count($ids), '?'));
    $st = db()->prepare("SELECT id FROM table_orders WHERE status <> 'closed' AND (id IN ($marks) OR user_id = ?) ORDER BY id DESC");
    $st->execute(array_merge($ids, [$user ? (int) $user['id'] : 0]));
    return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
}

/** Siparişleri kalemleriyle birlikte, arayüzün beklediği biçimde getirir. */
function orders_payload(array $ids): array
{
    if (!$ids) {
        return [];
    }
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $st = db()->prepare(
        "SELECT o.*, t.table_code, t.table_name, t.zone
           FROM table_orders o JOIN cafe_tables t ON t.id = o.table_id
          WHERE o.id IN ($marks) ORDER BY o.id DESC"
    );
    $st->execute(array_values($ids));
    $orders = [];
    foreach ($st->fetchAll() as $o) {
        $created = strtotime($o['created_at']);
        $orders[(int) $o['id']] = [
            'id'            => (int) $o['id'],
            'table_id'      => (int) $o['table_id'],
            'table_code'    => $o['table_code'],
            'table_name'    => $o['table_name'],
            'zone'          => $o['zone'],
            'user_id'       => $o['user_id'] === null ? null : (int) $o['user_id'],
            'customer_name' => $o['customer_name'],
            'note'          => (string) $o['order_note'],
            'total'         => (float) $o['total_amount'],
            'status'        => $o['status'],
            'status_label'  => ORDER_STATUS[$o['status']],
            'preorder'      => $o['reservation_id'] !== null,
            'bill'          => $o['bill_requested_at'] !== null,
            'time'          => date('H:i', $created),
            'date_label'    => tr_date($o['created_at']),
            'minutes'       => max(0, intdiv(time() - $created, 60)),
            'items'         => [],
        ];
    }
    $st = db()->prepare(
        "SELECT i.table_order_id, i.quantity, i.unit_price, i.variant, m.name
           FROM table_order_items i JOIN menu_items m ON m.id = i.menu_item_id
          WHERE i.table_order_id IN ($marks) ORDER BY i.id"
    );
    $st->execute(array_values($ids));
    foreach ($st->fetchAll() as $r) {
        $orders[(int) $r['table_order_id']]['items'][] = [
            'name'       => line_name($r),
            'quantity'   => (int) $r['quantity'],
            'unit_price' => (float) $r['unit_price'],
        ];
    }
    return array_values($orders);
}

/* ---------------------------------------------------------------------
 * Tarih, saat ve para
 * ------------------------------------------------------------------- */

function to_minutes(string $time): int
{
    [$h, $m] = array_map('intval', explode(':', $time));
    return $h * 60 + $m;
}

function now_minutes(): int
{
    return to_minutes(date('H:i'));
}

function tr_date(string $date): string
{
    $aylar  = ['', 'Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
    $gunler = ['Pazar', 'Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi'];
    $t = strtotime($date);
    return date('j', $t) . ' ' . $aylar[(int) date('n', $t)] . ' ' . $gunler[(int) date('w', $t)];
}

function tr_money($amount): string
{
    return number_format((float) $amount, 2, ',', '.') . ' TL';
}

/** Krokideki ışık: sabah, öğleden sonra, akşam. */
function light_for(int $minutes): string
{
    return $minutes < 720 ? 'morning' : ($minutes < 1050 ? 'afternoon' : 'evening');
}

/* ---------------------------------------------------------------------
 * Canlı masa durumu ve masa ayırtma
 *
 * Masanın üç durumu vardır: available, reserved, occupied.
 * Kilit sırası her işlemde aynıdır: masa -> kullanıcı -> rezervasyon.
 * Süreler MySQL saatiyle (NOW) hesaplanır.
 * ------------------------------------------------------------------- */

/** Masayı transaction boyunca kilitler; aynı masaya eşzamanlı iki kayıt yazılamaz. */
function lock_table(int $tableId): ?array
{
    $st = db()->prepare('SELECT * FROM cafe_tables WHERE id = :id FOR UPDATE');
    $st->execute(['id' => $tableId]);
    return $st->fetch() ?: null;
}

function set_table_status(int $tableId, string $status): void
{
    $st = db()->prepare('UPDATE cafe_tables SET status = :s WHERE id = :id');
    $st->execute(['s' => $status, 'id' => $tableId]);
}

/**
 * Süresi dolan rezervasyonları expired yapar ve masalarını açar.
 * Her doluluk okumasından ve yazmasından önce, transaction dışında çağrılır.
 */
function expire_reservations(): void
{
    $pdo = db();
    $due = $pdo->query("SELECT id, table_id FROM reservations WHERE status = 'reserved' AND expires_at <= NOW()")->fetchAll();
    foreach ($due as $r) {
        $pdo->beginTransaction();
        lock_table((int) $r['table_id']);
        $st = $pdo->prepare("UPDATE reservations SET status = 'expired' WHERE id = :id AND status = 'reserved' AND expires_at <= NOW()");
        $st->execute(['id' => $r['id']]);
        if ($st->rowCount() === 1) {
            $st = $pdo->prepare("UPDATE cafe_tables SET status = 'available' WHERE id = :id AND status = 'reserved'");
            $st->execute(['id' => $r['table_id']]);
        }
        $pdo->commit();
    }
}

/** Kullanıcının süresi dolmamış rezervasyonu (aynı anda en fazla bir tane olabilir). */
function active_reservation(int $userId): ?array
{
    $st = db()->prepare(
        "SELECT r.*, t.table_code, t.table_name, t.zone, TIMESTAMPDIFF(SECOND, NOW(), r.expires_at) AS seconds_left,
                TIMESTAMPDIFF(SECOND, r.created_at, NOW()) AS age_seconds
           FROM reservations r JOIN cafe_tables t ON t.id = r.table_id
          WHERE r.user_id = :u AND r.status = 'reserved' AND r.expires_at > NOW()
          ORDER BY r.id DESC LIMIT 1"
    );
    $st->execute(['u' => $userId]);
    return $st->fetch() ?: null;
}

/** Masayı bekleyen, süresi dolmamış rezervasyon. */
function table_reservation(int $tableId): ?array
{
    $st = db()->prepare(
        "SELECT r.*, u.full_name, TIMESTAMPDIFF(SECOND, NOW(), r.expires_at) AS seconds_left
           FROM reservations r JOIN users u ON u.id = r.user_id
          WHERE r.table_id = :t AND r.status = 'reserved' AND r.expires_at > NOW()
          ORDER BY r.id DESC LIMIT 1"
    );
    $st->execute(['t' => $tableId]);
    return $st->fetch() ?: null;
}

function minutes_left($seconds): int
{
    return max(1, (int) ceil((int) $seconds / 60));
}

/**
 * Gelmeme sınırı: son 2 saatte 2 kez gelmeyen (ya da geç iptal eden) kullanıcı
 * yeni masa ayırtamaz. Beklemesi gereken dakikayı, engel yoksa 0 döndürür.
 */
function no_show_block(int $userId): int
{
    $st = db()->prepare(
        "SELECT TIMESTAMPDIFF(SECOND, NOW(), created_at + INTERVAL " . NO_SHOW_WINDOW . " MINUTE)
           FROM reservations
          WHERE user_id = :u AND (status = 'expired' OR is_late_cancel = 1)
            AND created_at >= NOW() - INTERVAL " . NO_SHOW_WINDOW . " MINUTE
          ORDER BY created_at DESC LIMIT 1 OFFSET " . (NO_SHOW_LIMIT - 1)
    );
    $st->execute(['u' => $userId]);
    $seconds = $st->fetchColumn();
    return $seconds === false ? 0 : minutes_left($seconds);
}

function no_show_message(int $minutes): string
{
    return 'Son 2 saat içinde ' . NO_SHOW_LIMIT . ' kez rezervasyon yapıp gelmediğiniz için yeni masa ayıramazsınız. Lütfen ' . $minutes . ' dakika sonra tekrar deneyin. (Geç iptaller de bu sayıya dahildir.)';
}

/** Her masanın herkese açık canlı durumu. Ayırtan kişinin kimliği dışarı verilmez. */
function live_tables(): array
{
    $user = current_user();
    $rows = db()->query(
        "SELECT t.id, t.table_code, t.status, r.user_id, TIMESTAMPDIFF(SECOND, NOW(), r.expires_at) AS seconds_left
           FROM cafe_tables t
           LEFT JOIN reservations r ON r.table_id = t.id AND r.status = 'reserved' AND t.status = 'reserved'
          ORDER BY t.zone, t.table_code"
    )->fetchAll();
    return array_map(static fn($r) => [
        'id'      => (int) $r['id'],
        'code'    => $r['table_code'],
        'status'  => $r['status'],
        'minutes' => $r['status'] === 'reserved' ? minutes_left($r['seconds_left']) : 0,
        'mine'    => $user !== null && $r['user_id'] !== null && (int) $r['user_id'] === (int) $user['id'],
    ], $rows);
}

/** Masadaki oturumu bitirir: oturan kayıt tamamlanır, bekleyen kayıt cezasız iptal olur. */
function release_table(int $tableId): void
{
    $st = db()->prepare("UPDATE reservations SET status = IF(status = 'seated', 'completed', 'cancelled') WHERE table_id = :t AND status IN ('reserved','seated')");
    $st->execute(['t' => $tableId]);
    set_table_status($tableId, 'available');
}

/** Kullanıcı satırını kilitler; aynı kişinin eşzamanlı istekleri sıraya girer. Masa kilidinden sonra alınır. */
function lock_user(int $userId): void
{
    $st = db()->prepare('SELECT id FROM users WHERE id = :id FOR UPDATE');
    $st->execute(['id' => $userId]);
    $st->fetch();
}

/** Kullanıcının bekleyen rezervasyonlarının masaları (kilitsiz okuma). */
function pending_tables(int $userId): array
{
    $st = db()->prepare("SELECT table_id FROM reservations WHERE user_id = :u AND status = 'reserved'");
    $st->execute(['u' => $userId]);
    return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
}

/**
 * QR check-in ve masadan sipariş için masayı kilitler. Misafirin başka bir masada
 * rezervasyonu varsa o masa da, hep küçük kimlikten büyüğe olmak üzere kilitlenir;
 * ardından kullanıcı satırı kilitlenir.
 */
function lock_visit(int $tableId, ?int $userId): ?array
{
    for ($try = 1; ; $try++) {
        $ids = array_unique(array_merge([$tableId], $userId ? pending_tables($userId) : []));
        sort($ids);
        db()->beginTransaction();
        $table = null;
        foreach ($ids as $id) {
            $row = lock_table($id);
            if ($id === $tableId) {
                $table = $row;
            }
        }
        if ($userId) {
            lock_user($userId);
            // Beklerken başka bir masa ayırtıldıysa kilitler baştan, doğru sırayla alınır.
            if ($try < 3 && array_diff(pending_tables($userId), $ids)) {
                db()->rollBack();
                continue;
            }
        }
        return $table;
    }
}

/**
 * Misafiri kilitli masaya oturtur. Başkasına ayrılmış masa reddedilir; kendi
 * rezervasyonu seated olur, başka masadaki rezervasyonu cezasız iptal edilir.
 */
function seat_visitor(array $table, ?int $userId): void
{
    $tableId = (int) $table['id'];
    $held    = table_reservation($tableId);
    if ($held && (int) $held['user_id'] !== (int) $userId) {
        json_error(
            $table['table_code'] . ' masası ' . minutes_left($held['seconds_left']) . ' dakika içinde gelecek bir misafirimize ayrıldı. '
            . ($userId ? 'Lütfen krokiden müsait bir masa seçin.' : 'Siz ayırttıysanız giriş yapın; değilse müsait bir masa seçin.'),
            409,
            ['reserved' => true]
        );
    }
    if ($userId) {
        $st = db()->prepare("SELECT id, table_id FROM reservations FORCE INDEX (idx_res_user) WHERE user_id = :u AND status = 'reserved' FOR UPDATE");
        $st->execute(['u' => $userId]);
        foreach ($st->fetchAll() as $r) {
            if ((int) $r['table_id'] === $tableId) {
                seat_reservation((int) $r['id']);
            } else {
                // Önce masa: rezervasyon güncellemesi masa satırına paylaşımlı kilit koyar,
                // sonradan yazma kilidine yükseltmek eşzamanlı isteklerde çakışıyordu.
                $up = db()->prepare("UPDATE cafe_tables SET status = 'available' WHERE id = :id AND status = 'reserved'");
                $up->execute(['id' => $r['table_id']]);
                $up = db()->prepare("UPDATE reservations SET status = 'cancelled' WHERE id = :id");
                $up->execute(['id' => $r['id']]);
            }
        }
    }
    set_table_status($tableId, 'occupied');
}

function seat_reservation(int $reservationId): void
{
    $st = db()->prepare("UPDATE reservations SET status = 'seated', seated_at = NOW() WHERE id = :id AND status = 'reserved'");
    $st->execute(['id' => $reservationId]);
    if ($st->rowCount() === 1) {
        open_preorder($reservationId);
    }
}

/**
 * Ön siparişi masanın adisyonuna "Yeni" sipariş olarak açar. Yalnız seat_reservation() içinden,
 * onun transaction'ında çağrılır; table_orders.reservation_id benzersiz olduğundan ikinci fiş oluşamaz.
 */
function open_preorder(int $reservationId): void
{
    $st = db()->prepare(
        "INSERT INTO table_orders (table_id, user_id, customer_name, order_note, total_amount, status, reservation_id)
         SELECT r.table_id, r.user_id, u.full_name, r.note, SUM(o.quantity * o.unit_price), 'received', r.id
           FROM reservations r
           JOIN users u ON u.id = r.user_id
           JOIN reservation_orders o ON o.reservation_id = r.id
          WHERE r.id = :id
          GROUP BY r.id, r.table_id, r.user_id, u.full_name, r.note"
    );
    $st->execute(['id' => $reservationId]);
    if ($st->rowCount() === 0) {
        return; // ön sipariş yok
    }
    $st2 = db()->prepare(
        'INSERT INTO table_order_items (table_order_id, menu_item_id, quantity, unit_price, variant)
         SELECT :o, menu_item_id, quantity, unit_price, variant FROM reservation_orders WHERE reservation_id = :r ORDER BY id'
    );
    $st2->execute(['o' => (int) db()->lastInsertId(), 'r' => $reservationId]);
}

/** Ziyaretçinin bu masadaki kapanmamış siparişleri, en yeni başta. */
function open_table_orders(int $tableId): array
{
    return array_values(array_filter(orders_payload(open_order_ids()), static fn($o) => $o['table_id'] === $tableId));
}

/** Rezervasyon kimliklerine göre ön sipariş satırları. */
function preorders_for(array $reservationIds): array
{
    if (!$reservationIds) {
        return [];
    }
    $marks = implode(',', array_fill(0, count($reservationIds), '?'));
    $st = db()->prepare(
        "SELECT o.reservation_id, o.quantity, o.unit_price, o.variant, m.name
           FROM reservation_orders o JOIN menu_items m ON m.id = o.menu_item_id
          WHERE o.reservation_id IN ($marks) ORDER BY o.id"
    );
    $st->execute(array_values($reservationIds));
    $out = [];
    foreach ($st->fetchAll() as $r) {
        $out[(int) $r['reservation_id']][] = [
            'name'       => line_name($r),
            'quantity'   => (int) $r['quantity'],
            'unit_price' => (float) $r['unit_price'],
        ];
    }
    return $out;
}

/* ---------------------------------------------------------------------
 * Sipariş kalemleri ve masa durumu
 * ------------------------------------------------------------------- */

/** "A|B|C" biçimindeki çeşit listesini diziye çevirir. */
function item_options(?string $options): array
{
    return array_values(array_filter(array_map('trim', explode('|', (string) $options)), 'strlen'));
}

/** Sipariş kalemi adı; seçilen çeşit varsa yanına yazılır. */
function line_name(array $row): string
{
    return $row['name'] . (($row['variant'] ?? '') !== '' ? ' · ' . $row['variant'] : '');
}

/**
 * {"urunId": adet} ya da {"urunId:çeşit": adet} JSON'unu doğrular; ad ve fiyatı her zaman veritabanından alır.
 * MAX_QTY ürün başınadır (çeşitler birlikte sayılır).
 * Dönen satırlar: id, name, category, price, quantity, variant
 */
function read_order_items(string $json): array
{
    $raw = json_decode($json === '' ? '{}' : $json, true);
    if (!is_array($raw)) {
        json_error('Sipariş bilgisi okunamadı. Sayfayı yenileyip tekrar deneyin.');
    }
    $wanted = [];
    $perItem = [];
    foreach ($raw as $key => $qty) {
        [$id, $variant] = array_pad(explode(':', (string) $key, 2), 2, null);
        $id = (int) $id;
        if (is_int($qty) && $id > 0) {
            $perItem[$id] = ($perItem[$id] ?? 0) + $qty;
        }
        if (!is_int($qty) || $qty < 1 || $id < 1 || $perItem[$id] > MAX_QTY) {
            json_error('Bir üründen en fazla ' . MAX_QTY . ' adet ekleyebilirsiniz.');
        }
        $wanted[] = [$id, $variant, $qty];
    }
    if (!$wanted) {
        return [];
    }
    $marks = implode(',', array_fill(0, count($perItem), '?'));
    $st = db()->prepare("SELECT id, name, category, price, options FROM menu_items WHERE is_available = 1 AND id IN ($marks)");
    $st->execute(array_keys($perItem));
    $menu = [];
    foreach ($st->fetchAll() as $m) {
        $menu[(int) $m['id']] = $m;
    }
    if (count($menu) !== count($perItem)) {
        json_error('Siparişinizdeki bir ürün az önce tükendi. Sayfayı yenileyip tekrar deneyin.', 409);
    }
    $items = [];
    foreach ($wanted as [$id, $variant, $qty]) {
        $m = $menu[$id];
        $options = item_options($m['options']);
        if ($options ? !in_array($variant, $options, true) : $variant !== null) {
            json_error($m['name'] . ' için çeşit seçimi güncel değil. Sayfayı yenileyip yeniden ekleyin.', 409);
        }
        unset($m['options']);
        $items[] = $m + ['quantity' => $qty, 'variant' => $variant];
    }
    return $items;
}

function items_total(array $items): float
{
    return array_sum(array_map(static fn($i) => (float) $i['price'] * $i['quantity'], $items));
}

/** Masada kapanmamış sipariş sayısı. */
function open_order_count(int $tableId): int
{
    $st = db()->prepare("SELECT COUNT(*) FROM table_orders WHERE table_id = :t AND status <> 'closed'");
    $st->execute(['t' => $tableId]);
    return (int) $st->fetchColumn();
}

/* ---------------------------------------------------------------------
 * Mesajlar
 * ------------------------------------------------------------------- */

function message_thread(int $userId): array
{
    $st = db()->prepare('SELECT * FROM messages WHERE user_id = :u ORDER BY id');
    $st->execute(['u' => $userId]);
    return array_map(static fn($m) => [
        'id'      => (int) $m['id'],
        'from'    => $m['sender_role'],
        'subject' => $m['subject'],
        'text'    => $m['message_text'],
        'is_read' => (int) $m['is_read'],
        'when'    => tr_date($m['created_at']) . ', ' . date('H:i', strtotime($m['created_at'])),
    ], $st->fetchAll());
}

/** Karşı taraftan gelen mesajları okundu işaretler. */
function mark_thread_read(int $userId, string $senderRole): void
{
    $st = db()->prepare('UPDATE messages SET is_read = 1 WHERE user_id = :u AND sender_role = :r AND is_read = 0');
    $st->execute(['u' => $userId, 'r' => $senderRole]);
}

/** Müşteri: işletmeden gelen okunmamışlar. Yönetici: müşterilerden gelen okunmamışlar. */
function unread_count(array $user): int
{
    if ($user['role'] === 'admin') {
        return (int) db()->query("SELECT COUNT(*) FROM messages WHERE sender_role = 'customer' AND is_read = 0")->fetchColumn();
    }
    $st = db()->prepare("SELECT COUNT(*) FROM messages WHERE user_id = :u AND sender_role = 'admin' AND is_read = 0");
    $st->execute(['u' => $user['id']]);
    return (int) $st->fetchColumn();
}

/** Tadım notlarından tat ailesi çıkarır; tavsiye sihirbazı bunu kullanır. Yeni eklenen ürünlerde de çalışır. */
function flavor_families(string $notes): string
{
    $notes = mb_strtolower($notes, 'UTF-8');
    $map = [
        'fruity' => ['yasemin', 'bergamot', 'şeftali', 'portakal', 'greyfurt', 'üzüm', 'limon', 'kızılcık', 'kayısı', 'elma', 'meyve', 'çiçek', 'narenciye', 'böğürtlen', 'kiraz'],
        'cocoa'  => ['kakao', 'çikolata', 'fındık', 'badem', 'ceviz', 'fıstı'],
        'spice'  => ['karamel', 'vanilya', 'kakule', 'tarçın', 'baharat', 'pekmez', 'bal', 'sedir', 'yanık şeker', 'tonka'],
    ];
    $out = [];
    foreach ($map as $family => $words) {
        foreach ($words as $w) {
            if (mb_strpos($notes, $w) !== false) {
                $out[] = $family;
                break;
            }
        }
    }
    return implode(' ', $out);
}
