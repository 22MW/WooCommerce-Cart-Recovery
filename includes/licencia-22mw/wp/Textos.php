<?php
/**
 * Núcleo de licencias 22MW · capa WordPress: textos.
 *
 * Adaptado a WooCommerce Cart Recovery (D-LIC-31 · Idioma base de los textos del núcleo): inglés
 * como texto base, traducibles con el dominio de texto del plugin (castellano, catalán y alemán
 * en sus .po). Es el único archivo del núcleo que se adapta; los métodos no cambian.
 *
 * @package WCCR\Licencia22mw
 */

namespace WCCR\Licencia22mw;

defined( 'ABSPATH' ) || defined( 'MW22_LICENCIA_PRUEBAS' ) || exit;

final class Textos {

	/** D-LIC-10 · Etiquetas del estado. */
	public static function etiqueta( string $etiqueta ): string {
		switch ( $etiqueta ) {
			case Evaluacion::ACTIVA:
				return __( 'Active', 'woocommerce-cart-recovery' );
			case Evaluacion::CADUCADA:
				return __( 'Expired', 'woocommerce-cart-recovery' );
			case Evaluacion::REVOCADA:
				return __( 'Revoked', 'woocommerce-cart-recovery' );
			case Evaluacion::NO_VALIDA:
				return __( 'Not valid', 'woocommerce-cart-recovery' );
			case Evaluacion::SIN_COMPROBAR:
				return __( 'Not checked', 'woocommerce-cart-recovery' );
			default:
				return __( 'Inactive', 'woocommerce-cart-recovery' );
		}
	}

	/**
	 * Qué pasa y qué puede hacer quien administra la web.
	 */
	public static function explicacion( Evaluacion $ev ): string {
		switch ( $ev->motivo ) {
			case 'activa':
				return __( 'The license is active.', 'woocommerce-cart-recovery' );
			case 'heredada':
				return __( 'The license is active. The first check with the store is still pending and will run on its own.', 'woocommerce-cart-recovery' );
			case 'fallo':
				return __( 'The license could not be checked. Everything keeps working and it will be tried again.', 'woocommerce-cart-recovery' );
			case 'desactivada':
				return __( 'The license is deactivated on this site. Enter the activation key to activate it again.', 'woocommerce-cart-recovery' );
			case 'no_activada':
				return __( 'The license is not activated on this site (for example, because the domain changed or it was removed in My account ▸ My licenses). Enter the key again to activate it here.', 'woocommerce-cart-recovery' );
			case 'no_encontrada_pendiente':
				// Con el admin abierto la pantalla no tiene campo de clave: se quita con «Deactivate».
				return $ev->abierto
					? __( 'The store cannot find this key. If you regenerated it, click “Deactivate” and enter the new one. Otherwise it will be checked again on its own 24 hours after the first warning.', 'woocommerce-cart-recovery' )
					: __( 'The store cannot find this key. If you regenerated it, click “Change key” and enter the new one. Otherwise it will be checked again on its own 24 hours after the first warning.', 'woocommerce-cart-recovery' );
			case 'sin_contacto':
				return __( 'The license has not been checked with the store for more than 30 days. Click “Check” to try again.', 'woocommerce-cart-recovery' );
			case 'sin_prueba':
			case 'prueba_no_valida':
				return __( 'The license could not be checked. It will be tried again; you can also click “Check”.', 'woocommerce-cart-recovery' );
			case 'estado':
			case 'licencia_no_activa':
				return self::porEstado( (string) $ev->estado );
			case 'sin_clave':
				return __( 'Enter the activation key from your order or from My account ▸ My licenses.', 'woocommerce-cart-recovery' );
			default:
				return self::porCodigo( $ev->motivo );
		}
	}

	/**
	 * Mensaje tras una acción.
	 */
	public static function resultado( Resultado $r, Evaluacion $ev, ?string $aviso ): string {
		if ( null !== $aviso ) {
			return $aviso;
		}

		if ( ! $r->definitivo() ) {
			return self::transitorio( (string) $r->codigo );
		}

		if ( 'deactivate' === $r->accion ) {
			return __( 'License deactivated on this site.', 'woocommerce-cart-recovery' );
		}

		if ( Resultado::RECHAZO === $r->tipo && ! ( 'no_encontrada' === $r->codigo && 'no_encontrada_pendiente' === $ev->motivo ) ) {
			return 'licencia_no_activa' === $r->codigo ? self::porEstado( (string) $r->estado ) : self::porCodigo( (string) $r->codigo );
		}

		return self::explicacion( $ev );
	}

	public static function transitorio( string $motivo ): string {
		switch ( $motivo ) {
			case 'sin_conexion':
				return __( 'The store could not be reached. Nothing was changed and it will be tried again in an hour.', 'woocommerce-cart-recovery' );
			case 'limite':
				return __( 'Too many attempts in a row. Try again in a few minutes.', 'woocommerce-cart-recovery' );
			case 'tienda_sin_conexion':
				return __( 'The store cannot check licenses right now. Nothing was changed and it will be tried again.', 'woocommerce-cart-recovery' );
			case 'tienda_sin_configurar':
				return __( 'The store is not ready to check licenses. Let the seller of the plugin know.', 'woocommerce-cart-recovery' );
			case 'falta_producto':
				return __( 'Update the plugin to activate or check the license.', 'woocommerce-cart-recovery' );
			case 'datos_no_validos':
				return __( 'The store did not accept the data sent. Nothing was changed.', 'woocommerce-cart-recovery' );
			case 'reloj':
				return __( 'The clock of this server is wrong. Fix it and check again.', 'woocommerce-cart-recovery' );
			case 'sin_sodium':
				return __( 'This server cannot verify the signature of the store. Let your hosting provider know.', 'woocommerce-cart-recovery' );
			default:
				return __( 'The answer of the store could not be verified. Nothing was changed.', 'woocommerce-cart-recovery' );
		}
	}

