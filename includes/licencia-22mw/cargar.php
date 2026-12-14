<?php
/**
 * Núcleo de licencias 22MW · cargador.
 *
 * Un `require_once` de este archivo carga todo el núcleo (sin Composer). El namespace
 * `WCCR\Licencia22mw` se sustituye por el del plugin al copiarlo: así dos plugins 22MW en
 * la misma web nunca chocan, aunque lleven versiones distintas del núcleo.
 *
 * @package WCCR\Licencia22mw
 */

defined( 'ABSPATH' ) || defined( 'MW22_LICENCIA_PRUEBAS' ) || exit;

require_once __DIR__ . '/Normalizar.php';
require_once __DIR__ . '/Prueba.php';
require_once __DIR__ . '/Paquete.php';
require_once __DIR__ . '/Contexto.php';
require_once __DIR__ . '/Resultado.php';
require_once __DIR__ . '/Respuesta.php';
require_once __DIR__ . '/Estado.php';
require_once __DIR__ . '/Heredada.php';
require_once __DIR__ . '/Evaluacion.php';
require_once __DIR__ . '/Motor.php';

// Capa WordPress: solo dentro de WordPress (las pruebas puras no la necesitan).
if ( defined( 'ABSPATH' ) ) {
	require_once __DIR__ . '/wp/Textos.php';
	require_once __DIR__ . '/wp/Actualizaciones.php';
	require_once __DIR__ . '/wp/Licencia.php';
}
