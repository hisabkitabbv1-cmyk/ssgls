<?php

// [Hisabkitabb feature v1] Rasterizes the HisabKitabb mark into favicon PNGs.

function hexc(string $h): array
{
    return [hexdec(substr($h, 0, 2)), hexdec(substr($h, 2, 2)), hexdec(substr($h, 4, 2))];
}
function mix(array $a, array $b, float $t): array
{
    return [(int) ($a[0] + ($b[0] - $a[0]) * $t), (int) ($a[1] + ($b[1] - $a[1]) * $t), (int) ($a[2] + ($b[2] - $a[2]) * $t)];
}

// Points in LogoTile.vue's 48-space, scaled onto the canvas: the tile's own
// 0.8-scale-about-centre transform, then one unit = $u pixels.
function PT(array $p, float $u): array
{
    return [(($p[0] - 24) * 0.8 + 23) * $u, (($p[1] - 24) * 0.8 + 24) * $u];
}

function qbez(array $p0, array $c, array $p1, int $n = 40): array
{
    $pts = [];
    for ($i = 0; $i <= $n; $i++) {
        $t = $i / $n;
        $u = 1 - $t;
        $pts[] = [$u * $u * $p0[0] + 2 * $u * $t * $c[0] + $t * $t * $p1[0], $u * $u * $p0[1] + 2 * $u * $t * $c[1] + $t * $t * $p1[1]];
    }

    return $pts;
}

function bookOutline(float $u): array
{
    return array_merge(
        qbez(PT([24, 15.5], $u), PT([19, 11.5], $u), PT([12.5, 12.3], $u)),
        [PT([12.5, 31.8], $u)],
        qbez(PT([12.5, 31.8], $u), PT([19, 31], $u), PT([24, 34.2], $u)),
        qbez(PT([24, 34.2], $u), PT([29, 31], $u), PT([35.5, 31.8], $u)),
        [PT([35.5, 12.3], $u)],
        qbez(PT([35.5, 12.3], $u), PT([29, 11.5], $u), PT([24, 15.5], $u))
    );
}

function canvas(int $size): array
{
    $SS = 4;
    $C = $size * $SS;
    $img = imagecreatetruecolor($C, $C);
    imagesavealpha($img, true);
    $transparent = imagecolorallocatealpha($img, 0, 0, 0, 127);
    imagealphablending($img, false);
    imagefilledrectangle($img, 0, 0, $C, $C, $transparent);
    imagealphablending($img, true);
    imageantialias($img, true);

    return [$img, $C];
}

function finish(GdImage $img, int $C, int $size): GdImage
{
    $out = imagecreatetruecolor($size, $size);
    imagesavealpha($out, true);
    imagealphablending($out, false);
    imagecopyresampled($out, $img, 0, 0, 0, 0, $size, $size, $C, $C);

    return $out;
}

function drawMark(int $size, bool $flatten): GdImage
{
    [$img, $C] = canvas($size);
    $u = $C / 48;

    $g1 = hexc('5b4be6');
    $g2 = hexc('2a2175');
    $ramp = [];
    $r = 11 * $u;
    $half = $C / 2;
    for ($y = 0; $y < $C; $y++) {
        $dy = abs($y - $half);
        if ($dy <= $half - $r) {
            $x0 = 0;
            $x1 = $C;
        } elseif ($dy <= $half) {
            $dxc = $r * sqrt(max(0, 1 - ((($dy - ($half - $r)) / $r) ** 2)));
            $x0 = $r - $dxc;
            $x1 = $C - ($r - $dxc);
        } else {
            continue;
        }
        for ($x = (int) $x0; $x < (int) $x1; $x++) {
            $ti = (int) min(1023, round((($x + $y) / (2 * ($C - 1))) * 1023));
            if (! isset($ramp[$ti])) {
                $c = mix($g1, $g2, $ti / 1023);
                $ramp[$ti] = imagecolorallocate($img, $c[0], $c[1], $c[2]);
            }
            imagesetpixel($img, $x, $y, $ramp[$ti]);
        }
    }

    $sw = (int) max(1, round(2.4 * $u));
    imagesetthickness($img, $sw);
    $white = imagecolorallocate($img, 255, 255, 255);

    $seg = bookOutline($u);
    for ($i = 0; $i < count($seg) - 1; $i++) {
        imageline($img, (int) $seg[$i][0], (int) $seg[$i][1], (int) $seg[$i + 1][0], (int) $seg[$i + 1][1], $white);
    }

    $sp0 = PT([24, 15.5], $u);
    $sp1 = PT([24, 34.2], $u);
    imageline($img, (int) $sp0[0], (int) $sp0[1], (int) $sp1[0], (int) $sp1[1], $white);

    $grey = imagecolorallocatealpha($img, 255, 255, 255, 38);
    foreach ([[16.8, 18.6, 21.2, 18.6], [26.8, 18.6, 31.2, 18.6]] as $L) {
        $a = PT([$L[0], $L[1]], $u);
        $b = PT([$L[2], $L[3]], $u);
        imageline($img, (int) $a[0], (int) $a[1], (int) $b[0], (int) $b[1], $grey);
    }

    $bc = PT([33, 33], $u);
    imagefilledellipse($img, (int) $bc[0], (int) $bc[1], (int) round(2 * 9.12 * $u), (int) round(2 * 9.12 * $u), imagecolorallocate($img, ...hexc('3c309f')));
    imagefilledellipse($img, (int) $bc[0], (int) $bc[1], (int) round(2 * 7.2 * $u), (int) round(2 * 7.2 * $u), $white);
    $c1 = PT([29.2, 33.2], $u);
    $c2 = PT([31.8, 35.9], $u);
    $c3 = PT([36.4, 30.3], $u);
    $chk = imagecolorallocate($img, ...hexc('5b4be6'));
    imageline($img, (int) $c1[0], (int) $c1[1], (int) $c2[0], (int) $c2[1], $chk);
    imageline($img, (int) $c2[0], (int) $c2[1], (int) $c3[0], (int) $c3[1], $chk);

    $img = finish($img, $C, $size);
    if ($flatten) {
        $flat = imagecreatetruecolor($size, $size);
        imagefill($flat, 0, 0, imagecolorallocate($flat, 255, 255, 255));
        imagecopy($flat, $img, 0, 0, 0, 0, $size, $size);

        return $flat;
    }

    return $img;
}

