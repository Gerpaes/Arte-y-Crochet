<?php

use PrestaShop\PrestaShop\Core\Payment\PaymentOption;

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Pago a convenir: registra el pedido sin cobrar. La tienda contacta después con el cliente.
 */
class PagoAcordado extends PaymentModule
{
    public const CONFIG_ESTADO = 'PAGOACORDADO_ID_ESTADO';

    public function __construct()
    {
        $this->name = 'pagoacordado';
        $this->tab = 'payments_gateways';
        $this->version = '0.1.0';
        $this->author = 'Gerson Paredes';
        $this->need_instance = 0;
        $this->ps_versions_compliancy = ['min' => '9.0.0', 'max' => '9.99.99'];
        $this->currencies = true;
        $this->currencies_mode = 'checkbox';

        parent::__construct();

        $this->displayName = 'Pago a convenir';
        $this->description = 'El cliente envía el pedido sin pagar y la tienda le contacta para acordar el pago y la entrega.';
    }

    public function install(): bool
    {
        return parent::install()
            && $this->registerHook(['paymentOptions', 'displayPaymentReturn'])
            && $this->crearEstadoPedido();
    }

    public function hookPaymentOptions(array $params): array
    {
        if (!$this->active) {
            return [];
        }

        $opcion = new PaymentOption();
        $opcion
            ->setModuleName($this->name)
            ->setCallToActionText('Acordar el pago con la tienda')
            ->setAction($this->context->link->getModuleLink($this->name, 'validation', [], true))
            ->setAdditionalInformation('<p>No pagas nada ahora. Te escribiremos por WhatsApp para acordar el pago y la entrega. Si hay gastos de envío, te los diremos antes.</p>');

        return [$opcion];
    }

    public function hookDisplayPaymentReturn(array $params): string
    {
        $pedido = $params['order'] ?? null;
        if (!$this->active || !Validate::isLoadedObject($pedido)) {
            return '';
        }

        $direccion = new Address((int) $pedido->id_address_delivery);
        $this->context->smarty->assign([
            'referencia' => $pedido->reference,
            'telefono' => $direccion->phone ?: $direccion->phone_mobile,
        ]);

        return $this->fetch('module:pagoacordado/views/templates/hook/payment_return.tpl');
    }

    /** Idempotente: si el estado ya existe de una instalación anterior, lo reutiliza. */
    private function crearEstadoPedido(): bool
    {
        $idEstado = (int) Configuration::get(self::CONFIG_ESTADO);
        if ($idEstado && Validate::isLoadedObject(new OrderState($idEstado))) {
            return true;
        }

        $estado = new OrderState();
        $estado->module_name = $this->name;
        $estado->color = '#C97B94';
        $estado->paid = false;
        $estado->logable = false;
        $estado->invoice = false;
        $estado->send_email = false;
        foreach (Language::getLanguages(false) as $idioma) {
            $estado->name[(int) $idioma['id_lang']] = 'Pendiente de acordar pago';
        }

        return $estado->add() && Configuration::updateValue(self::CONFIG_ESTADO, (int) $estado->id);
    }
}
