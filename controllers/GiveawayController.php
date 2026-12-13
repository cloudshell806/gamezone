<?php

/**
 * Giveaway controller — /free-games hub + claim / alert AJAX endpoints.
 */
class GiveawayController
{
    public static function index(): void
    {
        $active   = Giveaway::active();
        $expired  = Giveaway::expired(9);
        $champions = Giveaway::topClaimers(5);

        // Free-to-play spotlight (official F2P titles from the catalog)
        $f2p = qAll(
            "SELECT title, slug, banner, summary, downloads, avg_rating, rating_count FROM games
             WHERE status = 'published'
             ORDER BY downloads DESC LIMIT 8"
        );

        // Curated "free alternatives" lists (editorial picks from the catalog)
        $alternatives = [
            [
                'title' => '🎮 Open-world games like GTA',
                'note'  => 'Free-roam action without the price tag — all officially free.',
                'slugs' => ['fortnite', 'warframe', 'genshin-impact', 'rocket-league', 'asphalt-9'],
            ],
            [
                'title' => '🔫 Free FPS & shooters',
                'note'  => 'Competitive shooters you can install and play for ₹0.',
                'slugs' => ['valorant', 'counter-strike-2', 'call-of-duty-warzone', 'openarena', 'xonotic', 'krunker'],
            ],
            [
                'title' => '🧠 Free puzzle & brain games',
                'note'  => 'Chill puzzle classics — perfect for a train ride or a break.',
                'slugs' => ['tetris', 'chess-com', 'puzzle-and-dragons', 'candy-crush-saga', 'slither-io'],
            ],
        ];
        $lists = [];
        foreach ($alternatives as $list) {
            $in = implode(',', array_fill(0, count($list['slugs']), '?'));
            $items = qAll(
                "SELECT title, slug, banner, avg_rating, rating_count FROM games
                 WHERE slug IN ($in) AND status = 'published'
                 ORDER BY downloads DESC",
                $list['slugs']
            );
            if ($items) {
                $lists[] = ['title' => $list['title'], 'note' => $list['note'], 'items' => $items];
            }
        }

        render('giveaways/index', [
            'pageTitle'   => 'Free Games Hub — Limited-Time Giveaways & Claim Tracker',
            'pageDesc'    => 'Track every legit100%-off game giveaway — Epic, Steam, GOG and more. Countdowns, official claim links and your personal Free Library.',
            'active'      => $active,
            'expired'     => $expired,
            'f2p'         => $f2p,
            'lists'       => $lists,
            'champions'   => $champions,
            'activeCount' => count($active),
        ]);
    }

    /** POST /giveaway/claim — AJAX: save a giveaway to the user's Free Library. */
    public static function claim(): void
    {
        csrf_verify_api();
        if (!is_logged_in()) {
            json_out(['ok' => false, 'error' => 'Please log in to save giveaways to your Free Library.'], 401);
        }
        $id = (int) ($_POST['giveaway_id'] ?? 0);
        $r  = Giveaway::claim($id, (int) current_user()['id']);
        json_out($r ? ['ok' => true, 'claimed' => 1, 'count' => $r['count']] : ['ok' => false, 'error' => 'Giveaway not found'], $r['ok'] ? 200 : 404);
    }

    /** POST /giveaway/alert — AJAX: "notify me when [game] goes free". */
    public static function alert(): void
    {
        csrf_verify_api();
        $title = (string) ($_POST['game_title'] ?? '');
        $email = trim((string) ($_POST['email'] ?? ''));
        $me    = is_logged_in() ? current_user() : null;
        $userId = $me ? (int) $me['id'] : null;
        if ($me !== null && $email === '') {
            $email = $me['email'] ?? '';
        }
        $err = PriceAlert::request($title, $email, $userId);
        if ($err !== null) {
            json_out(['ok' => false, 'error' => $err], 422);
        }
        json_out(['ok' => true, 'message' => "Alert saved — we'll email you when \"{$title}\" goes free!"]);
    }
}