function drawGray(int $size): GdImage
{
    [$img, $C] = canvas($size);
    $u = $C / 48;
    $ink = imagecolorallocate($img, ...hexc('263042'));
    $faint = imagecolorallocatealpha($img, 38, 48, 66, 64);
    imagesetthickness($img, (int) max(1, round(2.6 * $u)));

    $seg = bookOutline($u);
    for ($i = 0; $i < count($seg) - 1; $i++) {
        imageline($img, (int) $seg[$i][0], (int) $seg[$i][1], (int) $seg[$i + 1][0], (int) $seg[$i + 1][1], $ink);
    }
    $sp0 = PT([24, 15.5], $u);
    $sp1 = PT([24, 34.2], $u);
    imageline($img, (int) $sp0[0], (int) $sp0[1], (int) $sp1[0], (int) $sp1[1], $faint);
    foreach ([[16.8, 18.6, 21.2, 18.6], [26.8, 18.6, 31.2, 18.6]] as $L) {
        $a = PT([$L[0], $L[1]], $u);
        $b = PT([$L[2], $L[3]], $u);
        imageline($img, (int) $a[0], (int) $a[1], (int) $b[0], (int) $b[1], $faint);
    }
    $bc = PT([33, 33], $u);
    imageellipse($img, (int) $bc[0], (int) $bc[1], (int) round(2 * 7.2 * $u), (int) round(2 * 7.2 * $u), $ink);
    $c1 = PT([29.2, 33.2], $u);
    $c2 = PT([31.8, 35.9], $u);
    $c3 = PT([36.4, 30.3], $u);
    imageline($img, (int) $c1[0], (int) $c1[1], (int) $c2[0], (int) $c2[1], $ink);
    imageline($img, (int) $c2[0], (int) $c2[1], (int) $c3[0], (int) $c3[1], $ink);

    return finish($img, $C, $size);
}

$base = '/home/mukesh_sm/ssgls/Modules/hisabkitabbv1';
foreach ([
    [$base.'/public/favicons/favicon-16x16.png', 16, false],
    [$base.'/public/favicons/favicon-32x32.png', 32, false],
    [$base.'/public/favicons/android-chrome-192x192.png', 192, false],
    [$base.'/public/favicons/android-chrome-512x512.png', 512, false],
    [$base.'/public/favicons/apple-touch-icon.png', 180, true],
    [$base.'/public/favicons/mstile-150x150.png', 150, true],
] as [$file, $size, $flat]) {
    imagepng(drawMark($size, $flat), $file);
    echo "wrote $file ($size)\n";
}
file_put_contents($base.'/public/favicons/favicon.ico', file_get_contents($base.'/public/favicons/favicon-32x32.png'));
echo "wrote favicon.ico\n";
imagepng(drawGray(120), $base.'/resources/static/img/logo-gray.png');
echo "wrote logo-gray.png\n";
