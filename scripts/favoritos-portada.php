<?php
// Productos de la portada, en orden. Cambia la lista y vuelve a ejecutarlo.
require '/var/www/html/config/config.inc.php';
$favoritos = [51, 42, 49, 50, 52, 32, 31, 45];
$db = Db::getInstance();
$tabla = _DB_PREFIX_ . 'category_product';
$resto = array_diff(array_map('intval', array_column($db->executeS("SELECT id_product FROM $tabla WHERE id_category = 2 ORDER BY position"), 'id_product')), $favoritos);
foreach (array_values(array_merge($favoritos, $resto)) as $posicion => $id) {
    $db->execute("UPDATE $tabla SET position = $posicion WHERE id_category = 2 AND id_product = $id");
}
Configuration::updateValue('HOME_FEATURED_CAT', 2);
Configuration::updateValue('HOME_FEATURED_NBR', count($favoritos));
Configuration::updateValue('HOME_FEATURED_RANDOMIZE', 0);
Tools::clearSmartyCache();
echo 'Favoritos: ', implode(', ', $favoritos), "\n";
