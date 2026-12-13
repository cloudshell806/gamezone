<?php
/**
 * =====================================================================
 *  GAMEZONE - Contact form + Newsletter controllers
 *  File: controllers/ContactController.php  (Contact, Newsletter)
 * =====================================================================
 */

declare(strict_types=1);

class ContactController
{
    public static function index(): void
    {
        render('contact/index', [
            'seo' => [
                'title'       => 'Contact Us | ' . SITE_NAME,
                'description' => 'Get in touch with the GameZone team - report broken links, request games or send feedback.',
                'path'        => '/contact',
            ],
        ]);
    }

    public static function submit(): void
    {
        csrf_verify();

        if (!rate_limit_ok('contact', 3, 600)) {
            flash_set('error', 'Too many messages. Please try again in a few minutes.');
            redirect(url('/contact'));
        }

        $result = ContactMessage::create(
            (string) ($_POST['name'] ?? ''),
            (string) ($_POST['email'] ?? ''),
            (string) ($_POST['subject'] ?? ''),
            (string) ($_POST['message'] ?? '')
        );

        if ($result['ok']) {
            // Best-effort admin notification (message is already stored in DB).
            $adminTo = trim((string) getSettingCache('contact_email', ''));
            if ($adminTo !== '' && filter_var($adminTo, FILTER_VALIDATE_EMAIL)) {
                $name    = htmlspecialchars((string) ($_POST['name'] ?? ''), ENT_QUOTES);
                $email   = htmlspecialchars((string) ($_POST['email'] ?? ''), ENT_QUOTES);
                $subject = htmlspecialchars((string) ($_POST['subject'] ?? ''), ENT_QUOTES);
                $body    = htmlspecialchars((string) ($_POST['message'] ?? ''), ENT_QUOTES);
                send_email(
                    $adminTo,
                    '[GameZone] New contact: ' . strip_tags($subject),
                    email_template(
                        'New contact message',
                        '<p><strong>Name:</strong> ' . $name . '<br>
                         <strong>Email:</strong> ' . $email . '<br>
                         <strong>Subject:</strong> ' . $subject . '</p>
                         <p style="white-space:pre-wrap;">' . $body . '</p>'
                    )
                );
            }
            flash_set('success', $result['message']);
        } else {
            flash_set('error', $result['error']);
        }
        redirect(url('/contact'));
    }
}

class NewsletterController
{
    /** POST /newsletter/subscribe (AJAX JSON) */
    public static function subscribe(): void
    {
        csrf_verify_api();

        if (!rate_limit_ok('newsletter', 5, 600)) {
            json_out(['ok' => false, 'error' => 'Too many attempts, try again later.'], 429);
        }

        $result = Newsletter::subscribe((string) ($_POST['email'] ?? ''));
        json_out($result, $result['ok'] ? 200 : 422);
    }

    /** GET /newsletter/unsubscribe?token= */
    public static function unsubscribe(): void
    {
        $token = (string) ($_GET['token'] ?? '');
        if ($token !== '' && Newsletter::unsubscribeByToken($token)) {
            flash_set('success', 'You have been unsubscribed from the newsletter.');
        } else {
            flash_set('warning', 'Invalid unsubscribe link.');
        }
        redirect(url('/'));
    }
}
