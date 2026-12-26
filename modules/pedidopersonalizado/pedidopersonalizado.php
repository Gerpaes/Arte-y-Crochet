<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/classes/ImagenSegura.php';
require_once __DIR__ . '/classes/PeticionPersonalizada.php';

/**
 * Formulario «Pedir personalizado»: el cliente describe su idea y llega a Telegram a través de n8n.
 */
class PedidoPersonalizado extends Module
{
    public function __construct()
    {
        $this->name = 'pedidopersonalizado';
        $this->tab = 'front_office_features';
        $this->version = '0.1.0';
        $this->author = 'Gerson Paredes';
        $this->need_instance = 0;
        $this->ps_versions_compliancy = ['min' => '9.0.0', 'max' => _PS_VERSION_];

        parent::__construct();

        $this->displayName = 'Pedido personalizado';
        $this->description = 'Formulario para pedir piezas a medida, con aviso por Telegram.';
    }

    public function install()
    {
        return parent::install()
            && $this->registerHook('moduleRoutes')
            && PeticionPersonalizada::crearTabla()
            && Configuration::updateValue(
                PeticionPersonalizada::CONFIG_URL,
                'http://n8n:5678/webhook/pedido-personalizado'
            );
    }

    /** Dirección corta: /pedir-personalizado en lugar de /module/pedidopersonalizado/formulario. */
    public function hookModuleRoutes()
    {
        return [
            'module-pedidopersonalizado-formulario' => [
                'controller' => 'formulario',
                'rule' => 'pedir-personalizado',
                'keywords' => [],
                'params' => ['fc' => 'module', 'module' => $this->name],
            ],
        ];
    }
}
