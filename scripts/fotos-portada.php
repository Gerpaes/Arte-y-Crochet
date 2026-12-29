<?php
// Crea las fotos de categoría de la portada (4:5) a partir de fotos de producto. Cambia el número de foto y repite.
$fotos = ['llaveros' => 59, 'munecos' => 56, 'bolsos' => 36, 'navidad' => 35];
foreach ($fotos as $nombre => $id) {
    $origen = imagecreatefromstring(file_get_contents('/var/www/html/img/p/' . implode('/', str_split((string) $id)) . "/$id.jpg"));
    [$w, $h] = [imagesx($origen), imagesy($origen)];
    $ancho = (int) min($w, $h * 0.8);
    $alto = (int) ($ancho * 1.25);
    $nueva = imagecreatetruecolor(800, 1000);
    imagecopyresampled($nueva, $origen, 0, 0, intdiv($w - $ancho, 2), intdiv($h - $alto, 2), 800, 1000, $ancho, $alto);
    $destino = "/var/www/html/themes/child_hummingbird/assets/img/inicio/$nombre.webp";
    echo $nombre, ': ', imagewebp($nueva, $destino, 80) ? round(filesize($destino) / 1024) . ' KB' : 'ERROR', "\n";
}
