<?php
/**
 * Public JSON API.
 *  POST {action:"contact", name, email, subject, message}  → store + email notify
 *  POST {action:"track",   events:[{e,t,k,l}], ref}        → visit analytics (silent)
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';
require_once dirname(__DIR__) . '/app/Mailer.php';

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

    // Best-effort email notification (the DB row is the record of truth).
    $mailed = false;
    if (settings('mail_enabled', '1') === '1') {
        $to = trim((string)settings('mail_to', ''));
        if ($to === '') {
            $to = trim((string)settings('profile_email', ''));
        }
        if ($to !== '' && filter_var($to, FILTER_VALIDATE_EMAIL)) {
            $siteName = settings('profile_name_en', '') ?: 'Portfolio';
            $safe = fn(string $s) => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $html = '<div style="font-family:Tahoma,Arial,sans-serif;max-width:560px;margin:auto;border:1px solid #e3e6ec;border-radius:12px;overflow:hidden">'
                . '<div style="background:#16171b;color:#fff;padding:14px 20px"><b>' . $safe($siteName) . '</b> — New contact message</div>'
                . '<table style="width:100%;border-collapse:collapse;font-size:14px">'
                . '<tr><td style="padding:10px 20px;color:#5c606c;width:110px">Name</td><td style="padding:10px 20px"><b>' . $safe($name) . '</b></td></tr>'
                . '<tr><td style="padding:10px 20px;color:#5c606c">Email</td><td style="padding:10px 20px"><a href="mailto:' . $safe($email) . '">' . $safe($email) . '</a></td></tr>'
                . '<tr><td style="padding:10px 20px;color:#5c606c">Subject</td><td style="padding:10px 20px">' . $safe($subject !== '' ? $subject : '—') . '</td></tr>'
                . '<tr><td style="padding:10px 20px;color:#5c606c">Time</td><td style="padding:10px 20px">' . date('Y-m-d H:i') . '</td></tr>'
                . '<tr><td colspan="2" style="padding:6px 20px 18px"><div style="white-space:pre-wrap;background:#f6f7fa;border-radius:10px;padding:14px 16px;line-height:1.9">' . $safe($message) . '</div></td></tr>'
                . '</table></div>';
            $text = "New contact message\n\nName: $name\nEmail: $email\nSubject: $subject\nTime: " . date('Y-m-d H:i') . "\n\n$message\n";
            $res = Mailer::send(
                $to,
                '[Portfolio] ' . ($subject !== '' ? $subject : 'New contact message from ' . $name),
                $html,
                $email,
                $text
            );
            $mailed = $res['ok'];
            if (!$res['ok']) {
                error_log('contact mail not delivered via ' . $res['via'] . ': ' . $res['error']);
            }
        } else {
            error_log('contact mail skipped: no recipient configured (mail_to / profile_email)');
        }
    }

    json_out(['ok' => true, 'mailed' => $mailed]);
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
