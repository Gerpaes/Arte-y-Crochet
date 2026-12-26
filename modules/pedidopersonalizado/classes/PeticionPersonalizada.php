<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Bandeja de salida de las peticiones: primero se guardan y después se envían a n8n.
 * Si n8n no responde, quedan pendientes y se reintentan.
 */
class PeticionPersonalizada
{
    public const CONFIG_URL = 'PEDIDOPERSONALIZADO_N8N_URL';
    // El mismo secreto que los avisos de pedidos: así solo hay que cambiarlo en un sitio.
    public const CONFIG_SECRETO = 'PAGOACORDADO_N8N_SECRETO';

    private const TABLA = _DB_PREFIX_ . 'pedidopersonalizado_peticion';
    private const SEGUNDOS_MAXIMO = 10;
    private const MAXIMO_POR_HORA = 3;
    private const MAXIMO_POR_DIA = 30;
    private const DIAS_CONSERVACION = 30;

    public static function crearTabla(): bool
    {
        return (bool) Db::getInstance()->execute(
            'CREATE TABLE IF NOT EXISTS `' . self::TABLA . '` (
                `id_peticion` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `nombre` VARCHAR(60) NOT NULL,
                `telefono` VARCHAR(15) NOT NULL,
                `descripcion` TEXT NOT NULL,
                `id_product` INT UNSIGNED NOT NULL DEFAULT 0,
                `imagen` MEDIUMBLOB NULL,
                `origen` CHAR(64) NOT NULL,
                `intentos` INT UNSIGNED NOT NULL DEFAULT 0,
                `creado` DATETIME NOT NULL,
                `enviado` DATETIME NULL,
                KEY `pendientes` (`enviado`, `creado`),
                KEY `origen` (`origen`, `creado`)
            ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4'
        );
    }

    /** Freno al spam: por visitante y en total, por si alguien cambia de dirección. */
    public static function limiteSuperado(): bool
    {
        $consulta = 'SELECT COUNT(*) FROM `' . self::TABLA . '` WHERE `creado` > NOW() - INTERVAL ';
        $db = Db::getInstance();

        return (int) $db->getValue($consulta . '1 DAY', false) >= self::MAXIMO_POR_DIA
            || (int) $db->getValue(
                $consulta . "1 HOUR AND `origen` = '" . pSQL(self::origen()) . "'",
                false
            ) >= self::MAXIMO_POR_HORA;
    }

    public static function registrar(
        string $nombre,
        string $telefono,
        string $descripcion,
        int $idProducto,
        ?string $imagen
    ): int {
        $db = Db::getInstance();
        $guardado = $db->execute(
            'INSERT INTO `' . self::TABLA . '`
                (`nombre`, `telefono`, `descripcion`, `id_product`, `imagen`, `origen`, `creado`) VALUES ('
            . "'" . pSQL($nombre) . "', '" . pSQL($telefono) . "', '" . pSQL($descripcion, true) . "', "
            . $idProducto . ', '
            . ($imagen === null ? 'NULL' : '0x' . bin2hex($imagen)) . ", '"
            . pSQL(self::origen()) . "', NOW())"
        );
        if (!$guardado) {
            throw new RuntimeException('No se ha podido guardar la petición');
        }

        return (int) $db->Insert_ID();
    }

    public static function enviar(int $id): bool
    {
        $peticion = Db::getInstance()->getRow(
            'SELECT * FROM `' . self::TABLA . '` WHERE `id_peticion` = ' . $id . ' AND `enviado` IS NULL',
            false
        );
        if (!$peticion) {
            return false;
        }

        $enviado = self::llamarN8n($peticion);

        // La foto solo hace falta hasta que llega a Telegram: después se borra.
        Db::getInstance()->execute(
            'UPDATE `' . self::TABLA . '` SET `intentos` = `intentos` + 1'
            . ($enviado ? ', `enviado` = NOW(), `imagen` = NULL' : '')
            . ' WHERE `id_peticion` = ' . $id
        );

        return $enviado;
    }

    /** Espera un minuto antes de reintentar, para no duplicar una petición que se está enviando ahora. */
    public static function reenviarPendientes(): array
    {
        $filas = Db::getInstance()->executeS(
            'SELECT `id_peticion` FROM `' . self::TABLA . '`
             WHERE `enviado` IS NULL AND `creado` < NOW() - INTERVAL 1 MINUTE
             ORDER BY `creado` LIMIT 10',
            true,
            false
        ) ?: [];

        $resultado = ['enviados' => 0, 'pendientes' => 0];
        foreach ($filas as $fila) {
            ++$resultado[self::enviar((int) $fila['id_peticion']) ? 'enviados' : 'pendientes'];
        }

        Db::getInstance()->execute(
            'DELETE FROM `' . self::TABLA . '`
             WHERE `enviado` < NOW() - INTERVAL ' . self::DIAS_CONSERVACION . ' DAY'
        );

        return $resultado;
    }

    private static function llamarN8n(array $peticion): bool
    {
        $id = (int) $peticion['id_peticion'];
        $campos = [
            'id' => (string) $id,
            'nombre' => $peticion['nombre'],
            'telefono' => $peticion['telefono'],
            'descripcion' => $peticion['descripcion'],
            'id_producto' => (string) $peticion['id_product'],
            'producto' => self::nombreProducto((int) $peticion['id_product']),
        ];
        if (!empty($peticion['imagen'])) {
            $campos['foto'] = new CURLStringFile($peticion['imagen'], 'idea-' . $id . '.jpg', 'image/jpeg');
        }

        $llamada = curl_init((string) Configuration::get(self::CONFIG_URL));
        curl_setopt_array($llamada, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $campos,
            CURLOPT_HTTPHEADER => ['X-Arte-Secreto: ' . Configuration::get(self::CONFIG_SECRETO)],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => self::SEGUNDOS_MAXIMO,
        ]);
        curl_exec($llamada);
        $codigo = (int) curl_getinfo($llamada, CURLINFO_HTTP_CODE);

        if ($codigo !== 200) {
            PrestaShopLogger::addLog('pedidopersonalizado: petición ' . $id . ' pendiente (HTTP ' . $codigo . ')', 2);
        }

        return $codigo === 200;
    }

    private static function nombreProducto(int $idProducto): string
    {
        if (!$idProducto) {
            return '';
        }
        $producto = new Product($idProducto, false, (int) Configuration::get('PS_LANG_DEFAULT'));

        return Validate::isLoadedObject($producto) ? (string) $producto->name : '';
    }

    /** Huella de la dirección IP: permite contar peticiones sin guardar la IP. */
    private static function origen(): string
    {
        return hash_hmac('sha256', (string) Tools::getRemoteAddr(), _COOKIE_KEY_);
    }
}
