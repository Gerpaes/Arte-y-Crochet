<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Crea el pedido sin cobrar. Es una URL pública: se vuelve a comprobar todo en el servidor.
 */
class PagoAcordadoValidationModuleFrontController extends ModuleFrontController
{
    public function postProcess()
    {
        $carrito = $this->context->cart;
        $cliente = new Customer((int) $carrito->id_customer);
        $disponibles = array_column(Module::getPaymentModules(), 'name');

        $puedePedir = Validate::isLoadedObject($cliente)
            && $carrito->id_address_delivery
            && $carrito->id_address_invoice
            && $carrito->nbProducts() > 0
            && in_array($this->module->name, $disponibles, true);

        if (!$puedePedir) {
            Tools::redirect('index.php?controller=order&step=1');
        }

        $this->module->validateOrder(
            (int) $carrito->id,
            (int) Configuration::get(PagoAcordado::CONFIG_ESTADO),
            (float) $carrito->getOrderTotal(true, Cart::BOTH),
            $this->module->displayName,
            null,
            [],
            (int) $this->context->currency->id,
            false,
            $cliente->secure_key
        );

        Tools::redirect('index.php?' . http_build_query([
            'controller' => 'order-confirmation',
            'id_cart' => (int) $carrito->id,
            'id_module' => (int) $this->module->id,
            'id_order' => (int) $this->module->currentOrder,
            'key' => $cliente->secure_key,
        ]));
    }
}
