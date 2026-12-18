<?php
/**
 * Public JSON API.
 *  POST {action:"contact", name, email, subject, message}  → store in DB (admin inbox)
 *  POST {action:"track",   events:[{e,t,k,l}], ref}        → visit analytics (silent)
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    json_out(['ok' => false, 'error' => 'POST only'], 405);
}

$raw = file_get_contents('php://input');
$data = json_decode((string)$raw, true);
if (!is_array($data)) {
    json_out(['ok' => false, 'error' => 'invalid JSON'], 400);
}

$action = (string)($data['action'] ?? '');

/* ── Contact form ─────────────────────────────────────────────────────── */
/**
 * Best-effort e-mail notification to the site owner. NEVER throws and NEVER
 * blocks the response: the message is already stored in the admin inbox
 * (database) before this runs, so even with no working mail configuration
 * on the host the message still reaches the admin panel.
 */
function notify_admin_message(array $msg): void
{
    try {
        $to = trim((string)settings('notify_email', ''));
        if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return; // not configured → inbox-only (still fully functional)
        }
        $name = (string)settings('profile_name_fa', '');
        $subject = '[Portfolio] ' . ($msg['subject'] !== '' ? $msg['subject'] : 'New contact message');
        $body = "New message from the portfolio contact form\n"
            . "=========================================\n"
            . "Name:    {$msg['name']}\n"
            . "Email:   {$msg['email']}\n"
            . "Subject: {$msg['subject']}\n"
            . "Time:    " . date('Y-m-d H:i:s') . "\n\n"
            . $msg['message'] . "\n\n"
            . "--\nInbox: " . url('admin/messages') . "\n";
        $from = (string)settings('profile_email', '');
        $headers = 'From: ' . ($from !== '' && filter_var($from, FILTER_VALIDATE_EMAIL) ? $from : $to) . "\r\n"
            . 'Reply-To: ' . $msg['email'] . "\r\n"
            . 'Content-Type: text/plain; charset=utf-8' . "\r\n"
            . 'X-Mailer: macportfo';
        // @ suppression + catch: a broken sendmail/SMTP must not surface as an error
        @mail($to, $subject, $body, $headers);
    } catch (Throwable $e) {
        error_log('notify_admin_message (non-fatal): ' . $e->getMessage());
    }
}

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
    $msg = [
        'name'    => $name,
        'email'   => $email,
        'subject' => $subject ?: '',
        'message' => $message,
    ];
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
        // Stored = delivered to the admin inbox. E-mail is a bonus copy that
        // can never break this flow (see notify_admin_message above).
        notify_admin_message($msg);
    } catch (Throwable $e) {
        // DB unavailable → last-resort e-mail copy so the message is not lost.
        notify_admin_message($msg);
        error_log('contact failed: ' . $e->getMessage());
        json_out(['ok' => false, 'error' => 'server error'], 500);
    }

    json_out(['ok' => true]);
}

/* ── Visit analytics (silent; nothing exposed to visitors) ─────────────── */
if ($action === 'track') {
    // The owner's own sessions must not pollute visitor statistics.
    if (admin_logged_in()) {
        json_out(['ok' => true, 'stored' => 0]);
    }
    $events = $data['events'] ?? null;
    if (!is_array($events)) {
        json_out(['ok' => false, 'error' => 'invalid events'], 400);
    }
    $events = array_slice($events, 0, 10);

    $ua      = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 180);
    $visitor = substr(hash('sha256', APP_SECRET . '|' . client_ip() . '|' . $ua), 0, 32);
    // privacy: only the referrer *host* is kept, never the full URL
    $refHost = '';
    $refRaw  = (string)($data['ref'] ?? '');
    if ($refRaw !== '') {
        $p = parse_url($refRaw);
        if (!empty($p['host']) && $p['host'] !== ($_SERVER['SERVER_NAME'] ?? '')) {
            $refHost = substr((string)$p['host'], 0, 190);
        }
    }

    $stored = 0;
    $now = date('Y-m-d H:i:s');
    $day = date('Y-m-d');
    $hour = (int)date('G');
    foreach ($events as $ev) {
        if (!is_array($ev)) {
            continue;
        }
        $e = (string)($ev['e'] ?? '');
        if (!preg_match('/^[a-z_]{2,24}$/', $e)) {
            continue;
        }
        $t = mb_substr(trim((string)($ev['t'] ?? '')), 0, 190);
        $kind = (($ev['k'] ?? '') === 'blog') ? 'blog' : 'site';
        $lang = in_array($ev['l'] ?? '', ['fa', 'en'], true) ? $ev['l'] : null;
        try {
            Database::run(
                "INSERT INTO visits (day, hour, kind, event, target, lang, visitor, referrer, ua, created_at) VALUES (?,?,?,?,?,?,?,?,?,?)",
                [$day, $hour, $kind, $e, $t !== '' ? $t : null, $lang, $visitor, $refHost !== '' ? $refHost : null, $ua !== '' ? $ua : null, $now]
            );
            $stored++;
        } catch (Throwable $ex) {
            error_log('track failed: ' . $ex->getMessage());
            break;
        }
    }
    json_out(['ok' => true, 'stored' => $stored]);
}

json_out(['ok' => false, 'error' => 'unknown action'], 400);
