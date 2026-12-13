<?php
/**
 * =====================================================================
 *  GAMEZONE - Admin: games + categories management
 *  File: controllers/AdminGameController.php
 * =====================================================================
 */

declare(strict_types=1);

class AdminGameController
{
    /* ------------------------------ Games ---------------------------- */

    public static function index(): void
    {
        $status = in_array($_GET['status'] ?? '', ['published', 'draft', 'archived', 'all'], true)
            ? $_GET['status'] : 'all';
        $q      = trim((string) ($_GET['q'] ?? ''));
        $page   = max(1, (int) ($_GET['page'] ?? 1));

        $filters = [];
        if ($status !== 'all') { $filters['status'] = $status; }
        if ($q !== '')         { $filters['q'] = $q; }

        $result = Game::list($filters, $page, 15, 'latest');

        render_admin('admin/games/list', [
            'seo'       => ['title' => 'Games | GameZone Admin', 'noindex' => true],
            'result'    => $result,
            'status'    => $status,
            'q'         => $q,
            'pageTitle' => 'Manage Games',
        ]);
    }

    public static function form(int $id = 0): void
    {
        $game = $id > 0 ? Game::getById($id) : null;
        if ($id > 0 && !$game) {
            flash_set('error', 'Game not found.');
            redirect(url('/admin/games'));
        }

        $categories = Category::allForAdmin();
        $links = $game ? Game::linksOf((int) $game['id'], false) : [];
        $screenshots = $game ? Game::screenshotsOf((int) $game['id']) : [];
        $catIds = [];
        if ($game) {
            foreach (Game::categoriesOf((int) $game['id']) as $c) {
                $catIds[] = (int) $c['id'];
            }
        }

        render_admin('admin/games/form', [
            'seo'        => ['title' => ($id ? 'Edit' : 'Add') . ' Game | GameZone Admin', 'noindex' => true],
            'game'       => $game,
            'categories' => $categories,
            'catIds'     => $catIds,
            'links'      => $links,
            'screenshots'=> $screenshots,
            'pageTitle'  => $id ? 'Edit Game: ' . $game['title'] : 'Add New Game',
        ]);
    }


    /** Keep only http(s) URLs; empty string = no affiliate CTA. */
    private static function cleanAffiliateUrl(string $url): ?string
    {
        $url = trim($url);
        if ($url === '') {
            return null;
        }
        if (mb_strlen($url) > 500 || !is_safe_url($url)) {
            return null;
        }
        return $url;
    }

