<?php

declare(strict_types=1);

use Del001\AdminUiColorSwap\Model\Logo;

require dirname(__DIR__, 2) . '/Model/Logo.php';

if (!extension_loaded('gd') || !extension_loaded('fileinfo')) {
    fwrite(STDERR, "BLOCKED: GD and Fileinfo are required for real logo decoding tests.\n");
    exit(77);
}
$path = tempnam(sys_get_temp_dir(), 'del001-security-');
if ($path === false) {
    throw new RuntimeException('Could not create test file');
}
$count = 0;
$expect = static function (bool $condition, string $label) use (&$count): void {
    if (!$condition) {
        throw new RuntimeException('FAIL: ' . $label);
    }
    ++$count;
};
$try = static function (string $bytes) use ($path): ?array {
    if (file_put_contents($path, $bytes) !== strlen($bytes)) {
        throw new RuntimeException('Could not write test file');
    }
    return Logo::sanitizeUpload($path);
};
$make = static function ($image, bool $png): string {
    ob_start();
    $ok = $png ? imagepng($image) : imagejpeg($image, null, 85);
    $bytes = ob_get_clean();
    if (!$ok || !is_string($bytes) || $bytes === '') {
        throw new RuntimeException('Could not encode fixture');
    }
    return $bytes;
};
try {
    $image = imagecreatetruecolor(3, 2);
    imagealphablending($image, false);
    imagesavealpha($image, true);
    imagefill($image, 0, 0, imagecolorallocatealpha($image, 10, 20, 30, 70));
    $png = $make($image, true);
    $jpeg = $make($image, false);
    foreach (['png' => $png, 'jpg' => $jpeg] as $ext => $bytes) {
        $clean = $try($bytes);
        $expect($clean !== null && $clean['extension'] === $ext, 'accept valid ' . $ext);
        $decoded = imagecreatefromstring($clean['bytes']);
        $expect($decoded !== false && imagesx($decoded) === 3 && imagesy($decoded) === 2, 'decode output ' . $ext);
        $expect(strlen($clean['bytes']) <= Logo::MAX_SIZE * 1024, 'output size ' . $ext);
        if ($ext === 'png') {
            $expect((imagecolorat($decoded, 0, 0) >> 24 & 127) === 70, 'preserve PNG alpha');
        }
        $marker = 'DEL001-UNTRUSTED-TRAILER-TEST';
        $withTrailer = $try($bytes . $marker);
        $expect($withTrailer === null || !str_contains($withTrailer['bytes'], $marker), 'reject or strip trailer ' . $ext);
        // A valid header is not sufficient: a deliberately truncated pixel stream must not be accepted.
        $truncated = substr($bytes, 0, $ext === 'png' ? 33 : 30);
        $expect($try($truncated) === null, 'reject truncated ' . $ext);
    }
    $expect($try('') === null, 'empty upload');
    $expect($try('<svg xmlns="http://www.w3.org/2000/svg"/>') === null, 'SVG');
    $expect($try('not an image') === null, 'text');
    $expect(Logo::MAX_SIZE === 4096 && Logo::MAX_DIMENSION === 2048, '4 MiB size contract');
    $limit = Logo::MAX_SIZE * 1024;
    $expect($try($png . str_repeat('x', $limit)) === null, 'oversize input');
    // Exercise a real raster above the historical 1 MiB limit, not just appended bytes.
    $large = imagecreatetruecolor(900, 600);
    mt_srand(441);
    for ($y = 0; $y < 600; ++$y) {
        for ($x = 0; $x < 900; ++$x) {
            imagesetpixel($large, $x, $y, mt_rand(0, 0xffffff));
        }
    }
    $largePng = $make($large, true);
    $expect(strlen($largePng) > 1024 * 1024 && strlen($largePng) <= $limit, 'real PNG above old limit');
    $clean = $try($largePng);
    $expect($clean !== null && strlen($clean['bytes']) <= $limit, 'accept real PNG above old limit');
    // A JPEG with legal, inert COM segments reaches the exact input boundary.
    $remaining = $limit - strlen($jpeg);
    $comments = '';
    while ($remaining > 0) {
        $length = min($remaining, 60000);
        if ($remaining - $length > 0 && $remaining - $length < 4) {
            $length -= 4;
        }
        if ($length < 4) {
            throw new RuntimeException('Cannot construct exact-size JPEG fixture');
        }
        $comments .= "\xff\xfe" . pack('n', $length - 2) . str_repeat('Q', $length - 4);
        $remaining -= $length;
    }
    $exact = substr($jpeg, 0, 2) . $comments . substr($jpeg, 2);
    $expect(strlen($exact) === $limit, 'exact 4 MiB JPEG fixture');
    $clean = $try($exact);
    $expect($clean !== null && strlen($clean['bytes']) < $limit && !str_contains($clean['bytes'], str_repeat('Q', 64)), 'accept boundary and strip comments');
    $expect($try($exact . 'x') === null, 'reject 4 MiB plus one byte');
    $wide = imagecreatetruecolor(Logo::MAX_DIMENSION + 1, 1);
    $expect($try($make($wide, true)) === null, 'oversize width');
    $tall = imagecreatetruecolor(1, Logo::MAX_DIMENSION + 1);
    $expect($try($make($tall, false)) === null, 'oversize height');
    $boundary = imagecreatetruecolor(Logo::MAX_DIMENSION, 1);
    $expect($try($make($boundary, true)) !== null, 'dimension boundary');
    $expect(Logo::sanitizeUpload($path . '-missing') === null, 'missing file');
    // Benign PNG text chunk with a marker, inserted before IEND with a valid CRC.
    $marker = 'DEL001-UNTRUSTED-METADATA-TEST';
    $payload = 'Comment' . "\0" . $marker;
    $type = 'tEXt';
    $chunk = pack('N', strlen($payload)) . $type . $payload . pack('N', crc32($type . $payload));
    $metadata = substr($png, 0, -12) . $chunk . substr($png, -12);
    $clean = $try($metadata);
    $expect($clean !== null && !str_contains($clean['bytes'], $marker), 'remove PNG text metadata');
    // In JPEG, a valid COM marker is similarly not carried into the re-encoded image.
    $metadata = substr($jpeg, 0, 2) . "\xff\xfe" . pack('n', strlen($marker) + 2) . $marker . substr($jpeg, 2);
    $clean = $try($metadata);
    $expect($clean !== null && !str_contains($clean['bytes'], $marker), 'remove JPEG comment');
    echo 'PASS: ', $count, ' real GD logo security checks', PHP_EOL;
} finally {
    unlink($path);
}
