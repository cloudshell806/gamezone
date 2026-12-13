<?php
/**
 * =====================================================================
 *  GAMEZONE - Newsletter + Contact models
 *  File: models/Newsletter.php  (Newsletter, ContactMessage)
 * =====================================================================
 */

declare(strict_types=1);

class Newsletter
{
    public static function subscribe(string $email): array
    {
        $email = filter_var(trim($email), FILTER_VALIDATE_EMAIL);
        if ($email === false) {
            return ['ok' => false, 'error' => 'Please enter a valid email address.'];
        }

        $existing = qRow('SELECT id, status FROM newsletter_subscribers WHERE email = ?', [$email]);
        if ($existing) {
            if ($existing['status'] === 'active') {
                return ['ok' => true, 'message' => 'You are already subscribed. Welcome back!'];
            }
            q(
                'UPDATE newsletter_subscribers SET status = "active", token = ?, unsubscribed_at = NULL WHERE id = ?',
                [bin2hex(random_bytes(16)), $existing['id']]
            );
            return ['ok' => true, 'message' => 'Resubscribed successfully!'];
        }

        q(
            'INSERT INTO newsletter_subscribers (email, status, token) VALUES (?, "active", ?)',
            [$email, bin2hex(random_bytes(16))]
        );
        return ['ok' => true, 'message' => 'Subscribed! Fresh games will land in your inbox.'];
    }

    public static function unsubscribeByToken(string $token): bool
    {
        $r = q(
            'UPDATE newsletter_subscribers SET status = "unsubscribed", unsubscribed_at = NOW() WHERE token = ?',
            [$token]
        );
        return $r->rowCount() > 0;
    }

    public static function adminList(int $page = 1, int $perPage = 20): array
    {
        $total = (int) qVal('SELECT COUNT(*) FROM newsletter_subscribers');
        $pages = max(1, (int) ceil($total / $perPage));
        $page  = max(1, min($page, $pages));
        $items = qAll(
            'SELECT * FROM newsletter_subscribers ORDER BY subscribed_at DESC
              LIMIT ' . (int) $perPage . ' OFFSET ' . (($page - 1) * $perPage)
        );
        return ['items' => $items, 'total' => $total, 'pages' => $pages, 'page' => $page];
    }

    public static function countActive(): int
    {
        return (int) qVal('SELECT COUNT(*) FROM newsletter_subscribers WHERE status = "active"');
    }

    public static function delete(int $id): void
    {
        q('DELETE FROM newsletter_subscribers WHERE id = ?', [$id]);
    }
}

class ContactMessage
{
    public static function create(string $name, string $email, string $subject, string $message): array
    {
        $name    = trim($name);
        $email   = filter_var(trim($email), FILTER_VALIDATE_EMAIL);
        $subject = trim($subject);
        $message = trim($message);

        if ($name === '' || mb_strlen($name) > 100) {
            return ['ok' => false, 'error' => 'Please enter your name (max 100 characters).'];
        }
        if ($email === false) {
            return ['ok' => false, 'error' => 'Please enter a valid email address.'];
        }
        if ($subject === '' || mb_strlen($subject) > 200) {
            return ['ok' => false, 'error' => 'Please enter a subject (max 200 characters).'];
        }
        if (mb_strlen($message) < 10 || mb_strlen($message) > 5000) {
            return ['ok' => false, 'error' => 'Message must be 10-5000 characters.'];
        }

        q(
            'INSERT INTO contact_messages (name, email, subject, message, ip_address) VALUES (?, ?, ?, ?, ?)',
            [$name, $email, $subject, $message, substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45)]
        );
        return ['ok' => true, 'message' => 'Thanks! Your message has been sent.'];
    }

    public static function adminList(int $page = 1, int $perPage = 15, string $status = 'all'): array
    {
        $where  = '1=1';
        $params = [];
        if ($status !== 'all') {
            $where   .= ' AND status = ?';
            $params[] = $status;
        }
        $total = (int) qVal("SELECT COUNT(*) FROM contact_messages WHERE {$where}", $params);
        $pages = max(1, (int) ceil($total / $perPage));
        $page  = max(1, min($page, $pages));
        $items = qAll(
            "SELECT * FROM contact_messages WHERE {$where}
              ORDER BY created_at DESC LIMIT " . (int) $perPage . ' OFFSET ' . (($page - 1) * $perPage),
            $params
        );
        return ['items' => $items, 'total' => $total, 'pages' => $pages, 'page' => $page];
    }

    public static function setStatus(int $id, string $status): void
    {
        q('UPDATE contact_messages SET status = ?, read_at = IF(read_at IS NULL, NOW(), read_at) WHERE id = ?',
          [$status, $id]);
    }

    public static function delete(int $id): void
    {
        q('DELETE FROM contact_messages WHERE id = ?', [$id]);
    }

    public static function unreadCount(): int
    {
        return (int) qVal('SELECT COUNT(*) FROM contact_messages WHERE status = "new"');
    }
}
