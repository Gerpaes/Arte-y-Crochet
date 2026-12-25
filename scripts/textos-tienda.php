<?php
/**
 * Textos y menú de la tienda. Se puede ejecutar varias veces: siempre deja el mismo resultado.
 * Uso: docker compose exec -T -u www-data prestashop php < scripts/textos-tienda.php
 */
require 'config/config.inc.php';

// Categorías del menú, en orden: Llaveros, Muñecos y Peluches, Bolsos, Navidad
const MENU = 'CAT11,CAT3,CAT10,CAT14';

// id del bloque => [título, descripción]
const MENSAJES = [
    1 => ['No pagas al hacer el pedido', 'Primero hablamos contigo y después acordamos el pago.'],
    2 => ['Entrega a convenir', 'Te escribimos por WhatsApp y acordamos cómo te llega.'],
    3 => ['Hecho a mano', 'Cada pieza se teje a crochet, una a una.'],
];

const PORTADA = '<h2>Crochet hecho a mano</h2>
<p>Llaveros, muñecos y bolsos tejidos uno a uno. ¿Ves algo agotado o lo quieres en otro color? Haz tu pedido y cuéntanoslo en el comentario: lo hablamos por WhatsApp.</p>';

$db = Db::getInstance();
$ok = Configuration::updateValue('MOD_BLOCKTOPMENU_ITEMS', MENU);

foreach (MENSAJES as $id => [$titulo, $descripcion]) {
    $ok = $db->update(
        'psreassurance_lang',
        ['title' => pSQL($titulo), 'description' => pSQL($descripcion)],
        'id_psreassurance = ' . (int) $id
    ) && $ok;
}

$ok = $db->update('info_lang', ['text' => pSQL(PORTADA, true)], 'id_info = 1') && $ok;

echo $ok ? "Textos actualizados\n" : "ERROR: revisa los datos\n";
foreach ($db->executeS('SELECT title, description FROM ' . _DB_PREFIX_ . 'psreassurance_lang ORDER BY id_psreassurance') as $fila) {
    echo '- ', $fila['title'], ': ', $fila['description'], "\n";
}
echo 'Menú: ', $db->getValue('SELECT value FROM ' . _DB_PREFIX_ . "configuration WHERE name = 'MOD_BLOCKTOPMENU_ITEMS'"), "\n";
