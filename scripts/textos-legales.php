<?php
// Adapta las páginas legales al modelo sin pago online.
// Por defecto solo ensaya y saca una copia por la salida estándar. Con APLICAR=1, guarda.
// Todo o nada: si falta una sola frase, no se guarda ninguna página.
require '/var/www/html/config/config.inc.php';

const FECHA = 'Última actualización: 25 de diciembre de 2026.';

function avisar(string $texto): void
{
    file_put_contents('php://stderr', $texto . "\n");
}

function textoPlano(string $html): string
{
    $texto = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

    return trim(preg_replace('/\s+/u', ' ', $texto));
}

// Cambia el bloque cuyo texto empieza por $inicio. Con null, lo borra.
// {enlace|texto} conserva el enlace que ya tenía el bloque o, si no había, pone el texto.
function cambiarBloque(string $html, string $inicio, ?string $nuevo, int &$veces): string
{
    $veces = 0;

    return preg_replace_callback(
        '~<(p|li|h[1-4])\b([^>]*)>(.*?)</\1>~su',
        function (array $m) use ($inicio, $nuevo, &$veces): string {
            if (!str_starts_with(textoPlano($m[3]), $inicio)) {
                return $m[0];
            }
            ++$veces;
            if ($nuevo === null) {
                return '';
            }
            $enlace = preg_match('~<a\b.*?</a>~su', $m[3], $a) ? $a[0] : null;
            $contenido = preg_replace_callback(
                '~\{enlace\|([^}]*)\}~u',
                fn (array $e): string => $enlace ?? $e[1],
                $nuevo
            );

            return "<{$m[1]}{$m[2]}>{$contenido}</{$m[1]}>";
        },
        $html
    );
}

$idIdioma = (int) Configuration::get('PS_LANG_DEFAULT');
$aplicar = getenv('APLICAR') === '1';
$email = htmlspecialchars((string) Configuration::get('PS_SHOP_EMAIL'), ENT_QUOTES, 'UTF-8');

$cambios = [
    // Envíos y recogida
    1 => [
        'Todos los pedidos se envían con Correos' => 'Normalmente enviamos con Correos, con número de seguimiento para que puedas saber en todo momento dónde está tu paquete.',
        'Pedidos de hasta 40' => 'El precio del envío varía según el pedido.',
        'Pedidos de más de 40' => 'Te lo diremos por WhatsApp antes de que pagues nada.',
        'Los gastos de envío se muestran siempre' => 'Al hacer el pedido verás la entrega como «A convenir»: no significa que el envío sea gratuito. Hasta que aceptes el total y pagues, puedes cancelar el pedido sin coste.',
        'Si estás en Barcelona, puedes elegir' => 'Si estás en Barcelona, puedes recoger tu pedido en mano, sin gastos de envío. Nos pondremos en contacto contigo para acordar el lugar y la hora, y puedes pagar en efectivo en ese momento.',
    ],
    // Términos y condiciones
    3 => [
        'Los precios se muestran en euros' => 'Los precios se muestran en euros e incluyen los impuestos aplicables. Los gastos de envío no están incluidos: te los comunicamos por WhatsApp antes de que pagues. Consulta la página de {enlace|Envíos y recogida}.',
        'Una vez realizado el pedido' => 'Al enviar el pedido no se realiza ningún pago. Recibirás un correo de confirmación y te escribiremos por WhatsApp para acordar el pago y la entrega. El contrato se considera celebrado cuando se confirma el pago.',
        'Tarjeta de crédito o débito' => 'Bizum',
        'PayPal' => null,
        'Si pagas por transferencia' => 'La forma de pago se acuerda contigo después de recibir el pedido. Si pagas por Bizum o transferencia, el pedido se prepara cuando se recibe el pago.',
        'Los datos que nos facilitas se usan solo' => 'Los datos que nos facilitas se usan solo para gestionar tu pedido y comunicarnos contigo. No se ceden a terceros salvo a la empresa de transporte y a los proveedores necesarios para gestionar tu pedido, que se detallan en la Política de privacidad. Puedes solicitar el acceso, rectificación o eliminación de tus datos escribiendo a {enlace|' . $email . '}.',
        'Estas condiciones se rigen' => 'Estas condiciones se rigen por la legislación española. En caso de conflicto, puedes contactarnos primero para buscar una solución amistosa. También puedes acudir a los servicios de consumo de tu ayuntamiento o comunidad autónoma.',
    ],
    // Sobre nosotros
    4 => [
        '¿Tienes una idea en mente?' => '¿Tienes una idea en mente? Unos colores especiales, un animal o un regalo para una ocasión única... Escríbenos a {enlace|' . $email . '} y lo tejemos para ti.',
    ],
    // Política de privacidad
    6 => [
        'Gestión de pedidos:' => '<strong>Gestión de pedidos:</strong> nombre, apellidos, dirección, teléfono y correo electrónico, para contactar contigo por WhatsApp, acordar el pago y la entrega, y preparar y enviar tus compras. Base legal: ejecución del contrato de compraventa.',
        'Cuenta de cliente:' => null,
        'Boletín de novedades:' => null,
        'Mientras mantengas tu cuenta' => 'Conservamos los datos de tus pedidos el tiempo necesario para gestionarlos y, después, durante los plazos legales aplicables (por ejemplo, seis años para la documentación contable y fiscal).',
        'Proveedores de pago' => 'Entidades bancarias, cuando pagas por Bizum o transferencia.</li><li>WhatsApp, para hablar contigo sobre tu pedido, y Telegram, que usamos para recibir el aviso interno de cada pedido.',
        'Puedes ejercer tus derechos' => 'Puedes ejercer tus derechos de acceso, rectificación, supresión, oposición, limitación del tratamiento y portabilidad, así como retirar tu consentimiento, escribiendo a {enlace|' . $email . '}.',
        'Para comprar en esta tienda' => 'Para comprar en esta tienda debes ser mayor de 14 años.',
        'Última actualización' => FECHA,
    ],
    // Política de cookies
    7 => [
        'Cookies de terceros al pagar' => null,
        'Si eliges pagar con PayPal' => null,
        'Última actualización' => FECHA,
    ],
];

