<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Reenvía las peticiones pendientes. La llama n8n cada 15 minutos con el secreto compartido.
 */
class PedidoPersonalizadoPendientesModuleFrontController extends ModuleFrontController
{
    public function postProcess()
    {
        $esperado = (string) Configuration::get(PeticionPersonalizada::CONFIG_SECRETO);
        $recibido = (string) ($_SERVER['HTTP_X_ARTE_SECRETO'] ?? '');

        header('Content-Type: application/json');
        if ($esperado === '' || !hash_equals($esperado, $recibido)) {
            http_response_code(403);
            exit(json_encode(['error' => 'No autorizado']));
        }

        exit(json_encode(PeticionPersonalizada::reenviarPendientes()));
    }
}
