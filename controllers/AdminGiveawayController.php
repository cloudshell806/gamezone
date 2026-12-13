<?php

/**
 * AdminGiveawayController — giveaway CRUD + price-alert inbox.
 */
class AdminGiveawayController
{
    /* --------------------------- Giveaways -------------------------- */

    public static function index(): void
    {
        render_admin('admin/giveaways/list', [
            'seo'     => ['title' => 'Giveaways'],
            'items'   => Giveaway::all(),
            'live'    => Giveaway::activeCount(),
        ]);
    }

    public static function form(int $id = 0): void
    {
        $item = $id > 0 ? Giveaway::find($id) : null;
        if ($id > 0 && !$item) {
            flash_set('error', 'Giveaway not found.');
            redirect(url('/admin/giveaways'));
        }
        render_admin('admin/giveaways/form', [
            'seo'  => ['title' => $item ? 'Edit Giveaway' : 'New Giveaway'],
            'item' => $item,
            'games' => qAll("SELECT id, title, slug FROM games WHERE status='published' ORDER BY title"),
        ]);
    }

    public static function save(): void
    {
        csrf_verify_api();
        $id   = (int) ($_POST['id'] ?? 0);
        $data = [
            'title'         => trim((string) ($_POST['title'] ?? '')),
            'game_name'     => trim((string) ($_POST['game_name'] ?? '')),
            'description'   => trim((string) ($_POST['description'] ?? '')) ?: null,
            'image_url'     => trim((string) ($_POST['image_url'] ?? '')) ?: null,
            'claim_url'     => trim((string) ($_POST['claim_url'] ?? '')),
            'store'         => trim((string) ($_POST['store'] ?? 'Other')) ?: 'Other',
            'regular_price' => trim((string) ($_POST['regular_price'] ?? '')) ?: null,
            'start_date'    => (string) ($_POST['start_date'] ?? '') ?: null,
            'end_date'      => (string) ($_POST['end_date'] ?? '') ?: null,
            'game_slug'     => (string) ($_POST['game_slug'] ?? '') ?: null,
            'status'        => isset($_POST['status']) ? 1 : 0,
        ];

        if ($data['title'] === '' || $data['game_name'] === '' || $data['claim_url'] === '') {
            flash_set('error', 'Title, game name and claim URL are required.');
            redirect(url('/admin/giveaways/edit?id=' . $id));
        }
        if (!is_safe_url($data['claim_url'])) {
            flash_set('error', 'Claim URL must be a valid http(s) link to the official store.');
            redirect(url('/admin/giveaways/edit?id=' . $id));
        }

        if ($id > 0) {
            Giveaway::update($id, $data);
            flash_set('success', 'Giveaway updated.');
        } else {
            Giveaway::create($data);
            flash_set('success', 'Giveaway created.');
        }
        redirect(url('/admin/giveaways'));
    }

    public static function delete(): void
    {
        csrf_verify_api();
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            Giveaway::delete($id);
            flash_set('success', 'Giveaway deleted.');
        }
        redirect(url('/admin/giveaways'));
    }

    /* -------------------------- Price alerts ------------------------ */

    public static function alerts(): void
    {
        render_admin('admin/alerts/list', [
            'seo'     => ['title' => 'Price Alerts'],
            'items'   => PriceAlert::all(),
            'pending' => PriceAlert::pendingCount(),
        ]);
    }

    public static function alertAction(): void
    {
        csrf_verify_api();
        $action = (string) ($_POST['action'] ?? '');
        $id     = (int) ($_POST['id'] ?? 0);

        if ($action === 'export') {
            $csv = PriceAlert::exportCsv();
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="price-alerts-' . date('Ymd') . '.csv"');
            echo $csv;
            exit;
        }
        if ($action === 'notify' && $id > 0) {
            PriceAlert::markNotified($id);
            flash_set('success', 'Marked as notified.');
        }
        if ($action === 'delete' && $id > 0) {
            PriceAlert::delete($id);
            flash_set('success', 'Alert deleted.');
        }
        if ($action === 'notify_all') {
            db()->exec("UPDATE price_alerts SET status = 2 WHERE status = 1");
            flash_set('success', 'All pending alerts marked as notified.');
        }
        redirect(url('/admin/alerts'));
    }
}
