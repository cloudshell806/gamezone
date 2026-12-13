<?php
/**
 * =====================================================================
 *  GAMEZONE - Download & Install guide
 *  Public page: the legal way to download and install free games.
 *  File: controllers/InstallController.php
 * =====================================================================
 */

declare(strict_types=1);

class InstallController
{
    public static function index(): void
    {
        render('install/index', [
            'seo' => [
                'title'       => 'Download & Install Legal Free Games | ' . SITE_NAME,
                'description' => 'The official, legal way to download and install free games — official stores, authorized platforms, PC, Android and browser. No pirate files, no random installers.',
                'path'        => '/install',
            ],
        ]);
    }
}
