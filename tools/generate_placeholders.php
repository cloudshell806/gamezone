<?php
/**
 * =====================================================================
 *  GAMEZONE - Placeholder art generator (GD)
 *  Creates banners, logos, screenshots, blog covers and ad creatives
 *  so the site looks complete without external image hosting.
 *
 *  Run:  php tools/generate_placeholders.php
 * =====================================================================
 */

declare(strict_types=1);
error_reporting(E_ALL & ~E_DEPRECATED);

$root = dirname(__DIR__);
$dirs = [
    $root . '/assets/images/games',
    $root . '/assets/images/blog',
    $root . '/assets/images/ads',
];
foreach ($dirs as $d) {
    if (!is_dir($d)) mkdir($d, 0775, true);
}

/* ---------- Try to fetch a display TTF for nicer typography --------- */
$ttf = $root . '/tools/ChakraPetch-Bold.ttf';
if (!file_exists($ttf)) {
    $candidates = [
        'https://raw.githubusercontent.com/google/fonts/main/ofl/chakrapetch/ChakraPetch-Bold.ttf',
        'https://raw.githubusercontent.com/google/fonts/main/ofl/orbitron/Orbitron%5Bwght%5D.ttf',
    ];
    foreach ($candidates as $url) {
        $data = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 20]]));
        if ($data && strlen($data) > 10000) {
            file_put_contents($ttf, $data);
            echo "Font downloaded: " . basename($url) . "\n";
            break;
        }
    }
}
$hasTtf = file_exists($ttf);

/* --------------------------- Palette --------------------------------- */
$palettes = [
    ['#07090f', '#0e1a12', '#39ff14'],  // green
    ['#0a0714', '#170f2b', '#a855f7'],  // purple
    ['#050f14', '#0b2230', '#22d3ee'],  // cyan
    ['#14050f', '#2b0f22', '#f472b6'],  // pink
    ['#0f0f05', '#23230b', '#facc15'],  // amber
];

function hex2rgb(string $hex): array
{
    $hex = ltrim($hex, '#');
    return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
}

function mixc(array $a, array $b, float $t): array
{
    return [
        (int) round($a[0] + ($b[0] - $a[0]) * $t),
        (int) round($a[1] + ($b[1] - $a[1]) * $t),
        (int) round($a[2] + ($b[2] - $a[2]) * $t),
    ];
}

function cstr(array $c)
{
    return imagecolorallocate($GLOBALS['im'], $c[0], $c[1], $c[2]);
}

/** Diagonal gradient + glow blobs + grid texture */
function draw_bg(int $w, int $h, array $pal, int $seed): void
{
    global $im;
    [$dark, $mid, $accent] = $pal;
    $c1 = hex2rgb($dark);
    $c2 = hex2rgb($mid);

    for ($y = 0; $y < $h; $y++) {
        for ($x = 0; $x < $w; $x += 4) { // 4px bands = fast enough
            $t = (($x / $w) + ($y / $h)) / 2;
            $c = mixc($c1, $c2, min(1, max(0, $t)));
            $col = imagecolorallocate($im, $c[0], $c[1], $c[2]);
            imagefilledrectangle($im, $x, $y, min($x + 3, $w - 1), $y, $col);
        }
    }

    $acc = hex2rgb($accent);
    mt_srand($seed);
    // glow blobs
    for ($i = 0; $i < 3; $i++) {
        $cx = mt_rand(0, $w);
        $cy = mt_rand(0, $h);
        $r  = (int) (min($w, $h) * mt_rand(30, 60) / 100);
        for ($step = $r; $step > 0; $step -= max(2, intdiv($r, 18))) {
            $alpha = 92 - (int) (86 * ($step / $r));
            $col = imagecolorallocatealpha($im, $acc[0], $acc[1], $acc[2], $alpha);
            imagefilledellipse($im, $cx, $cy, $step * 2, $step * 2, $col);
        }
    }
    // grid lines
    $grid = imagecolorallocatealpha($im, 255, 255, 255, 118);
    for ($x = 0; $x < $w; $x += 48) {
        imageline($im, $x, 0, $x, $h, $grid);
    }
    for ($y = 0; $y < $h; $y += 48) {
        imageline($im, 0, $y, $w, $y, $grid);
    }
    // dark vignette bottom
    for ($y = (int) ($h * 0.55); $y < $h; $y++) {
        $a = (int) (96 * (($y - $h * 0.55) / ($h * 0.45)));
        $a = max(0, min(96, $a));
        $col = imagecolorallocatealpha($im, 0, 0, 0, 127 - $a);
        imageline($im, 0, $y, $w, $y, $col);
    }
}

