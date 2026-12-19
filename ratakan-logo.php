<?php
// Membuat public/logo-sman2-pdf.png: salinan logo dengan latar putih (khusus untuk PDF).
// Jalankan dari folder proyek:  php ratakan-logo.php

$sumber = __DIR__ . '/public/logo-sman2.png';
$tujuan = __DIR__ . '/public/logo-sman2-pdf.png';

if (! extension_loaded('gd')) {
    exit("Ekstensi GD PHP tidak aktif.\n");
}

if (! file_exists($sumber)) {
    exit("File tidak ditemukan: {$sumber}\n");
}

$logo = imagecreatefrompng($sumber);
$lebar = imagesx($logo);
$tinggi = imagesy($logo);

$kanvas = imagecreatetruecolor($lebar, $tinggi);
imagefill($kanvas, 0, 0, imagecolorallocate($kanvas, 255, 255, 255));
imagealphablending($kanvas, true);
imagecopy($kanvas, $logo, 0, 0, 0, 0, $lebar, $tinggi);

imagepng($kanvas, $tujuan);

echo "Selesai: {$tujuan} ({$lebar}x{$tinggi})\n";
