<?php
/**
 * =====================================================================
 *  GAMEZONE - Admin: blog, reviews, messages, newsletter, ads, settings
 *  File: controllers/AdminContentController.php
 * =====================================================================
 */

declare(strict_types=1);

class AdminContentController
{
    /* ------------------------------- Blog ---------------------------- */

    public static function posts(): void
    {
        $page   = max(1, (int) ($_GET['page'] ?? 1));
        $result = Blog::allForAdmin($page, 15);

        render_admin('admin/blog/list', [
            'seo'       => ['title' => 'Blog | GameZone Admin', 'noindex' => true],
            'result'    => $result,
            'pageTitle' => 'Manage Blog Posts',
        ]);
    }

    public static function postForm(int $id = 0): void
    {
        $post = $id > 0 ? Blog::getById($id) : null;
        if ($id > 0 && !$post) {
            flash_set('error', 'Post not found.');
            redirect(url('/admin/blog'));
        }

        render_admin('admin/blog/form', [
            'seo'       => ['title' => ($id ? 'Edit' : 'Add') . ' Post | GameZone Admin', 'noindex' => true],
            'post'      => $post,
            'pageTitle' => $id ? 'Edit: ' . $post['title'] : 'New Blog Post',
        ]);
    }

    public static function savePost(): void
    {
        csrf_verify();
        $id    = (int) ($_POST['id'] ?? 0);
        $title = trim((string) ($_POST['title'] ?? ''));

        if (mb_strlen($title) < 5) {
            flash_set('error', 'Title must be at least 5 characters.');
            redirect(url($id > 0 ? '/admin/blog/edit?id=' . $id : '/admin/blog/add'));
        }

        $slug = trim((string) ($_POST['slug'] ?? ''));
        $slug = $slug !== '' ? slugify($slug) : slugify($title);
        if (Blog::existsSlug($slug, $id)) {
            $slug .= '-' . substr(md5((string) time()), 0, 4);
        }

        $status = ($_POST['status'] ?? '') === 'published' ? 'published' : 'draft';
        $publishedAt = $status === 'published'
            ? (trim((string) ($_POST['published_at'] ?? '')) ?: date('Y-m-d H:i:s'))
            : null;

        $cover = trim((string) ($_POST['cover_existing'] ?? ''));
        if (!empty($_FILES['cover_image']['name'])) {
            $up = store_upload($_FILES['cover_image'], 'blog');
            if ($up) {
                $cover = $up;
            }
        }

        $content = sanitize_html(trim((string) ($_POST['content'] ?? '')));
        if (mb_strlen(strip_tags($content)) < 50) {
            flash_set('error', 'Article body must be at least 50 characters of text.');
            redirect(url($id > 0 ? '/admin/blog/edit?id=' . $id : '/admin/blog/add'));
        }

        $isSponsored = isset($_POST['is_sponsored']) ? 1 : 0;
        $sponsorUrl  = trim((string) ($_POST['sponsor_url'] ?? ''));
        if ($sponsorUrl !== '' && !is_safe_url($sponsorUrl)) {
            $sponsorUrl = '';
        }
        // A post that isn't sponsored must carry no sponsor link.
        if ($isSponsored !== 1) { $sponsorUrl = ''; }

        Blog::save([
            'title'            => mb_substr($title, 0, 200),
            'slug'             => $slug,
            'excerpt'          => mb_substr(trim((string) ($_POST['excerpt'] ?? '')), 0, 500)
                                  ?: mb_substr(strip_tags($content), 0, 200),
            'content'          => $content,
            'cover_image'      => $cover ?: null,
            'author_name'      => trim((string) ($_POST['author_name'] ?? '')) ?: 'GameZone Team',
            'tags'             => trim((string) ($_POST['tags'] ?? '')) ?: null,
            'status'           => $status,
            'meta_title'       => trim((string) ($_POST['meta_title'] ?? '')) ?: null,
            'meta_description' => trim((string) ($_POST['meta_description'] ?? '')) ?: null,
            'published_at'     => $publishedAt,
            'is_sponsored'     => $isSponsored,
            'sponsor_url'      => $sponsorUrl !== '' ? $sponsorUrl : null,
        ], $id);

        flash_set('success', $id > 0 ? 'Post updated.' : 'Post created.');
        redirect(url('/admin/blog'));
    }

