<?php
// Añade las peticiones personalizadas a la política de privacidad. Se puede ejecutar más de una vez.
require '/var/www/html/config/config.inc.php';

$idIdioma = (int) Configuration::get('PS_LANG_DEFAULT');
$pagina = new CMS(6);
$html = (string) $pagina->content[$idIdioma];

if (str_contains($html, 'Peticiones personalizadas:')) {
    exit("Ya estaba añadido.\n");
}

$nuevo = '<li><strong>Peticiones personalizadas:</strong> nombre, WhatsApp, descripción de tu idea y la imagen que '
    . 'quieras adjuntar, para responderte si es posible y cuánto costaría. Base legal: medidas previas a un contrato, '
    . 'a petición tuya. La imagen se borra de la tienda en cuanto nos llega el aviso interno, y la petición, a los 30 días.</li>';

$html = preg_replace_callback(
    '~<li\b[^>]*>(?:(?!</li>).)*Gestión de pedidos:.*?</li>~su',
    fn (array $m): string => $m[0] . $nuevo,
    $html,
    1,
    $veces
);
if ($veces !== 1) {
    exit("No encuentro el apartado «Gestión de pedidos». No se cambia nada.\n");
}

$pagina->content[$idIdioma] = $html;
echo $pagina->update() ? "Privacidad actualizada.\n" : "ERROR al guardar.\n";
