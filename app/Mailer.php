<?php
/**
 * Mailer — contact-form email delivery for shared hosting (cPanel).
 *
 * Strategy (best practice, no external dependencies):
 *  1. If SMTP settings are configured in the admin panel → real SMTP client
 *     (AUTH LOGIN, STARTTLS / implicit SSL, verified TLS peers).
 *  2. Otherwise fall back to PHP mail(), which cPanel configures per-domain.
 *
 * The From address is always a site mailbox (never the visitor's address —
 * that would be spoofing and fails SPF/DMARC); the visitor's address goes
 * into Reply-To so "Reply" in any mail client reaches the sender.
 */
declare(strict_types=1);

final class Mailer
{
    /**
     * Send an HTML (+plain-text alternative) message.
     * @return array{ok:bool, via:string, error:?string}
     */
    public static function send(string $to, string $subject, string $html, string $replyTo = '', ?string $text = null): array
    {
        $to = trim($to);
        if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'via' => 'none', 'error' => 'recipient address is missing/invalid'];
        }
        $from = trim((string)settings('mail_from', ''));
        if ($from === '' || !filter_var($from, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'via' => 'none', 'error' => 'آدرس فرستنده (From) در تنظیمات ایمیل ست نشده است.'];
        }
        $fromName = trim((string)settings('mail_from_name', '')) ?: $from;
        $subject  = trim($subject) !== '' ? $subject : '(no subject)';
        $text     = $text ?? self::htmlToText($html);
        $body     = self::mimeBody($text, $html);
        $headers  = self::headers($to, $subject, $from, $fromName, $replyTo);

        $smtpHost = trim((string)settings('smtp_host', ''));
        if ($smtpHost !== '') {
            $res = self::smtpSend(
                $smtpHost,
                (int)(settings('smtp_port', '587') ?: 587),
                (string)(settings('smtp_secure', 'tls') ?: 'tls'),
                (string)settings('smtp_user', ''),
                (string)settings('smtp_pass', ''),
                $from, $fromName, $to, $subject, $headers, $body
            );
            if ($res['ok']) {
                return $res;
            }
            error_log('mailer(smtp): ' . $res['error']);
            // fall through to mail() as a last resort
        }

        return self::phpMail($to, $subject, $headers, $body, $from);
    }

    /** Send a test message; returns a human-readable result for the admin flash. */
    public static function sendTest(string $to): array
    {
        $html = '<div style="font-family:Tahoma,Arial,sans-serif;direction:rtl;text-align:right">'
            . '<h2 style="color:#2f6bff">ایمیل آزمایشی — macportfo</h2>'
            . '<p>اگر این پیام را می‌بینید، تنظیمات ایمیل سایت درست است و پیام‌های فرم تماس به این صندوق می‌رسند.</p>'
            . '<p style="color:#777;font-size:12px">' . e(date('Y-m-d H:i:s')) . '</p></div>';
        return self::send($to, 'ایمیل آزمایشی — پورتفولیو', $html);
    }

    /* ------------------------------------------------------------------ */

    private static function phpMail(string $to, string $subject, string $headers, string $body, string $from): array
    {
        // RFC-safe encoded subject (mbstring is a hard requirement elsewhere).
        $subj = function_exists('mb_encode_mimeheader') ? mb_encode_mimeheader($subject, 'UTF-8', 'B') : $subject;
        $ok = @mail($to, $subj, $body, $headers, '-f' . escapeshellarg($from));
        if (!$ok) {
            $ok = @mail($to, $subj, $body, $headers); // some hosts forbid the extra params
        }
        return $ok
            ? ['ok' => true, 'via' => 'mail', 'error' => null]
            : ['ok' => false, 'via' => 'mail', 'error' => 'PHP mail() رد شد — احتمالاً سرویس میل هاست غیرفعال است یا آدرس From به دامنهٔ سایت تعلق ندارد.'];
    }

    private static function headers(string $to, string $subject, string $from, string $fromName, string $replyTo): string
    {
        $enc = function_exists('mb_encode_mimeheader')
            ? fn(string $s) => mb_encode_mimeheader($s, 'UTF-8', 'B')
            : fn(string $s) => $s;
        $lid = strtoupper(bin2hex(random_bytes(8)));
        $host = substr(strrchr($from, '@'), 1) ?: 'localhost';
        $h  = 'MIME-Version: 1.0' . "\r\n";
        $h .= 'From: ' . $enc($fromName) . ' <' . $from . '>' . "\r\n";
        if ($replyTo !== '' && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
            $h .= 'Reply-To: ' . $replyTo . "\r\n";
        }
        $h .= 'To: ' . $to . "\r\n";
        $h .= 'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=' . "\r\n";
        $h .= 'Date: ' . date('r') . "\r\n";
        $h .= 'Message-ID: <' . $lid . '@' . $host . '>' . "\r\n";
        $h .= 'X-Mailer: macportfo' . "\r\n";
        $h .= 'Content-Type: multipart/alternative; boundary="MP-' . $lid . '"' . "\r\n";
        return $h;
    }

    private static function mimeBody(string $text, string $html): string
    {
        $b64 = fn(string $s) => chunk_split(base64_encode($s), 76, "\r\n");
        $lid = 'MP-' . strtoupper(bin2hex(random_bytes(8)));
        return "--{$lid}\r\n"
            . "Content-Type: text/plain; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: base64\r\n\r\n"
            . $b64($text)
            . "--{$lid}\r\n"
            . "Content-Type: text/html; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: base64\r\n\r\n"
            . $b64($html)
            . "--{$lid}--\r\n";
    }

    private static function htmlToText(string $html): string
    {
        $t = preg_replace('/<br\s*\/?>/i', "\n", $html) ?? $html;
        $t = preg_replace('/<\/(p|div|h[1-6]|li|tr)>/i', "\n", $t) ?? $t;
        $t = preg_replace('/<[^>]+>/', '', $t) ?? $t;
        $t = html_entity_decode($t, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim(preg_replace("/\n{3,}/", "\n\n", $t) ?? $t);
    }

    /* ------------------------------ SMTP ------------------------------- */

    private static function smtpSend(string $host, int $port, string $secure, string $user, string $pass, string $from, string $fromName, string $to, string $subject, string $headers, string $body): array
    {
        $secure = in_array($secure, ['tls', 'ssl', 'none'], true) ? $secure : 'tls';
        $remote = ($secure === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $errno = 0; $errstr = '';
        $ctx = stream_context_create(['ssl' => [
            'verify_peer'       => true,
            'verify_peer_name'  => true,
            'SNI_enabled'       => true,
            'peer_name'         => $host,
        ]]);
        $fp = @stream_socket_client($remote, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
        if (!$fp) {
            return ['ok' => false, 'via' => 'smtp', 'error' => "اتصال به $remote ممکن نشد: $errstr ($errno)"];
        }
        stream_set_timeout($fp, 15);

        try {
            self::smtpExpect($fp, 220, 'greeting');
            $ehloHost = $_SERVER['SERVER_NAME'] ?? substr(strrchr($from, '@'), 1) ?: 'localhost';
            $caps = self::smtpCmd($fp, "EHLO $ehloHost", 250);

            if ($secure === 'tls') {
                if (!stripos(implode("\n", $caps), 'STARTTLS')) {
                    return ['ok' => false, 'via' => 'smtp', 'error' => 'سرور STARTTLS ندارد؛ حالت رمزگذاری را TLS→none تغییر دهید.'];
                }
                self::smtpCmd($fp, 'STARTTLS', 220);
                if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    return ['ok' => false, 'via' => 'smtp', 'error' => 'TLS handshake ناموفق بود (گواهی سرور را بررسی کنید).'];
                }
                $caps = self::smtpCmd($fp, "EHLO $ehloHost", 250); // re-issue after TLS
            }

            if ($user !== '') {
                if (!stripos(implode("\n", $caps), 'AUTH')) {
                    return ['ok' => false, 'via' => 'smtp', 'error' => 'سرور AUTH پشتیبانی نمی‌کند اما نام کاربری ست شده است.'];
                }
                self::smtpCmd($fp, 'AUTH LOGIN', 334);
                self::smtpCmd($fp, base64_encode($user), 334);
                self::smtpCmd($fp, base64_encode($pass), 235);
            }

            self::smtpCmd($fp, "MAIL FROM:<$from>", 250);
            self::smtpCmd($fp, "RCPT TO:<$to>", [250, 251]);
            self::smtpCmd($fp, 'DATA', 354);

            $msg = $headers . "\r\n" . self::dotStuff($body);
            fwrite($fp, $msg . "\r\n.\r\n");
            self::smtpExpect($fp, 250, 'message accepted');
            self::smtpCmd($fp, 'QUIT', 221);
            fclose($fp);
            return ['ok' => true, 'via' => 'smtp', 'error' => null];
        } catch (Throwable $e) {
            @fclose($fp);
            return ['ok' => false, 'via' => 'smtp', 'error' => 'SMTP: ' . $e->getMessage()];
        }
    }

    /** Read a (multi-line) SMTP reply, assert code, return capability lines. */
    private static function smtpCmd($fp, string $cmd, $expect): array
    {
        fwrite($fp, $cmd . "\r\n");
        return self::smtpExpect($fp, $expect, $cmd);
    }

    private static function smtpExpect($fp, $expect, string $what): array
    {
        $lines = [];
        $deadline = time() + 15;
        while (true) {
            if (time() > $deadline) {
                throw new RuntimeException("timeout while reading reply to «$what»");
            }
            $line = fgets($fp, 1024);
            if ($line === false || $line === '') {
                $meta = @stream_get_meta_data($fp);
                throw new RuntimeException('no reply to «' . $what . '»' . (!empty($meta['timed_out']) ? ' (timeout)' : ' (connection closed)'));
            }
            $lines[] = trim($line);
            if (strlen($line) < 4 || $line[3] !== '-') {
                break;
            }
        }
        $code = (int)substr($lines[0], 0, 3);
        $okCodes = is_array($expect) ? $expect : [$expect];
        if (!in_array($code, $okCodes, true)) {
            throw new RuntimeException('«' . $what . '» → ' . $lines[0]);
        }
        return $lines;
    }

    private static function dotStuff(string $msg): string
    {
        return preg_replace('/^\./m', '..', $msg) ?? $msg;
    }
}