    public static function deletePost(): void
    {
        csrf_verify();
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            Blog::delete($id);
            flash_set('success', 'Post deleted.');
        }
        redirect(url('/admin/blog'));
    }

    /* ------------------------------ Reviews -------------------------- */

    public static function reviews(): void
    {
        $page   = max(1, (int) ($_GET['page'] ?? 1));
        $status = in_array($_GET['status'] ?? '', ['all', 'approved', 'pending', 'rejected'], true)
            ? $_GET['status'] : 'all';
        $result = Review::adminList($page, 15, $status);

        render_admin('admin/reviews/list', [
            'seo'       => ['title' => 'Reviews | GameZone Admin', 'noindex' => true],
            'result'    => $result,
            'status'    => $status,
            'pageTitle' => 'Manage Reviews',
        ]);
    }

    public static function reviewAction(): void
    {
        csrf_verify();
        $action = (string) ($_POST['action'] ?? '');
        $id     = (int) ($_POST['id'] ?? 0);
        $gameId = (int) ($_POST['game_id'] ?? 0);

        if ($action === 'delete') {
            Review::delete($id, $gameId ?: null);
            flash_set('success', 'Review deleted.');
        } elseif (in_array($action, ['approved', 'pending', 'rejected'], true)) {
            Review::setStatus($id, $action, $gameId ?: null);
            flash_set('success', 'Review marked as ' . $action . '.');
        }
        redirect(url('/admin/reviews') . (($_GET['status'] ?? '') !== '' ? '?status=' . urlencode((string) $_GET['status']) : ''));
    }

    /* ----------------------------- Messages -------------------------- */

    public static function messages(): void
    {
        $page   = max(1, (int) ($_GET['page'] ?? 1));
        $status = in_array($_GET['status'] ?? '', ['all', 'new', 'read', 'replied'], true)
            ? $_GET['status'] : 'all';
        $result = ContactMessage::adminList($page, 15, $status);

        render_admin('admin/messages/list', [
            'seo'       => ['title' => 'Messages | GameZone Admin', 'noindex' => true],
            'result'    => $result,
            'status'    => $status,
            'pageTitle' => 'Contact Messages',
        ]);
    }

    public static function messageAction(): void
    {
        csrf_verify();
        $action = (string) ($_POST['action'] ?? '');
        $id     = (int) ($_POST['id'] ?? 0);

        if ($action === 'delete') {
            ContactMessage::delete($id);
            flash_set('success', 'Message deleted.');
        } elseif (in_array($action, ['new', 'read', 'replied'], true)) {
            ContactMessage::setStatus($id, $action);
            flash_set('success', 'Message marked as ' . $action . '.');
        }
        redirect(url('/admin/messages'));
    }

    /* ---------------------------- Newsletter ------------------------- */

    public static function newsletter(): void
    {
        $page   = max(1, (int) ($_GET['page'] ?? 1));
        $result = Newsletter::adminList($page, 20);

        if (($_GET['export'] ?? '') === 'csv') {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="gamezone-subscribers.csv"');
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Email', 'Status', 'Subscribed at'], ',', '"', '\\');
            foreach (qAll('SELECT email, status, subscribed_at FROM newsletter_subscribers ORDER BY id') as $r) {
                fputcsv($out, [$r['email'], $r['status'], $r['subscribed_at']], ',', '"', '\\');
            }
            fclose($out);
            exit;
        }

        render_admin('admin/newsletter/list', [
            'seo'       => ['title' => 'Newsletter | GameZone Admin', 'noindex' => true],
            'result'    => $result,
            'pageTitle' => 'Newsletter Subscribers',
        ]);
    }

    public static function newsletterAction(): void
    {
        csrf_verify();
        if (($_POST['action'] ?? '') === 'delete') {
            Newsletter::delete((int) ($_POST['id'] ?? 0));
            flash_set('success', 'Subscriber removed.');
        }
        redirect(url('/admin/newsletter'));
    }

    /* -------------------------------- Ads ---------------------------- */

    public static function ads(): void
    {
        render_admin('admin/ads/list', [
            'seo'       => ['title' => 'Ads | GameZone Admin', 'noindex' => true],
            'ads'       => Advertisement::all(),
            'stats'     => Advertisement::stats(),
            'pageTitle' => 'Advertisements',
        ]);
    }

    public static function adAction(): void
    {
        csrf_verify();
        $action = (string) ($_POST['action'] ?? '');

        if ($action === 'delete') {
            Advertisement::delete((int) ($_POST['id'] ?? 0));
            flash_set('success', 'Ad deleted.');
            redirect(url('/admin/ads'));
        }

        $id     = (int) ($_POST['id'] ?? 0);
        $slot   = in_array($_POST['slot'] ?? '', ['header', 'sidebar', 'footer', 'inline'], true)
            ? $_POST['slot'] : 'inline';

        // Only http(s) targets; strip non-http(s) schemes (javascript: etc.)
        $target = trim((string) ($_POST['target_url'] ?? ''));
        if ($target !== '' && !is_safe_url($target)) {
            flash_set('error', 'Ad target URL must start with http:// or https://');
            redirect(url('/admin/ads'));
        }
        // Ad embed code is admin-authored HTML — sanitize before storage.
        $htmlCode = trim((string) ($_POST['html_code'] ?? ''));
        if ($htmlCode !== '') {
            $htmlCode = sanitize_html($htmlCode);
        }

        Advertisement::save([
            'slot'       => $slot,
            'title'      => trim((string) ($_POST['title'] ?? '')) ?: null,
            'image_url'  => trim((string) ($_POST['image_url'] ?? '')) ?: null,
            'target_url' => $target !== '' ? $target : null,
            'html_code'  => $htmlCode !== '' ? $htmlCode : null,
            'start_date' => trim((string) ($_POST['start_date'] ?? '')) ?: null,
            'end_date'   => trim((string) ($_POST['end_date'] ?? '')) ?: null,
            'status'     => isset($_POST['status']) ? 1 : 0,
        ], $id);

        flash_set('success', $id > 0 ? 'Ad updated.' : 'Ad created.');
        redirect(url('/admin/ads'));
    }

    /* ----------------------------- Settings -------------------------- */

    public static function settings(): void
    {
        render_admin('admin/settings/index', [
            'seo'       => ['title' => 'Settings | GameZone Admin', 'noindex' => true],
            'settings'  => SiteSetting::all(),
            'pageTitle' => 'Site Settings & SEO',
        ]);
    }

    public static function saveSettings(): void
    {
        csrf_verify();

        $keys = [
            'site_name', 'site_tagline', 'contact_email',
            'ga4_measurement_id', 'gsc_verification_code', 'tgdb_api_key',
            'meta_default_title', 'meta_default_description', 'og_image',
            'twitter_handle', 'facebook_url', 'instagram_url', 'discord_url', 'youtube_url',
            'footer_copyright', 'games_per_page', 'related_games_count', 'open_source_slugs',
            // Adsterra embed codes — raw on purpose (network scripts), super-admin only
            'adsterra_header', 'adsterra_sidebar', 'adsterra_inline', 'adsterra_footer',
            'adsterra_social_bar', 'adsterra_push', 'adsterra_interstitial',
            // Email delivery (empty smtp_host = PHP mail())
            'mail_from', 'mail_from_name', 'smtp_host', 'smtp_port',
            'smtp_encryption', 'smtp_user', 'smtp_pass',
            // Social login (OAuth)
            'google_client_id', 'google_client_secret',
            'github_client_id', 'github_client_secret',
        ];

        $pairs = [];
        foreach ($keys as $k) {
            if (array_key_exists($k, $_POST)) {
                $pairs[$k] = trim((string) $_POST[$k]);
            }
        }

        // Booleans as 0/1 — ONLY on a full settings-form submit (the hidden
        // marker guards partial saves, which would otherwise force them to 0).
        if (isset($_POST['_settings_form'])) {
            foreach (['newsletter_enabled', 'registration_enabled'] as $k) {
                $pairs[$k] = isset($_POST[$k]) ? '1' : '0';
            }
        }

        SiteSetting::saveMany($pairs);
        flash_set('success', 'Settings saved.');
        redirect(url('/admin/settings'));
    }
}
