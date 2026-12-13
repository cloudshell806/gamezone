<?php
/**
 * =====================================================================
 *  GAMEZONE - User dashboard (profile, wishlist, history, reviews)
 *  File: controllers/ProfileController.php
 * =====================================================================
 */

declare(strict_types=1);

class ProfileController
{
    public static function index(): void
    {
        require_login();

        $me   = current_user();
        $tab  = preg_replace('/[^a-z]/', '', $_GET['tab'] ?? 'overview') ?: 'overview';
        if (!in_array($tab, ['overview', 'wishlist', 'history', 'reviews', 'settings', 'library'], true)) {
            $tab = 'overview';
        }

        $stats   = User::stats((int) $me['id']);
        $wishlist = $history = $myReviews = $library = [];

        if ($tab === 'library' || $tab === 'overview') {
            $library = Giveaway::libraryFor((int) $me['id']);
        }

        if ($tab === 'wishlist' || $tab === 'overview') {
            $wishlist = User::wishlistGames((int) $me['id']);
        }
        if ($tab === 'history' || $tab === 'overview') {
            $history = User::downloadHistory((int) $me['id']);
        }
        if ($tab === 'reviews' || $tab === 'overview') {
            $myReviews = qAll(
                'SELECT r.*, g.title AS game_title, g.slug AS game_slug
                   FROM reviews r JOIN games g ON g.id = r.game_id
                  WHERE r.user_id = ? ORDER BY r.created_at DESC',
                [$me['id']]
            );
        }

        render('profile/index', [
            'seo' => [
                'title'       => 'My Profile - ' . $me['username'] . ' | ' . SITE_NAME,
                'description' => 'Manage your GameZone profile, wishlist, download history and reviews.',
                'path'        => '/profile',
                'noindex'     => true,
            ],
            'me'        => $me,
            'tab'       => $tab,
            'stats'     => $stats,
            'wishlist'  => $wishlist,
            'history'   => $history,
            'myReviews' => $myReviews,
            'library'   => $library,
        ]);
    }

    /** POST /wishlist  (AJAX JSON toggle) */
    public static function toggleWishlist(): void
    {
        if (!is_logged_in()) {
            json_out(['ok' => false, 'error' => 'Please log in first.'], 401);
        }
        csrf_verify_api();

        $gameId = (int) ($_POST['game_id'] ?? 0);
        $game   = $gameId > 0 ? Game::getById($gameId) : null;
        if (!$game) {
            json_out(['ok' => false, 'error' => 'Game not found.'], 404);
        }

        $added = User::toggleWishlist((int) current_user()['id'], $gameId);
        json_out([
            'ok'      => true,
            'added'   => $added,
            'message' => $added ? 'Added to your wishlist!' : 'Removed from your wishlist.',
        ]);
    }

    /** POST /profile/settings - update profile (bio + avatar). */
    public static function updateSettings(): void
    {
        require_login();
        csrf_verify();

        $bio    = mb_substr(trim((string) ($_POST['bio'] ?? '')), 0, 255);
        $avatar = null;
        if (!empty($_FILES['avatar']['name'])) {
            $avatar = store_upload($_FILES['avatar'], 'avatars');
            if ($avatar === null) {
                flash_set('error', 'Avatar upload failed (use JPG/PNG/WEBP up to 5 MB).');
                redirect(url('/profile') . '?tab=settings');
            }
        }
        User::updateProfile((int) current_user()['id'], $bio, $avatar);
        flash_set('success', 'Profile updated.');
        redirect(url('/profile') . '?tab=settings');
    }
}
