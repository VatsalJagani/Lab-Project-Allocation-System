<?php
/*
 * Picture code shown after a wrong password. Each code works once.
 */

declare(strict_types=1);

require dirname(__DIR__) . '/includes/bootstrap.php';

$letters = 'abcdefghjkmnpqrstuvwxyz'; // no i, l or o, which look like 1 and 0
$code = '';
for ($i = 0; $i < 5; $i++) {
    $code .= $letters[random_int(0, strlen($letters) - 1)];
}
$_SESSION['code'] = $code;

header('Content-Type: image/png');
header('Cache-Control: no-store');

$im = imagecreate(100, 30);
imagecolorallocate($im, 230, 230, 230); // background
$ink = imagecolorallocate($im, 20, 20, 20);
$noise = imagecolorallocate($im, 160, 160, 160);
for ($i = 0; $i < 4; $i++) {
    imageline($im, random_int(0, 99), random_int(0, 29), random_int(0, 99), random_int(0, 29), $noise);
}
imagettftext($im, 20, 0, 10, 25, $ink, __DIR__ . '/KGMakesYouStronger.ttf', $code);
imagepng($im);
