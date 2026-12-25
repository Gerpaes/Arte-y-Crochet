<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Bandeja de salida: anota el aviso de cada pedido y lo envía a n8n. Si falla, queda pendiente.
 */
class AvisoPedido
{
    public const CONFIG_URL = 'PAGOACORDADO_N8N_URL';
    public const CONFIG_SECRETO = 'PAGOACORDADO_N8N_SECRETO';
    private const TABLA = _DB_PREFIX_ . 'pagoacordado_aviso';
    private const SEGUNDOS_MAXIMO = 3;

    public static function crearTabla(): bool
    {
        return (bool) Db::getInstance()->execute(
            'CREATE TABLE IF NOT EXISTS `' . self::TABLA . '` (
                `id_order` INT UNSIGNED NOT NULL PRIMARY KEY,
                `intentos` INT UNSIGNED NOT NULL DEFAULT 0,
                `creado` DATETIME NOT NULL,
                `enviado` DATETIME NULL
            ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4'
        );
    }

    public static function registrar(int $idPedido): void
    {
        Db::getInstance()->execute(
            'INSERT IGNORE INTO `' . self::TABLA . '` (`id_order`, `creado`) VALUES (' . $idPedido . ', NOW())'
        );
    }

    public static function enviar(Order $pedido): bool
    {
        $enviado = self::llamarN8n(self::datosPedido($pedido));

        Db::getInstance()->execute(
            'UPDATE `' . self::TABLA . '` SET `intentos` = `intentos` + 1'
            . ($enviado ? ', `enviado` = NOW()' : '')
            . ' WHERE `id_order` = ' . (int) $pedido->id
        );

        return $enviado;
    }

    /** Espera un minuto antes de reintentar, para no duplicar un aviso que se está enviando ahora. */
    public static function reenviarPendientes(): array
    {
        $filas = Db::getInstance()->executeS(
            'SELECT `id_order` FROM `' . self::TABLA . '`
             WHERE `enviado` IS NULL AND `creado` < NOW() - INTERVAL 1 MINUTE
             ORDER BY `creado` LIMIT 20',
            true,
            false
        ) ?: [];

        $resultado = ['enviados' => 0, 'pendientes' => 0];
        foreach ($filas as $fila) {
            $pedido = new Order((int) $fila['id_order']);
            $enviado = Validate::isLoadedObject($pedido) && self::enviar($pedido);
            ++$resultado[$enviado ? 'enviados' : 'pendientes'];
        }

        return $resultado;
    }

    private static function datosPedido(Order $pedido): array
    {
        $direccion = new Address((int) $pedido->id_address_delivery);
        $mensaje = Message::getMessageByCartId((int) $pedido->id_cart);

        $productos = [];
        foreach ($pedido->getProducts() as $linea) {
            $idProducto = (int) $linea['product_id'];
            $productos[] = [
                'id' => $idProducto,
                'nombre' => $linea['product_name'],
                'cantidad' => (int) $linea['product_quantity'],
                'total' => (float) $linea['total_price_tax_incl'],
                'stock' => (int) StockAvailable::getQuantityAvailableByProduct($idProducto, (int) $linea['product_attribute_id']),
                'pieza_unica' => (int) StockAvailable::outOfStock($idProducto) === 0,
            ];
        }

        return [
            'id_pedido' => (int) $pedido->id,
            'referencia' => $pedido->reference,
            'total' => (float) $pedido->total_paid_tax_incl,
            'cliente' => trim($direccion->firstname . ' ' . $direccion->lastname),
            'telefono' => $direccion->phone ?: $direccion->phone_mobile,
            'comentario' => $mensaje['message'] ?? '',
            'productos' => $productos,
        ];
    }

    private static function llamarN8n(array $datos): bool
    {
        $peticion = curl_init((string) Configuration::get(self::CONFIG_URL));
        curl_setopt_array($peticion, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($datos, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'X-Arte-Secreto: ' . Configuration::get(self::CONFIG_SECRETO),
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => self::SEGUNDOS_MAXIMO,
        ]);
        curl_exec($peticion);
        $codigo = (int) curl_getinfo($peticion, CURLINFO_HTTP_CODE);

        if ($codigo !== 200) {
            PrestaShopLogger::addLog(
                'pagoacordado: aviso del pedido ' . $datos['id_pedido'] . ' pendiente (HTTP ' . $codigo . ')',
                2
            );
        }

        return $codigo === 200;
    }
}
