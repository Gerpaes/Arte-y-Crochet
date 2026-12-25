<?php

use PrestaShop\PrestaShop\Core\Payment\PaymentOption;

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/classes/AvisoPedido.php';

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
        $this->version = '0.2.0';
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
            && $this->registerHook(['paymentOptions', 'displayPaymentReturn', 'actionValidateOrder'])
            && $this->crearEstadoPedido()
            && AvisoPedido::crearTabla();
    }

    /** Página de configuración: a dónde y con qué secreto se avisa. */
    public function getContent(): string
    {
        $aviso = '';
        if (Tools::isSubmit('guardarPagoAcordado')) {
            $url = trim((string) Tools::getValue(AvisoPedido::CONFIG_URL));
            $secreto = trim((string) Tools::getValue(AvisoPedido::CONFIG_SECRETO));

            if (!filter_var($url, FILTER_VALIDATE_URL)) {
                $aviso = $this->displayError('La URL no es válida.');
            } else {
                Configuration::updateValue(AvisoPedido::CONFIG_URL, $url);
                if ($secreto !== '') {
                    Configuration::updateValue(AvisoPedido::CONFIG_SECRETO, $secreto);
                }
                $aviso = $this->displayConfirmation('Configuración guardada.');
            }
        }

        $formulario = new HelperForm();
        $formulario->module = $this;
        $formulario->name_controller = $this->name;
        $formulario->token = Tools::getAdminTokenLite('AdminModules');
        $formulario->currentIndex = AdminController::$currentIndex . '&configure=' . $this->name;
        $formulario->default_form_language = (int) Configuration::get('PS_LANG_DEFAULT');
        $formulario->submit_action = 'guardarPagoAcordado';
        $formulario->fields_value = [
            AvisoPedido::CONFIG_URL => Configuration::get(AvisoPedido::CONFIG_URL) ?: 'http://n8n:5678/webhook/pedido-nuevo',
            AvisoPedido::CONFIG_SECRETO => '',
        ];

        return $aviso . $formulario->generateForm([['form' => [
            'legend' => ['title' => 'Aviso de pedidos por Telegram (n8n)'],
            'input' => [
                ['type' => 'text', 'label' => 'URL del webhook', 'name' => AvisoPedido::CONFIG_URL, 'required' => true],
                ['type' => 'password', 'label' => 'Secreto', 'name' => AvisoPedido::CONFIG_SECRETO, 'desc' => 'Déjalo vacío para conservar el actual.'],
            ],
            'submit' => ['title' => 'Guardar'],
        ]]]);
    }

    /** El aviso es secundario: si falla, el pedido sigue adelante. */
    public function hookActionValidateOrder(array $params): void
    {
        $pedido = $params['order'] ?? null;
        if (!Validate::isLoadedObject($pedido) || $pedido->module !== $this->name) {
            return;
        }

        try {
            $this->desactivarPiezasUnicasAgotadas($pedido);
        } catch (Throwable $error) {
            PrestaShopLogger::addLog('pagoacordado: ' . $error->getMessage(), 3);
        }

        try {
            AvisoPedido::registrar((int) $pedido->id);
            AvisoPedido::enviar($pedido);
        } catch (Throwable $error) {
            PrestaShopLogger::addLog('pagoacordado: ' . $error->getMessage(), 3);
        }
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

    /** Pieza única = out_of_stock 0 (denegar pedidos sin stock). Misma regla que el bot. */
    private function desactivarPiezasUnicasAgotadas(Order $pedido): void
    {
        foreach ($pedido->getProducts() as $linea) {
            $idProducto = (int) $linea['product_id'];
            $esUnica = (int) StockAvailable::outOfStock($idProducto) === 0;
            $agotado = StockAvailable::getQuantityAvailableByProduct($idProducto) <= 0;

            if ($esUnica && $agotado) {
                $producto = new Product($idProducto);
                if ($producto->active) {
                    $producto->toggleStatus();
                }
            }
        }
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
