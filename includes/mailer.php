<?php
/**
 * GAMEZONE - Email delivery.
 *
 * send_email() is the single entry point used by registration verification,
 * password reset and admin notifications. Delivery order:
 *   1. SMTP  — when smtp_host is set in Admin → Settings (recommended in prod)
 *   2. PHP mail() — default on shared hosting / XAMPP
 *
 * Everything is best-effort: failures are logged, never thrown, so the
 * surrounding user flows always complete (tokens are still created).
 */

/** Branded HTML wrapper for transactional emails. */
function email_template(string $title, string $bodyHtml, string $ctaUrl = '', string $ctaLabel = 'Open link'): string
{
    $site   = defined('SITE_NAME') ? SITE_NAME : 'GameZone';
    $button = '';
    if ($ctaUrl !== '') {
        $button = '<p style="margin:24px 0;">
            <a href="' . htmlspecialchars($ctaUrl, ENT_QUOTES) . '"
               style="display:inline-block;background:#39ff14;color:#050505;font-weight:700;
                      padding:12px 26px;border-radius:8px;text-decoration:none;">
               ' . htmlspecialchars($ctaLabel, ENT_QUOTES) . '
            </a></p>
            <p style="font-size:12px;color:#8a8f98;word-break:break-all;">Or paste this URL:<br>'
            . htmlspecialchars($ctaUrl, ENT_QUOTES) . '</p>';
    }
    return '<!doctype html><html><body style="margin:0;background:#0a0a0c;font-family:Arial,Helvetica,sans-serif;">
      <div style="max-width:560px;margin:0 auto;background:#111114;border:1px solid #26262e;border-radius:12px;overflow:hidden;">
        <div style="background:linear-gradient(90deg,#39ff14,#9d4edd);padding:18px 26px;">
          <span style="font-size:20px;font-weight:800;color:#050505;">' . htmlspecialchars($site, ENT_QUOTES) . '</span>
        </div>
        <div style="padding:26px;color:#e8e8ee;font-size:15px;line-height:1.6;">
          <h1 style="font-size:19px;margin:0 0 14px;color:#fff;">' . htmlspecialchars($title, ENT_QUOTES) . '</h1>
          ' . $bodyHtml . '
          ' . $button . '
          <hr style="border:none;border-top:1px solid #26262e;margin:22px 0;">
          <p style="font-size:12px;color:#8a8f98;margin:0;">If you did not request this, you can safely ignore this email.</p>
        </div>
      </div>
    </body></html>';
}

/**
 * Send an HTML email. Returns true when the transport accepted the message.
 * Never throws — callers treat email as best-effort.
 */
function send_email(string $to, string $subject, string $html): bool
{
    try {
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            error_log('[Mail] invalid recipient: ' . $to);
            return false;
        }

        $fromAddr = trim((string) getSettingCache('mail_from', ''));
        $fromName = trim((string) getSettingCache('mail_from_name', ''));
        if ($fromAddr === '') {
            $host     = preg_replace('/[^A-Za-z0-9.\-]/', '', $_SERVER['HTTP_HOST'] ?? 'localhost');
            $fromAddr = 'no-reply@' . ($host !== '' ? $host : 'localhost');
        }
        if ($fromName === '') {
            $fromName = defined('SITE_NAME') ? SITE_NAME : 'GameZone';
        }
        if (!filter_var($fromAddr, FILTER_VALIDATE_EMAIL)) {
            $fromAddr = 'no-reply@localhost';
        }

        $smtpHost = trim((string) getSettingCache('smtp_host', ''));
        $ok = $smtpHost !== ''
            ? smtp_send($smtpHost, $subject, $html, $fromAddr, $fromName, $to)
            : php_mail_send($to, $subject, $html, $fromAddr, $fromName);

        if (!$ok) {
            error_log('[Mail] delivery failed → ' . $to . ' | ' . $subject);
        }
        return $ok;
    } catch (Throwable $e) {
        error_log('[Mail] exception: ' . $e->getMessage());
        return false;
    }
}

/** Plain PHP mail() transport (default on shared hosting / XAMPP sendmail). */
function php_mail_send(string $to, string $subject, string $html, string $fromAddr, string $fromName): bool
{
    $headers  = 'From: ' . mime_header_encode($fromName) . ' <' . $fromAddr . ">\r\n";
    $headers .= "Reply-To: " . $fromAddr . "\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= 'Message-ID: <' . bin2hex(random_bytes(12)) . '@gamezone>' . "\r\n";

    return @mail($to, mime_header_encode($subject), $html, $headers);
}

