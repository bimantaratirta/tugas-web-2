<?php
require_once __DIR__ . '/../includes/auth.php';

$chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
$text  = '';
for ($i = 0; $i < 5; $i++) {
    $text .= $chars[random_int(0, strlen($chars) - 1)];
}
$_SESSION['captcha_text'] = $text;

$w = 170; $h = 52;
$img = imagecreatetruecolor($w, $h);
$bg  = imagecolorallocate($img, 244, 245, 241);
imagefill($img, 0, 0, $bg);

for ($i = 0; $i < 6; $i++) {
    $c = imagecolorallocate($img, random_int(150, 205), random_int(150, 205), random_int(150, 205));
    imageline($img, random_int(0, $w), random_int(0, $h), random_int(0, $w), random_int(0, $h), $c);
}
for ($i = 0; $i < 5; $i++) {
    $c = imagecolorallocate($img, random_int(15, 70), random_int(60, 110), random_int(30, 75));
    imagestring($img, 5, 16 + $i * 29, random_int(6, 26), $text[$i], $c);
}
for ($i = 0; $i < 130; $i++) {
    $c = imagecolorallocate($img, random_int(120, 220), random_int(120, 220), random_int(120, 220));
    imagesetpixel($img, random_int(0, $w - 1), random_int(0, $h - 1), $c);
}

header('Content-Type: image/png');
header('Cache-Control: no-store');
imagepng($img);
imagedestroy($img);
