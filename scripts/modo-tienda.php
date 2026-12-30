<?php
// Lo usa publicar.sh. MODO=publica pone arteycrochet.com con HTTPS y caché; si no, prestashop.local.
require '/var/www/html/config/config.inc.php';
$publica = getenv('MODO') === 'publica';
$dominio = $publica ? 'arteycrochet.com' : 'prestashop.local';
Db::getInstance()->execute('UPDATE ' . _DB_PREFIX_ . "shop_url SET domain = '$dominio', domain_ssl = '$dominio' WHERE main = 1");
foreach ([
    'PS_SHOP_DOMAIN' => $dominio,
    'PS_SHOP_DOMAIN_SSL' => $dominio,
    'PS_SSL_ENABLED' => $publica ? 1 : 0,
    'PS_CANONICAL_REDIRECT' => $publica ? 2 : 1,
    'PS_SMARTY_FORCE_COMPILE' => $publica ? 0 : 1,
    'PS_SMARTY_CACHE' => $publica ? 1 : 0,
] as $clave => $valor) {
    Configuration::updateValue($clave, $valor);
}
Media::clearCache();
Tools::clearSmartyCache();
echo "   dominio: $dominio\n";