/**
 * Minimal SMTP client (AUTH LOGIN + optional STARTTLS/SSL) — no external libs.
 * Config comes from Admin → Settings: smtp_host / smtp_port /
 * smtp_encryption (none|tls|ssl) / smtp_user / smtp_pass.
 */
function smtp_send(string $host, string $subject, string $html, string $fromAddr, string $fromName, string $to): bool
{
    $port = (int) (getSettingCache('smtp_port', '587') ?: 587);
    $enc  = strtolower(trim((string) getSettingCache('smtp_encryption', 'tls')));
    $user = (string) getSettingCache('smtp_user', '');
    $pass = (string) getSettingCache('smtp_pass', '');

    $remote = ($enc === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
    $fp = @stream_socket_client($remote, $errno, $errstr, 10, STREAM_CLIENT_CONNECT);
    if (!$fp) {
        error_log('[Mail] SMTP connect failed: ' . $host . ':' . $port . ' — ' . $errstr);
        return false;
    }
    stream_set_timeout($fp, 15);

    $ok = true;
    try {
        $read = function () use ($fp): string {
            $line = '';
            while (($l = fgets($fp, 1024)) !== false) {
                $line .= $l;
                if (isset($l[3]) && $l[3] === ' ') {
                    break; // last line of a multi-line reply
                }
            }
            return trim($line);
        };
        $cmd = function (string $line, array $expect) use ($fp, $read): bool {
            fwrite($fp, $line . "\r\n");
            $resp = $read();
            $code  = (int) substr($resp, 0, 3);
            if (!in_array($code, $expect, true)) {
                error_log('[Mail] SMTP "' . $line . '" → ' . $resp);
                return false;
            }
            return true;
        };

        // Greeting
        if ((int) substr($read(), 0, 3) !== 220) {
            return false;
        }
        if (!$cmd('EHLO ' . (gethostname() ?: 'gamezone'), [250])) {
            return false;
        }

        // STARTTLS upgrade
        if ($enc === 'tls') {
            if (!$cmd('STARTTLS', [220])) {
                return false;
            }
            $crypto = STREAM_CRYPTO_METHOD_TLS_CLIENT;
            if (defined('STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT')) {
                $crypto |= STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT;
            }
            if (!stream_socket_enable_crypto($fp, true, $crypto)) {
                error_log('[Mail] SMTP TLS handshake failed');
                return false;
            }
            if (!$cmd('EHLO ' . (gethostname() ?: 'gamezone'), [250])) {
                return false;
            }
        }

        // Auth
        if ($user !== '') {
            if (!$cmd('AUTH LOGIN', [334])) {
                return false;
            }
            if (!$cmd(base64_encode($user), [334])) {
                return false;
            }
            if (!$cmd(base64_encode($pass), [235])) {
                return false;
            }
        }

        // Envelope
        if (!$cmd('MAIL FROM:<' . $fromAddr . '>', [250])) {
            return false;
        }
        if (!$cmd('RCPT TO:<' . $to . '>', [250, 251])) {
            return false;
        }
        if (!$cmd('DATA', [354])) {
            return false;
        }

        // Message (dot-stuffed, CRLF line endings)
        $msg  = 'From: ' . mime_header_encode($fromName) . ' <' . $fromAddr . ">\r\n";
        $msg .= 'To: <' . $to . ">\r\n";
        $msg .= 'Subject: ' . mime_header_encode($subject) . "\r\n";
        $msg .= 'Date: ' . date('r') . "\r\n";
        $msg .= 'Message-ID: <' . bin2hex(random_bytes(12)) . '@gamezone>' . "\r\n";
        $msg .= "MIME-Version: 1.0\r\n";
        $msg .= "Content-Type: text/html; charset=UTF-8\r\n\r\n";
        $msg .= preg_replace('/^\./m', '..', $html);
        $msg .= "\r\n.";
        fwrite($fp, $msg . "\r\n");
        $resp = $read();
        if ((int) substr($resp, 0, 3) !== 250) {
            error_log('[Mail] SMTP DATA rejected: ' . $resp);
            $ok = false;
        }

        $cmd('QUIT', [221]);
    } finally {
        fclose($fp);
    }
    return $ok;
}

/** RFC2047 subject/header encoding (mbstring optional). */
function mime_header_encode(string $text): string
{
    if (preg_match('/^[\x20-\x7E]*$/', $text)) {
        return $text; // plain ASCII — safe as-is
    }
    if (function_exists('mb_encode_mimeheader')) {
        return mb_encode_mimeheader($text, 'UTF-8', 'B');
    }
    return '=?UTF-8?B?' . base64_encode($text) . '?=';
}
