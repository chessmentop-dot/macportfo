<?php
/**
 * Public JSON API.
 * POST /api/index.php  {action:"contact", name, email, subject, message}
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

header('X-Content-Type-Options: nosniff');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    json_out(['ok' => false, 'error' => 'POST only'], 405);
}

$raw = file_get_contents('php://input');
$data = json_decode((string)$raw, true);
if (!is_array($data)) {
    json_out(['ok' => false, 'error' => 'invalid JSON'], 400);
}

$action = (string)($data['action'] ?? '');

if ($action === 'contact') {
    $name    = trim((string)($data['name'] ?? ''));
    $email   = trim((string)($data['email'] ?? ''));
    $subject = trim((string)($data['subject'] ?? ''));
    $message = trim((string)($data['message'] ?? ''));

    if ($name === '' || $email === '' || $message === '') {
        json_out(['ok' => false, 'error' => 'missing fields'], 422);
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        json_out(['ok' => false, 'error' => 'invalid email'], 422);
    }
    if (mb_strlen($name) > 120 || mb_strlen($email) > 190 || mb_strlen($subject) > 190 || mb_strlen($message) > 5000) {
        json_out(['ok' => false, 'error' => 'too long'], 422);
    }

    // very light rate limit: same IP → max 5 messages/hour
    $ip = client_ip();
    try {
        $recent = (int)Database::value(
            "SELECT COUNT(*) FROM messages WHERE ip = ? AND created_at > ?",
            [$ip, date('Y-m-d H:i:s', time() - 3600)]
        );
        if ($recent >= 5) {
            json_out(['ok' => false, 'error' => 'rate limited'], 429);
        }
        Database::run(
            "INSERT INTO messages (name, email, subject, body, is_read, ip, created_at) VALUES (?,?,?,?,0,?,?)",
            [$name, $email, $subject ?: '', $message, $ip, date('Y-m-d H:i:s')]
        );
    } catch (Throwable $e) {
        error_log('contact failed: ' . $e->getMessage());
        json_out(['ok' => false, 'error' => 'server error'], 500);
    }

    json_out(['ok' => true]);
}

json_out(['ok' => false, 'error' => 'unknown action'], 400);