    /* ================================================================ */
    public static function save(): void
    {
        csrf_verify();
        $id = (int) ($_POST['id'] ?? 0);

        $title = trim((string) ($_POST['title'] ?? ''));
        if ($title === '') {
            flash_set('error', 'Game title is required.');
            redirect(url($id > 0 ? '/admin/games/edit?id=' . $id : '/admin/games/add'));
        }

        $slug = trim((string) ($_POST['slug'] ?? ''));
        $slug = $slug !== '' ? slugify($slug) : slugify($title);
        if (Game::existsSlug($slug, $id)) {
            $slug .= '-' . substr(md5((string) time()), 0, 4);
        }

        $data = [
            'title'               => mb_substr($title, 0, 150),
            'slug'                => $slug,
            'summary'             => trim((string) ($_POST['summary'] ?? '')),
            'description'         => trim((string) ($_POST['description'] ?? '')),
            'developer'           => trim((string) ($_POST['developer'] ?? '')) ?: null,
            'publisher'           => trim((string) ($_POST['publisher'] ?? '')) ?: null,
            'release_date'        => trim((string) ($_POST['release_date'] ?? '')) ?: null,
            'platforms'           => implode(',', array_filter(array_map(
                'trim', explode(',', (string) ($_POST['platforms'] ?? 'pc'))
            ))),
            'version'             => trim((string) ($_POST['version'] ?? '')) ?: null,
            'file_size'           => trim((string) ($_POST['file_size'] ?? '')) ?: null,
            'languages'           => trim((string) ($_POST['languages'] ?? '')) ?: null,
            'sys_req_min'         => trim((string) ($_POST['sys_req_min'] ?? '')) ?: null,
            'sys_req_rec'         => trim((string) ($_POST['sys_req_rec'] ?? '')) ?: null,
            'install_instructions'=> trim((string) ($_POST['install_instructions'] ?? '')) ?: null,
            'is_featured'         => isset($_POST['is_featured']) ? 1 : 0,
            'is_trending'         => isset($_POST['is_trending']) ? 1 : 0,
            'status'              => in_array($_POST['status'] ?? '', ['published', 'draft', 'archived'], true)
                ? $_POST['status'] : 'draft',
            'meta_title'          => trim((string) ($_POST['meta_title'] ?? '')) ?: null,
            'meta_description'    => trim((string) ($_POST['meta_description'] ?? '')) ?: null,
            'affiliate_url'       => self::cleanAffiliateUrl((string) ($_POST['affiliate_url'] ?? '')),
        ];

        // Validate required content
        if (mb_strlen($data['summary']) < 20 || mb_strlen($data['description']) < 50) {
            flash_set('error', 'Summary (min 20 chars) and description (min 50 chars) are required.');
            redirect(url($id > 0 ? '/admin/games/edit?id=' . $id : '/admin/games/add'));
        }

        // Image uploads (fall back to posted existing paths)
        foreach ([['logo', 'logo'], ['banner', 'banner']] as [$field, $key]) {
            if (!empty($_FILES[$field]['name'])) {
                $path = store_upload($_FILES[$field], 'games');
                if ($path) {
                    $data[$key] = $path;
                } else {
                    flash_set('error', 'Upload failed for ' . $field . ' (JPG/PNG/WEBP max 5MB).');
                    redirect(url($id > 0 ? '/admin/games/edit?id=' . $id : '/admin/games/add'));
                }
            } else {
                $data[$key] = trim((string) ($_POST[$key . '_existing'] ?? '')) ?: null;
            }
        }

        $gameId = Game::save($data, $id);

        // Category pivots
        $catIds = array_map('intval', (array) ($_POST['categories'] ?? []));
        Game::syncCategories($gameId, $catIds);

        // Download links (repeatable rows from the form)
        $labels = (array) ($_POST['link_label'] ?? []);
        $urls   = (array) ($_POST['link_url'] ?? []);
        $types  = (array) ($_POST['link_type'] ?? []);
        $linkRows = [];
        foreach ($urls as $i => $u) {
            if (!is_safe_url((string) $u)) {
                continue; // block javascript:/data: and other non-http(s) schemes
            }
            $linkRows[] = [
                'label'       => $labels[$i] ?? 'Official Download',
                'url'         => trim((string) $u),
                'source_type' => in_array($types[$i] ?? '', ['official_store', 'developer', 'platform', 'authorized'], true)
                    ? $types[$i] : 'developer',
                'file_type'   => trim((string) ($_POST['link_filetype'][$i] ?? '')) ?: null,
                'file_size'   => trim((string) ($_POST['link_filesize'][$i] ?? '')) ?: null,
            ];
        }
        Game::syncLinks($gameId, $linkRows);

        // Screenshot uploads (multiple)
        if (!empty($_FILES['screenshots']['name'][0])) {
            foreach ((array) $_FILES['screenshots']['name'] as $i => $name) {
                $fake = [
                    'name' => $name,
                    'tmp_name' => $_FILES['screenshots']['tmp_name'][$i],
                    'error'    => $_FILES['screenshots']['error'][$i],
                    'size'     => $_FILES['screenshots']['size'][$i],
                ];
                $path = store_upload($fake, 'games');
                if ($path) {
                    q(
                        'INSERT INTO game_screenshots (game_id, type, url, alt_text, sort_order) VALUES (?, "image", ?, ?, ?)',
                        [$gameId, $path, $data['title'] . ' screenshot', 10 + $i]
                    );
                }
            }
        }

        flash_set('success', $id > 0 ? 'Game updated.' : 'Game created.');
        redirect(url('/admin/games/edit?id=' . $gameId));
    }

    public static function delete(): void
    {
        csrf_verify();
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            Game::delete($id);
            flash_set('success', 'Game deleted (along with links, screenshots and reviews).');
        }
        redirect(url('/admin/games'));
    }

    /* --------------------------- Categories -------------------------- */

    public static function categories(): void
    {
        render_admin('admin/categories/list', [
            'seo'        => ['title' => 'Categories | GameZone Admin', 'noindex' => true],
            'categories' => Category::allForAdmin(),
            'pageTitle'  => 'Manage Categories',
        ]);
    }

    public static function saveCategory(): void
    {
        csrf_verify();
        $action = (string) ($_POST['action'] ?? '');

        if ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            Category::delete($id);
            flash_set('success', 'Category deleted.');
            redirect(url('/admin/categories'));
        }

        $id   = (int) ($_POST['id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        if ($name === '') {
            flash_set('error', 'Category name is required.');
            redirect(url('/admin/categories'));
        }

        $slug = trim((string) ($_POST['slug'] ?? ''));
        $slug = $slug !== '' ? slugify($slug) : slugify($name);
        if (Category::existsSlug($slug, $id)) {
            $slug .= '-' . substr(md5((string) time()), 0, 4);
        }

        Category::save([
            'name'             => mb_substr($name, 0, 80),
            'slug'             => $slug,
            'description'      => trim((string) ($_POST['description'] ?? '')) ?: null,
            'icon'             => trim((string) ($_POST['icon'] ?? '')) ?: 'bi-joystick',
            'color'            => trim((string) ($_POST['color'] ?? '')) ?: '#39ff14',
            'meta_title'       => trim((string) ($_POST['meta_title'] ?? '')) ?: null,
            'meta_description' => trim((string) ($_POST['meta_description'] ?? '')) ?: null,
            'sort_order'       => (int) ($_POST['sort_order'] ?? 0),
            'status'           => isset($_POST['status']) ? 1 : 0,
        ], $id);

        flash_set('success', $id > 0 ? 'Category updated.' : 'Category created.');
        redirect(url('/admin/categories'));
    }
}
