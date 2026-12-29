<?php
// Pone nombres descriptivos y busca marcas en el catálogo. Sin APLICAR=1 solo saca una copia.
require '/var/www/html/config/config.inc.php';
const NOMBRES = [
    34 => 'Llavero orejón rosa',
    35 => 'Llavero conejita con capucha negra',
    36 => 'Llavero bolita rosa',
    37 => 'Llavero dragoncito naranja',
    38 => 'Llavero ratoncito amarillo',
    39 => 'Llavero plantita azul',
    40 => 'Llavero patito amarillo',
    41 => 'Llavero orejón azul',
    53 => 'Llavero niña con trenzas',
    48 => 'Muñeco duendecillo verde',
    54 => 'Monstruito de un ojo con colgante',
];
const DESCRIPCIONES = [
    35 => 'Llavero de conejita tejido a mano en lila, blanco y negro, con su gorrito de orejas puntiagudas. Ideal para tus llaves, la mochila o el bolso.',
    36 => 'Llavero redondito tejido a crochet en rosa suave, con grandes ojos azules y un rizo en la frente. Un regalo tierno para cualquier edad.',
    37 => 'Llavero de dragoncito tejido a mano en naranja, con barriguita crema y una llama en la cola. El compañero ideal para tus llaves o tu mochila.',
    38 => 'Llavero con carita de ratoncito tejido a crochet en amarillo, con las orejas de punta negra. Pequeño, suave y muy alegre.',
    39 => 'Llavero de plantita tejido a mano, con el cuerpo azul y hojas verdes en la cabeza. Un detalle original para quien ama las plantas.',
    40 => 'Llavero de patito tejido a crochet en amarillo, con ojos saltones y pico crema. Divertido y adorable a partes iguales.',
    41 => 'Llavero con carita tejida a mano en azul, con grandes orejas y ojos negros. Perfecto para alegrar tus llaves o tu mochila.',
    48 => 'Duendecillo tejido a mano en verde, con enormes orejas y túnica beige con cuello blanco. Un peluche adorable para regalar o decorar.',
    53 => 'Llavero de niña tejido a mano, con trenzas negras, vestido oscuro y cuello blanco. Perfecto para quien prefiere un toque gótico.',
    54 => 'Monstruito tejido a crochet en verde, con un gran ojo, cuernitos y una sonrisa enorme. Lleva un colgante de crochet para colgarlo donde quieras.',
];
const MARCAS = '/kuromi|sanrio|hello kitty|pok[eé]mon|nintendo|jigglypuff|charmander|pikachu|oddish|psyduck|stitch|lilo|disney|merlina|wednesday|addams|yoda|grogu|mandalorian|star wars|wazowski|\bmike\b|pixar|marvel/iu';

$db = Db::getInstance();
$p = _DB_PREFIX_;
$l = (int) Configuration::get('PS_LANG_DEFAULT');
$ids = implode(',', array_keys(NOMBRES));

if (getenv('APLICAR') !== '1') {
    echo json_encode([
        'textos' => $db->executeS("SELECT * FROM {$p}product_lang WHERE id_product IN ($ids)"),
        'fotos' => $db->executeS("SELECT il.* FROM {$p}image_lang il JOIN {$p}image i ON i.id_image = il.id_image WHERE i.id_product IN ($ids)"),
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

foreach (NOMBRES as $id => $nombre) {
    $n = pSQL($nombre);
    $url = pSQL(Tools::str2url($nombre));
    $db->execute("UPDATE {$p}product_lang SET name = '$n', link_rewrite = '$url', meta_title = '', meta_description = '' WHERE id_product = $id AND id_lang = $l");
    $db->execute("UPDATE {$p}image_lang il JOIN {$p}image i ON i.id_image = il.id_image SET il.legend = '$n' WHERE i.id_product = $id AND il.id_lang = $l");
    if (isset(DESCRIPCIONES[$id])) {
        $d = pSQL('<p>' . DESCRIPCIONES[$id] . '</p>', true);
        $db->execute("UPDATE {$p}product_lang SET description_short = '$d' WHERE id_product = $id AND id_lang = $l");
    }
    Search::indexation(false, $id);
    echo "$id. $nombre  /$id-$url.html\n";
}
Tools::clearSmartyCache();

echo "\n== Todavía mencionan un personaje\n";
$total = 0;
foreach ($db->executeS("SELECT pr.id_product, pr.active, pl.* FROM {$p}product pr JOIN {$p}product_lang pl ON pl.id_product = pr.id_product AND pl.id_lang = $l ORDER BY pr.active DESC, pr.id_product") as $f) {
    foreach (['name', 'link_rewrite', 'meta_title', 'meta_description', 'description_short', 'description'] as $campo) {
        $texto = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $f[$campo])));
        if (preg_match(MARCAS, $texto)) {
            ++$total;
            echo $f['id_product'], $f['active'] ? '' : ' (inactivo)', " | $campo | ", mb_substr($texto, 0, 260), "\n";
        }
    }
}
foreach ($db->executeS("SELECT DISTINCT t.name FROM {$p}tag t JOIN {$p}product_tag pt ON pt.id_tag = t.id_tag") as $f) {
    if (preg_match(MARCAS, $f['name'])) { ++$total; echo "etiqueta | ", $f['name'], "\n"; }
}
echo "Total: $total\n";
