<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Página /pedir-personalizado: muestra el formulario, comprueba los datos y los guarda.
 */
class PedidoPersonalizadoFormularioModuleFrontController extends ModuleFrontController
{
    private const ID_PAGINA_PRIVACIDAD = 6;

    private $valores = ['descripcion' => '', 'nombre' => '', 'telefono' => ''];

    public function postProcess()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return;
        }
        // Si se supera post_max_size, PHP descarta el formulario entero y llega vacío.
        if (!$_POST) {
            $this->errors[] = 'La imagen pesa demasiado. El máximo son 10 MB.';

            return;
        }
        // Campo trampa: una persona no lo ve; un robot lo rellena. Se le dice que todo ha ido bien.
        if (Tools::getValue('web') !== '') {
            $this->terminar();
        }

        $this->valores = [
            'descripcion' => $this->limpiar('descripcion'),
            'nombre' => $this->limpiar('nombre'),
            'telefono' => $this->limpiar('telefono'),
        ];
        $telefono = self::normalizarTelefono($this->valores['telefono']);
        $this->comprobar($telefono);
        if ($this->errors) {
            return;
        }

        try {
            $imagen = $this->leerImagen();
        } catch (RuntimeException $e) {
            $this->errors[] = $e->getMessage();

            return;
        }

        try {
            $id = PeticionPersonalizada::registrar(
                $this->valores['nombre'],
                (string) $telefono,
                $this->valores['descripcion'],
                $this->idProducto(),
                $imagen
            );
        } catch (Throwable $e) {
            PrestaShopLogger::addLog('pedidopersonalizado: ' . $e->getMessage(), 3);
            $this->errors[] = 'No hemos podido guardar tu idea. Inténtalo dentro de unos minutos.';

            return;
        }

        // Ya está guardada: si falla el envío, el cliente no tiene que repetir nada.
        try {
            PeticionPersonalizada::enviar($id);
        } catch (Throwable $e) {
            PrestaShopLogger::addLog('pedidopersonalizado: petición ' . $id . ': ' . $e->getMessage(), 3);
        }

        $this->terminar();
    }

    public function initContent()
    {
        parent::initContent();

        $idProducto = $this->idProducto();
        $producto = $idProducto ? new Product($idProducto, false, (int) $this->context->language->id) : null;

        $this->context->smarty->assign([
            'enviado' => (bool) Tools::getValue('enviado'),
            'valores' => $this->valores,
            'id_producto' => $idProducto,
            'nombre_producto' => $producto ? $producto->name : '',
            'url_formulario' => $this->context->link->getModuleLink('pedidopersonalizado', 'formulario'),
            'url_privacidad' => $this->context->link->getCMSLink(self::ID_PAGINA_PRIVACIDAD),
            'token_formulario' => Tools::getToken(false),
        ]);
        $this->setTemplate('module:pedidopersonalizado/views/templates/front/formulario.tpl');
    }

    public function getTemplateVarPage()
    {
        $pagina = parent::getTemplateVarPage();
        $pagina['meta']['title'] = 'Pide tu pieza personalizada';
        $pagina['meta']['description'] = 'Cuéntanos tu idea y la tejemos a mano para ti.';

        return $pagina;
    }

    private function comprobar(?string $telefono): void
    {
        $largo = mb_strlen($this->valores['descripcion']);
        $largoNombre = mb_strlen($this->valores['nombre']);

        if (!$this->isTokenValid()) {
            $this->errors[] = 'La página ha caducado. Vuelve a enviar el formulario.';
        }
        if ($largo < 10 || $largo > 800) {
            $this->errors[] = 'Cuéntanos tu idea con entre 10 y 800 caracteres.';
        }
        if ($largoNombre < 2 || $largoNombre > 60) {
            $this->errors[] = 'Escribe tu nombre.';
        }
        if ($telefono === null) {
            $this->errors[] = 'Revisa tu WhatsApp. Si no es de España, añade el prefijo, por ejemplo +33.';
        }
        if (Tools::getValue('privacidad') !== '1') {
            $this->errors[] = 'Tienes que aceptar la política de privacidad.';
        }
        if (!$this->errors && PeticionPersonalizada::limiteSuperado()) {
            $this->errors[] = 'Hemos recibido muchas peticiones seguidas. Inténtalo más tarde.';
        }
    }

    private function leerImagen(): ?string
    {
        $archivo = $_FILES['imagen'] ?? null;
        if (!is_array($archivo) || is_array($archivo['error']) || $archivo['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        return ImagenSegura::convertir($archivo);
    }

    private function limpiar(string $campo): string
    {
        $valor = Tools::getValue($campo);
        if (!is_string($valor)) {
            return '';
        }
        $valor = str_replace("\r\n", "\n", $valor);

        return trim((string) preg_replace('/[\x00-\x09\x0B-\x1F\x7F]/u', ' ', $valor));
    }

    /** Devuelve el número como lo quiere WhatsApp: solo cifras y con prefijo. Null si no es válido. */
    private static function normalizarTelefono(string $telefono): ?string
    {
        $limpio = preg_replace('/[\s().\-]/', '', $telefono);
        if (preg_match('/^(?:\+|00)([1-9]\d{7,14})$/', $limpio, $partes)) {
            return $partes[1];
        }
        if (preg_match('/^[6-9]\d{8}$/', $limpio)) {
            return '34' . $limpio;
        }

        return preg_match('/^34[6-9]\d{8}$/', $limpio) ? $limpio : null;
    }

    /** Solo se acepta un producto que exista y esté a la venta. */
    private function idProducto(): int
    {
        $id = (int) Tools::getValue('id_product');
        if ($id <= 0) {
            return 0;
        }
        $producto = new Product($id);

        return Validate::isLoadedObject($producto) && $producto->active ? $id : 0;
    }

    /** Redirige tras guardar: así, al recargar la página no se envía dos veces. */
    private function terminar(): void
    {
        Tools::redirect($this->context->link->getModuleLink('pedidopersonalizado', 'formulario', ['enviado' => 1]));
        exit;
    }
}
