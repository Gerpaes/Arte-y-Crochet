<?php
// Regenera los estilos y plantillas de la tienda. Ejecutar siempre después de cambiar CSS o .tpl.
require '/var/www/html/config/config.inc.php';
Media::clearCache();
Tools::clearSmartyCache();
Tools::clearXMLCache();
echo "Caché de estilos y plantillas vaciada\n";
