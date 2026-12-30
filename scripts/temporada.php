<?php
// Lo usa temporada.sh. Cambia la categoría 14 y saca su foto de portada por la salida estándar.
ob_start();
require '/var/www/html/config/config.inc.php';
const ID_TEMPORADA = 14;
const MENU_FIJO = 'CAT11,CAT3,CAT10';
function avisar(string $t): void { file_put_contents('php://stderr', "$t\n"); }

$nombre = trim((string) getenv('NOMBRE'));
$idioma = (int) Configuration::get('PS_LANG_DEFAULT');
$categoria = new Category(ID_TEMPORADA);
$foto = null;
if ($nombre !== '') {
    $portada = Image::getCover((int) getenv('PRODUCTO'));
    $ruta = $portada ? '/var/www/html/img/p/' . implode('/', str_split((string) $portada['id_image'])) . "/{$portada['id_image']}.jpg" : '';
    if (!is_file($ruta) || !Validate::isCatalogName($nombre)) {
        avisar('Ese producto no tiene foto o el nombre no es válido: no cambio nada');
        exit(1);
    }
    $foto = imagecreatefromstring(file_get_contents($ruta));
    $categoria->name[$idioma] = $nombre;
    $categoria->link_rewrite[$idioma] = Tools::str2url($nombre);
}
Configuration::updateValue('AYC_TEMPORADA', $nombre);
Configuration::updateValue('MOD_BLOCKTOPMENU_ITEMS', MENU_FIJO . ($nombre !== '' ? ',CAT' . ID_TEMPORADA : ''));
$categoria->update();
Tools::clearSmartyCache();
avisar($nombre !== '' ? "Temporada: $nombre" : 'Sin temporada: no sale en el menú ni en la portada');
ob_end_clean();
if ($foto) {
    [$w, $h] = [imagesx($foto), imagesy($foto)];
    $ancho = (int) min($w, $h * 0.8);
    $alto = (int) ($ancho * 1.25);
    $nueva = imagecreatetruecolor(800, 1000);
    imagecopyresampled($nueva, $foto, 0, 0, intdiv($w - $ancho, 2), intdiv($h - $alto, 2), 800, 1000, $ancho, $alto);
    imagewebp($nueva, null, 80);
}