function fit_text(string $text, int $maxW, int $size, string $ttf): int
{
    $s = $size;
    while ($s > 12 && imagettfbbox($s, 0, $ttf, $text)[2] > $maxW) {
        $s -= 2;
    }
    return $s;
}

function center_text(string $text, int $cx, int $y, int $size, array $color, string $ttf, bool $shadow = true): void
{
    global $im;
    $box = imagettfbbox($size, 0, $ttf, $text);
    $w = $box[2] - $box[0];
    $x = $cx - intdiv($w, 2);
    if ($shadow) {
        $sh = imagecolorallocatealpha($im, 0, 0, 0, 40);
        imagettftext($im, $size, 0, $x + 3, $y + 3, $sh, $ttf, $text);
    }
    imagettftext($im, $size, 0, $x, $y, cstr($color), $ttf, $text);
}

/** Fallback when no TTF is available */
function center_text_basic(string $text, int $cx, int $y, int $size, array $color): void
{
    global $im;
    $w = imagefontwidth($size) * strlen($text);
    imagestring($im, $size, $cx - intdiv($w, 2), $y, $text, cstr($color));
}

/* ------------------------ Load game rows ----------------------------- */
$pdo = new PDO(
    'mysql:host=127.0.0.1;port=3306;dbname=gamezone;charset=utf8mb4',
    'root', '',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$games = $pdo->query('SELECT id, slug, title, summary FROM games ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
$blogs = $pdo->query('SELECT slug, title FROM blog_posts ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);

$accentFor = function (string $seed) use ($palettes): array {
    $n = 0;
    for ($i = 0; $i < strlen($seed); $i++) $n += ord($seed[$i]);
    return $palettes[$n % count($palettes)];
};

$made = 0;

foreach ($games as $g) {
    $pal   = $accentFor($g['slug']);
    $title = $g['title'];

    /* Banner 640x360 */
    $im = imagecreatetruecolor(640, 360);
    draw_bg(640, 360, $pal, crc32($g['slug']));
    if ($hasTtf) {
        $size = fit_text($title, 560, 52, $ttf);
        center_text($title, 320, 190, $size, [255, 255, 255], $ttf);
        center_text('GAMEZONE', 320, 330, 18, hex2rgb($pal[2]), $ttf, false);
    } else {
        center_text_basic($title, 320, 160, 5, [255, 255, 255]);
    }
    imagejpeg($im, $root . '/assets/images/games/' . $g['slug'] . '-banner.jpg', 88);
    imagedestroy($im);
    $made++;

    /* Logo 160x160 */
    $im = imagecreatetruecolor(160, 160);
    draw_bg(160, 160, $pal, crc32($g['slug'] . 'logo'));
    $initial = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $title)[0] ?? 'G');
    if ($hasTtf) {
        center_text($initial, 80, 112, 84, [255, 255, 255], $ttf);
    } else {
        center_text_basic($initial, 80, 70, 5, [255, 255, 255]);
    }
    imagepng($im, $root . '/assets/images/games/' . $g['slug'] . '-logo.png');
    imagedestroy($im);
    $made++;

    /* Screenshots x2 */
    foreach ([1, 2] as $n) {
        $im = imagecreatetruecolor(640, 360);
        $pal2 = $n === 1 ? $pal : $palettes[(array_search($pal, $palettes) + 2) % count($palettes)];
        draw_bg(640, 360, $pal2, crc32($g['slug'] . 'shot' . $n));
        // fake HUD: bars & shapes to look "gameplay-ish"
        $hud = imagecolorallocatealpha($im, 255, 255, 255, 70);
        imagefilledrectangle($im, 24, 24, 24 + mt_rand(120, 220), 40, $hud);       // health bar
        imagefilledrectangle($im, 24, 46, 24 + mt_rand(60, 160), 56, $hud);        // mana bar
        imagefilledellipse($im, 320, 300, 46, 46, imagecolorallocatealpha($im, 0, 0, 0, 70)); // crosshair area
        imageline($im, 300, 300, 340, 300, imagecolorallocate($im, 255, 255, 255));
        imageline($im, 320, 280, 320, 320, imagecolorallocate($im, 255, 255, 255));
        imagefilledrectangle($im, 560, 300, 616, 336, imagecolorallocatealpha($im, 255, 255, 255, 80)); // ammo
        if ($hasTtf) {
            center_text($title, 320, 180, fit_text($title, 520, 40, $ttf), [255, 255, 255], $ttf);
            $label = 'SCREENSHOT ' . $n;
            $box = imagettfbbox(14, 0, $ttf, $label);
            imagettftext($im, 14, 0, 640 - ($box[2] - $box[0]) - 16, 344, cstr(hex2rgb($pal2[2])), $ttf, $label);
        }
        imagejpeg($im, $root . '/assets/images/games/' . $g['slug'] . '-shot' . $n . '.jpg', 86);
        imagedestroy($im);
        $made++;
    }
}

/* --------------------------- Blog covers ----------------------------- */
foreach ($blogs as $b) {
    $pal = $accentFor($b['slug']);
    $im = imagecreatetruecolor(640, 360);
    draw_bg(640, 360, $pal, crc32($b['slug']));
    if ($hasTtf) {
        // wrap title into <= 2 lines
        $words = explode(' ', $b['title']);
        $lines = ['', ''];
        foreach ($words as $w) {
            $idx = strlen($lines[1]) > 0 ? 1 : 0;
            if (strlen($lines[$idx] . ' ' . $w) > 34 && $idx === 0) $idx = 1;
            $lines[$idx] = trim($lines[$idx] . ' ' . $w);
        }
        $longest = strlen($lines[0]) >= strlen($lines[1]) ? $lines[0] : $lines[1];
        $s = fit_text($longest !== '' ? $longest : $b['title'], 560, 34, $ttf);
        center_text($lines[0] ?: $b['title'], 320, 170, $s, [255, 255, 255], $ttf);
        if ($lines[1]) center_text($lines[1], 320, 170 + $s + 12, $s, [255, 255, 255], $ttf);
        center_text('GAMEZONE BLOG', 320, 330, 16, hex2rgb($pal[2]), $ttf, false);
    } else {
        center_text_basic($b['title'], 320, 160, 4, [255, 255, 255]);
    }
    imagejpeg($im, $root . '/assets/images/blog/' . $b['slug'] . '.jpg', 88);
    imagedestroy($im);
    $made++;
}
/* default blog image */
$im = imagecreatetruecolor(640, 360);
draw_bg(640, 360, $palettes[0], 42);
if ($hasTtf) center_text('GAMEZONE NEWS', 320, 200, 42, [255, 255, 255], $ttf);
imagejpeg($im, $root . '/assets/images/blog/default.jpg', 88);
imagedestroy($im);
$made++;

/* ----------------------------- Ads ---------------------------------- */
$im = imagecreatetruecolor(728, 90);
draw_bg(728, 90, $palettes[2], 7);
if ($hasTtf) center_text('PREMIUM GEAR - LEVEL UP YOUR SETUP', 364, 56, 24, [255, 255, 255], $ttf);
imagejpeg($im, $root . '/assets/images/ads/leaderboard.jpg', 88);
imagedestroy($im);

$im = imagecreatetruecolor(300, 250);
draw_bg(300, 250, $palettes[1], 11);
if ($hasTtf) {
    center_text('WEEKEND', 150, 110, 34, [255, 255, 255], $ttf);
    center_text('GAME SALE', 150, 156, 34, hex2rgb($palettes[1][2]), $ttf);
}
imagejpeg($im, $root . '/assets/images/ads/square.jpg', 88);
imagedestroy($im);
$made += 2;

/* --------------------------- OG default ----------------------------- */
$im = imagecreatetruecolor(1200, 630);
draw_bg(1200, 630, $palettes[0], 99);
if ($hasTtf) {
    center_text('GAMEZONE', 600, 300, 96, [255, 255, 255], $ttf);
    center_text('ULTIMATE GAMING DOWNLOAD WEBSITE', 600, 360, 30, hex2rgb($palettes[0][2]), $ttf, false);
}
imagejpeg($im, $root . '/assets/images/og-default.jpg', 90);
imagedestroy($im);
$made++;

/* --------------------------- Favicon -------------------------------- */
$favicon = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48">
  <defs><linearGradient id="g" x1="0" y1="0" x2="48" y2="48">
    <stop offset="0" stop-color="#39ff14"/><stop offset="1" stop-color="#a855f7"/>
  </linearGradient></defs>
  <rect width="48" height="48" rx="12" fill="#07090f"/>
  <path d="M14 10h20c6 0 10 4.5 11 10.5l2.2 12.2C47.8 38.5 44 43 38.5 43c-3.6 0-6.4-2-8.5-4.6l-2.3-2.8h-13l-2.3 2.8C18.4 41 15.6 43 12 43 6.5 43 2.7 38.5 3.8 32.7L6 20.5C6.9 14.5 8.5 10 14 10z" fill="url(#g)"/>
  <rect x="14" y="19" width="8" height="3" rx="1.5" fill="#07090f"/>
  <rect x="16.5" y="16.5" width="3" height="8" rx="1.5" fill="#07090f"/>
  <circle cx="31" cy="19.5" r="2" fill="#07090f"/>
  <circle cx="35" cy="23.5" r="2" fill="#07090f"/>
</svg>
SVG;
file_put_contents($root . '/assets/images/favicon.svg', $favicon);
$made++;

echo "Generated {$made} images. Done.\n";
