<?php
/**
 * POST: action = send | thread | threads
 *  send    : müşteri (subject, text) yazar ya da yönetici (user_id, text) yanıtlar
 *  thread  : konuşmayı getirir, karşı tarafın mesajlarını okundu işaretler
 *  threads : yönetici için konuşma listesi
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
api_boot();
require_api_post();
$user    = require_api_login();
$isAdmin = $user['role'] === 'admin';
$pdo     = db();

/** Yönetici bir müşteri seçer; müşteri yalnızca kendi konuşmasına erişir. */
function thread_owner(array $user, bool $isAdmin): int
{
    if (!$isAdmin) {
        return (int) $user['id'];
    }
    $st = db()->prepare("SELECT id FROM users WHERE id = :id AND role = 'customer'");
    $st->execute(['id' => (int) post_text('user_id')]);
    $id = $st->fetchColumn();
    if ($id === false) {
        json_error('Müşteri bulunamadı.', 404);
    }
    return (int) $id;
}

switch (post_text('action')) {

    case 'send':
        $owner   = thread_owner($user, $isAdmin);
        $text    = post_text('text');
        $subject = post_text('subject');
        if ($text === '' || mb_strlen($text) > 2000) {
            json_error('Mesajınızı yazın (en fazla 2000 karakter).');
        }
        if ($isAdmin) {
            // Yanıt, müşterinin son konusunu taşır.
            $st = $pdo->prepare('SELECT subject FROM messages WHERE user_id = :u ORDER BY id DESC LIMIT 1');
            $st->execute(['u' => $owner]);
            $subject = (string) ($st->fetchColumn() ?: 'Fare\'nin Evi');
        } elseif ($subject === '' || mb_strlen($subject) > 120) {
            json_error('Mesajınıza kısa bir konu yazın.');
        }
        $st = $pdo->prepare('INSERT INTO messages (user_id, sender_role, subject, message_text) VALUES (:u, :r, :s, :t)');
        $st->execute(['u' => $owner, 'r' => $isAdmin ? 'admin' : 'customer', 's' => $subject, 't' => $text]);
        mark_thread_read($owner, $isAdmin ? 'customer' : 'admin');
        json_response([
            'success'  => true,
            'message'  => $isAdmin ? 'Yanıtınız gönderildi.' : 'Mesajınız bize ulaştı. Yanıtımızı burada göreceksiniz.',
            'messages' => message_thread($owner),
            'unread'   => unread_count($user),
        ]);

    case 'thread':
        $owner = thread_owner($user, $isAdmin);
        mark_thread_read($owner, $isAdmin ? 'customer' : 'admin');
        json_response(['success' => true, 'messages' => message_thread($owner), 'unread' => unread_count($user)]);

    case 'threads':
        require_api_admin();
        $rows = $pdo->query(
            "SELECT u.id, u.full_name, u.email, u.phone, m.subject, m.message_text, m.sender_role, m.created_at,
                    (SELECT COUNT(*) FROM messages x WHERE x.user_id = u.id AND x.sender_role = 'customer' AND x.is_read = 0) AS unread
               FROM users u
               JOIN messages m ON m.id = (SELECT MAX(y.id) FROM messages y WHERE y.user_id = u.id)
              ORDER BY unread > 0 DESC, m.id DESC"
        )->fetchAll();
        json_response(['success' => true, 'unread' => unread_count($user), 'threads' => array_map(static fn($r) => [
            'user_id' => (int) $r['id'],
            'name'    => $r['full_name'],
            'email'   => $r['email'],
            'phone'   => $r['phone'],
            'subject' => $r['subject'],
            'preview' => ($r['sender_role'] === 'admin' ? 'Siz: ' : '') . mb_strimwidth($r['message_text'], 0, 80, '…', 'UTF-8'),
            'when'    => date('d.m H:i', strtotime($r['created_at'])),
            'unread'  => (int) $r['unread'],
        ], $rows)]);

    default:
        json_error('Bilinmeyen işlem.', 400);
}
