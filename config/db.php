<?php
/**
 * Veritabanı bağlantısı (PDO).
 *
 * XAMPP'ta hiçbir şey değiştirmeyin: localhost üzerinden açıldığında
 * aşağıdaki YEREL bilgiler kullanılır.
 *
 * Canlı hosting'de yalnızca CANLI dizisini, hosting panelinizin verdiği
 * veritabanı adı / kullanıcı / şifre ile doldurun. Site bir alan adından
 * açıldığında bu bilgiler kendiliğinden devreye girer; başka hiçbir
 * dosyada değişiklik gerekmez.
 */

declare(strict_types=1);

date_default_timezone_set('Europe/Istanbul');

const DB_YEREL = [
    'host' => '127.0.0.1',
    'port' => '3306',
    'name' => 'atelier_cafe_db',
    'user' => 'root',
    'pass' => '',
];

const DB_CANLI = [
    'host' => 'localhost',                  // Çoğu hosting'de localhost olarak kalır
    'port' => '3306',
    'name' => 'hostingkullanici_atelier',   // Örn: cPanel > MySQL Veritabanları
    'user' => 'hostingkullanici_dbuser',
    'pass' => 'veritabani-sifreniz',
];

/** Site bu bilgisayardan ya da yerel ağdan mı açılıyor? */
function is_local_server(): bool
{
    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
    $host = preg_replace('/:\d+$/', '', $host);
    return in_array($host, ['localhost', '127.0.0.1', '[::1]'], true)
        || (bool) preg_match('/^(10\.|192\.168\.|172\.(1[6-9]|2\d|3[01])\.)[\d.]+$/', $host);
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $c = is_local_server() ? DB_YEREL : DB_CANLI;

    try {
        $pdo = new PDO(
            "mysql:host={$c['host']};port={$c['port']};dbname={$c['name']};charset=utf8mb4",
            $c['user'],
            $c['pass'],
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
        $pdo->exec('SET NAMES utf8mb4 COLLATE utf8mb4_turkish_ci');
        $pdo->exec("SET time_zone = '+03:00'");
    } catch (PDOException $ex) {
        error_log('Farenin Evi DB baglanti hatasi: ' . $ex->getMessage());
        http_response_code(500);
        $mesaj = 'Veritabanına bağlanılamadı. MySQL servisinin çalıştığını, database.sql dosyasının içe aktarıldığını ve config/db.php bilgilerini kontrol edin.';
        if (strpos($_SERVER['SCRIPT_NAME'] ?? '', '/api/') !== false) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => $mesaj], JSON_UNESCAPED_UNICODE);
        } else {
            echo '<!DOCTYPE html><html lang="tr"><meta charset="utf-8"><title>Bağlantı hatası</title>'
               . '<body style="font-family:Georgia,serif;background:#F7F3EC;color:#241B18;display:grid;place-items:center;min-height:100vh;margin:0">'
               . '<div style="max-width:30rem;padding:2rem"><h1 style="font-weight:500">Kahve hazır, veritabanı değil.</h1><p style="line-height:1.6">'
               . htmlspecialchars($mesaj, ENT_QUOTES, 'UTF-8') . '</p></div></body></html>';
        }
        exit;
    }

    return $pdo;
}