	public static function porEstado( string $estado ): string {
		switch ( $estado ) {
			case 'expirada':
				return __( 'The license has expired. Renew it in the store and click “Check”.', 'woocommerce-cart-recovery' );
			case 'revocada':
				return __( 'The license has been revoked.', 'woocommerce-cart-recovery' );
			case 'suspendida':
				return __( 'The license is suspended.', 'woocommerce-cart-recovery' );
			default:
				return __( 'The license is not valid.', 'woocommerce-cart-recovery' );
		}
	}

	public static function porCodigo( string $codigo ): string {
		switch ( $codigo ) {
			case 'no_encontrada':
				return __( 'This key does not exist in the store. If you regenerated it, enter the new one.', 'woocommerce-cart-recovery' );
			case 'otro_producto':
				return __( 'This key belongs to another product.', 'woocommerce-cart-recovery' );
			case 'no_activada':
				return __( 'The license is not activated on this site. Enter the key again to activate it here.', 'woocommerce-cart-recovery' );
			case 'limite_dominios':
				return __( 'The license is already in use on all the sites it allows. Remove one in My account ▸ My licenses and try again.', 'woocommerce-cart-recovery' );
			case 'dominio_no_permitido':
				return __( 'This license is only valid for certain domains and this one is not among them.', 'woocommerce-cart-recovery' );
			default:
				return __( 'The license is not valid.', 'woocommerce-cart-recovery' );
		}
	}

	public static function bloqueado(): string {
		return __( 'Activate the license to change the plugin settings. Nothing was changed.', 'woocommerce-cart-recovery' );
	}

	public static function enlaceLicencia(): string {
		return __( 'License', 'woocommerce-cart-recovery' );
	}

	public static function enlaceActivar(): string {
		return __( 'Activate license', 'woocommerce-cart-recovery' );
	}

	public static function yaActiva(): string {
		return __( 'There is already an active license on this site. Deactivate it first.', 'woocommerce-cart-recovery' );
	}

	public static function claveNoValida(): string {
		return __( 'Enter a valid activation key, exactly as it appears in your order or in My account ▸ My licenses.', 'woocommerce-cart-recovery' );
	}

	public static function sinClave(): string {
		return __( 'There is no license on this site.', 'woocommerce-cart-recovery' );
	}

	public static function usarDesactivar(): string {
		return __( 'The license is active: use “Deactivate” to release this site.', 'woocommerce-cart-recovery' );
	}

	public static function ocupado(): string {
		return __( 'Another license action is in progress. Try again in a moment.', 'woocommerce-cart-recovery' );
	}

	public static function olvidada(): string {
		return __( 'Key removed from this site. You can enter another one.', 'woocommerce-cart-recovery' );
	}

	public static function sinPermiso(): string {
		return __( 'You do not have permission to manage the license.', 'woocommerce-cart-recovery' );
	}

	public static function accionDesconocida(): string {
		return __( 'Invalid action.', 'woocommerce-cart-recovery' );
	}

	public static function tiendaDesconocida(): string {
		return __( 'The store of this license is not known. Enter the activation key again.', 'woocommerce-cart-recovery' );
	}

	public static function sinHttps(): string {
		return __( 'The store address must use HTTPS.', 'woocommerce-cart-recovery' );
	}

	public static function sinTienda(): string {
		return __( 'Activate the license to check for updates.', 'woocommerce-cart-recovery' );
	}

	public static function actualizacionesSinRespuesta(): string {
		return __( 'The store did not answer. It will be checked again later.', 'woocommerce-cart-recovery' );
	}

	/**
	 * @param array<string, mixed> $info
	 */
	public static function actualizacion( array $info, bool $ofrece, bool $esLaTienda ): string {
		if ( empty( $info['hay'] ) ) {
			return __( 'You have the latest version.', 'woocommerce-cart-recovery' );
		}

		/* translators: %s: version number */
		$texto = sprintf( __( 'A new version is available: %s.', 'woocommerce-cart-recovery' ), (string) $info['version'] );

		if ( $esLaTienda ) {
			return $texto . ' ' . __( 'This site is the store: update by uploading the ZIP in Plugins ▸ Add New ▸ Upload Plugin.', 'woocommerce-cart-recovery' );
		}

		if ( $ofrece && '' === (string) ( $info['firma'] ?? '' ) ) {
			return $texto . ' ' . self::paqueteSinFirma();
		}

		return $texto . ' ' . ( $ofrece
			? __( 'Install it from Plugins.', 'woocommerce-cart-recovery' )
			: __( 'Activate the license to install it.', 'woocommerce-cart-recovery' ) );
	}

	public static function sinNotas(): string {
		return __( 'No release notes.', 'woocommerce-cart-recovery' );
	}

	public static function descargaSinLicencia(): string {
		return __( 'An active license is needed to install updates.', 'woocommerce-cart-recovery' );
	}

	public static function descargaFallida(): string {
		return __( 'The update could not be downloaded. Try again later.', 'woocommerce-cart-recovery' );
	}

	public static function paqueteSinFirma(): string {
		return __( 'This version is not signed by its author and is not installed. Let the author of the plugin know.', 'woocommerce-cart-recovery' );
	}

	public static function paqueteNoValido(): string {
		return __( 'The downloaded file does not match the one signed by the author and is not installed. Let the author of the plugin know.', 'woocommerce-cart-recovery' );
	}
}