$pagoSeguro = <<<HTML
<h2>Pago seguro</h2>
<p>En Arte y Crochet no pagas al hacer el pedido. Cuando lo recibimos, te escribimos por WhatsApp para acordar contigo la entrega y la forma de pago.</p>
<h3>Bizum</h3>
<p>Te daremos el número por WhatsApp. Prepararemos tu pedido en cuanto recibamos el pago.</p>
<h3>Transferencia bancaria</h3>
<p>Te enviaremos los datos bancarios por WhatsApp. Prepararemos tu pedido en cuanto recibamos el pago.</p>
<h3>Efectivo (solo Barcelona)</h3>
<p>Si recoges tu pedido en mano en Barcelona, puedes pagar en efectivo en ese momento.</p>
<h3>Compra con tranquilidad</h3>
<p>Nunca te pediremos los datos de tu tarjeta, contraseñas ni códigos de tu banco.</p>
<p>¿Tienes alguna duda sobre el pago? Escríbenos a <a href="mailto:{$email}">{$email}</a>.</p>
HTML;

$paginas = [];
$copia = [];
$fallos = 0;

foreach ($cambios as $id => $lista) {
    $pagina = new CMS($id);
    $html = (string) ($pagina->content[$idIdioma] ?? '');
    $copia[$id] = $html;
    avisar("Página $id - " . ($pagina->meta_title[$idIdioma] ?? '¿?'));
    foreach ($lista as $inicio => $nuevo) {
        $veces = 0;
        $html = cambiarBloque($html, $inicio, $nuevo, $veces);
        $correcto = $veces === 1;
        $fallos += $correcto ? 0 : 1;
        avisar(($correcto ? '  OK    ' : "  FALLO ($veces) ") . $inicio);
    }
    $pagina->content[$idIdioma] = $html;
    $paginas[] = $pagina;
}

$pagina = new CMS(5);
$copia[5] = (string) ($pagina->content[$idIdioma] ?? '');
$pagina->content[$idIdioma] = $pagoSeguro;
$paginas[] = $pagina;
avisar('Página 5 - ' . ($pagina->meta_title[$idIdioma] ?? '¿?') . ' (se reescribe entera)');

if ($fallos > 0) {
    avisar("RESULTADO: $fallos fallos. No se guarda nada.");
}
if (!$aplicar) {
    echo json_encode($copia, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), "\n";
    avisar('ENSAYO terminado: no se ha cambiado nada.');
    exit(0);
}
if ($fallos > 0) {
    exit(1);
}
foreach ($paginas as $pagina) {
    avisar('Página ' . $pagina->id . ($pagina->update() ? ' guardada' : ' ERROR al guardar'));
}
