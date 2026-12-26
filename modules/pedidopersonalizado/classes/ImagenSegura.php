<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Convierte la imagen que sube un desconocido en un JPEG nuevo, hecho por nosotros.
 *
 * No nos fiamos del nombre ni del tipo que declara el navegador: miramos el contenido y volvemos a
 * dibujar los píxeles. Así desaparece lo que viniera escondido, y también la ubicación GPS de la foto.
 */
class ImagenSegura
{
    private const TIPOS = ['image/jpeg', 'image/png', 'image/webp'];
    private const BYTES_MAXIMO = 10 * 1024 * 1024;
    private const PIXELES_MAXIMO = 50000000;
    private const LADO_MAXIMO = 1600;
    private const CALIDAD = 82;

    /**
     * @param array $archivo Elemento de $_FILES
     *
     * @throws RuntimeException con un mensaje que se puede enseñar al cliente
     */
    public static function convertir(array $archivo): string
    {
        $error = $archivo['error'] ?? UPLOAD_ERR_NO_FILE;
        if (in_array($error, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            throw new RuntimeException('La imagen pesa demasiado. El máximo son 10 MB.');
        }
        if ($error !== UPLOAD_ERR_OK || !is_uploaded_file($archivo['tmp_name'])) {
            throw new RuntimeException('No se ha podido subir la imagen. Inténtalo otra vez.');
        }

        return self::redibujar($archivo['tmp_name']);
    }

    public static function redibujar(string $ruta): string
    {
        if (filesize($ruta) > self::BYTES_MAXIMO) {
            throw new RuntimeException('La imagen pesa demasiado. El máximo son 10 MB.');
        }

        $tipo = (new finfo(FILEINFO_MIME_TYPE))->file($ruta);
        $medidas = @getimagesize($ruta);
        if (!in_array($tipo, self::TIPOS, true) || !$medidas) {
            throw new RuntimeException('El archivo tiene que ser una imagen JPG, PNG o WebP.');
        }

        // Un archivo pequeño puede ocupar gigas de memoria al abrirse: se miran las medidas antes.
        if ($medidas[0] * $medidas[1] > self::PIXELES_MAXIMO) {
            throw new RuntimeException('La imagen es demasiado grande. Prueba con una más pequeña.');
        }

        $original = @imagecreatefromstring((string) file_get_contents($ruta));
        if (!$original) {
            throw new RuntimeException('La imagen está dañada. Prueba con otra.');
        }

        $escala = min(1, self::LADO_MAXIMO / max($medidas[0], $medidas[1]));
        $ancho = max(1, (int) round($medidas[0] * $escala));
        $alto = max(1, (int) round($medidas[1] * $escala));

        // Fondo blanco: el JPEG no tiene transparencia.
        $nueva = imagecreatetruecolor($ancho, $alto);
        imagefill($nueva, 0, 0, imagecolorallocate($nueva, 255, 255, 255));
        imagecopyresampled($nueva, $original, 0, 0, 0, 0, $ancho, $alto, $medidas[0], $medidas[1]);
        unset($original);

        $nueva = self::enderezar($nueva, $ruta, $tipo);

        ob_start();
        imagejpeg($nueva, null, self::CALIDAD);

        return (string) ob_get_clean();
    }

    /** El móvil guarda la foto girada y apunta el giro en los metadatos, que nosotros eliminamos. */
    private static function enderezar(GdImage $imagen, string $ruta, string $tipo): GdImage
    {
        if ($tipo !== 'image/jpeg' || !function_exists('exif_read_data')) {
            return $imagen;
        }

        $datos = @exif_read_data($ruta);
        $grados = [3 => 180, 6 => 270, 8 => 90][$datos['Orientation'] ?? 1] ?? 0;

        return $grados ? imagerotate($imagen, $grados, 0) : $imagen;
    }
}
