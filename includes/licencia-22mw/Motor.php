<?php
/**
 * Núcleo de licencias 22MW · lógica pura (sin WordPress).
 *
 * Máquina de estados. Dos funciones sin efectos:
 *
 * - evaluar(): qué se ve ahora (abierto, etiqueta, motivo) a partir de lo guardado.
 * - aplicar(): cómo cambia lo guardado con el resultado de una llamada.
 *
 * Decisiones que aplica:
 * - D-LIC-01 · Respuestas firmadas: solo lo firmado cambia lo que se sabe.
 * - D-LIC-02 · Abierto sin conexión solo con prueba.
 * - D-LIC-03 · Lista de códigos que cierran el admin.
 * - D-LIC-04 · Cierre por clave inexistente: segundo `no_encontrada` seguido con ≥ 24 h
 *   entre ambos, medido con `emitido` firmado.
 * - D-LIC-07 · Cierre por caducidad sin contacto y D-LIC-18 · Antigüedad máxima de la
 *   prueba sin conexión: la prueba «activa» vale 30 días desde su `emitido`.
 * - D-LIC-10 · Etiquetas del estado.
 * - D-LIC-11 · Web con otro dominio: `no_activada` olvida la clave y vuelve a pedirla.
 *
 * @package WCCR\Licencia22mw
 */

namespace WCCR\Licencia22mw;

defined( 'ABSPATH' ) || defined( 'MW22_LICENCIA_PRUEBAS' ) || exit;

final class Motor {

	private const ACCIONES_ESTADO = array( 'activate', 'validate' );

	public static function evaluar( Estado $e, Contexto $ctx, int $ahora ): Evaluacion {
		$ev             = new Evaluacion();
		$ev->tieneClave = '' !== $e->clave;
		$ev->contacto   = $e->contacto;
		$ev->fallo      = $e->fallo;

		if ( '' === $e->clave ) {
			$ev->motivo = in_array( $e->aviso, array( 'desactivada', 'no_activada' ), true ) ? $e->aviso : 'sin_clave';

			return $ev;
		}

		$pendiente = null !== self::pendienteValida( $e, $ctx, $ahora );
		$c         = '' === $e->prueba ? null : $ctx->comprobar( $e->prueba, $e->clave, self::ACCIONES_ESTADO, null, $ahora );

		if ( null !== $c ) {
			$ev->estado  = $c['estado'];
			$ev->expira  = $c['expira'];
			$ev->emitido = $c['emitido'];

			if ( null !== $c['error'] ) {
				$ev->motivo   = $c['error'];
				$ev->etiqueta = 'licencia_no_activa' === $c['error'] ? self::etiquetaEstado( (string) $c['estado'] ) : self::etiquetaCodigo( $c['error'] );

				return $ev;
			}

			if ( 'activa' !== $c['estado'] ) {
				$ev->motivo   = 'estado';
				$ev->etiqueta = self::etiquetaEstado( (string) $c['estado'] );

				return $ev;
			}

			if ( $ahora - $c['emitido'] <= $ctx->maxSinContacto ) {
				$ev->abierto = true;

				if ( $pendiente ) {
					$ev->motivo   = 'no_encontrada_pendiente';
					$ev->etiqueta = Evaluacion::SIN_COMPROBAR;
				} elseif ( null !== $e->fallo ) {
					$ev->motivo   = 'fallo';
					$ev->etiqueta = Evaluacion::SIN_COMPROBAR;
				} else {
					$ev->motivo   = 'activa';
					$ev->etiqueta = Evaluacion::ACTIVA;
				}

				return $ev;
			}

			// D-LIC-18 (y D-LIC-07): más de 30 días sin una respuesta firmada.
			$ev->motivo   = 'sin_contacto';
			$ev->etiqueta = ( null !== $c['expira'] && $c['expira'] < $ahora ) ? Evaluacion::CADUCADA : Evaluacion::SIN_COMPROBAR;

			return $ev;
		}

		if ( Heredada::valida( $e->heredada, $e->clave, $ctx, $ahora ) ) {
			$ev->abierto  = true;
			$ev->motivo   = 'heredada';
			$ev->etiqueta = null === $e->fallo ? Evaluacion::ACTIVA : Evaluacion::SIN_COMPROBAR;

			return $ev;
		}

		$ev->etiqueta = Evaluacion::SIN_COMPROBAR;

		if ( $pendiente ) {
			$ev->motivo = 'no_encontrada_pendiente';
		} elseif ( '' !== $e->prueba || null !== $e->heredada ) {
			$ev->motivo = 'prueba_no_valida';
		} else {
			$ev->motivo = 'sin_prueba';
		}

		return $ev;
	}

	/**
	 * Lo guardado después de una llamada.
	 *
	 * @param Estado    $e      Lo guardado antes (no se modifica).
	 * @param Resultado $r      Resultado de la llamada.
	 * @param string    $clave  Clave enviada.
	 * @param string    $tienda Código de tienda usado.
	 */
	public static function aplicar( Estado $e, Resultado $r, string $clave, string $tienda, Contexto $ctx, int $ahora ): Estado {
		$n          = clone $e;
		$mismaClave ='' !== $e->clave && hash_equals( Normalizar::clave( $e->clave ), Normalizar::clave( $clave ) );

		if ( 'deactivate' === $r->accion ) {
			$yaNoEsta = Resultado::RECHAZO === $r->tipo && in_array( $r->codigo, array( 'no_activada', 'no_encontrada' ), true );

			if ( Resultado::CORRECTO === $r->tipo || $yaNoEsta ) {
				$n->olvidarClave( 'desactivada' );
			}

			if ( $r->definitivo() && null !== $r->contenido ) {
				$n->contacto = $ahora;
			}

			return $n;
		}

		// Activar otra clave: solo un `activa` firmado la guarda; lo demás no toca nada.
		if ( 'activate' === $r->accion && ! $mismaClave ) {
			if ( Resultado::CORRECTO === $r->tipo && 'activa' === $r->estado ) {
				$n          = new Estado();
				$n->clave   = $clave;
				$n->tienda  = $tienda;
				$n->prueba  = $r->prueba;
				$n->contacto = $ahora;
			}

			return $n;
		}

		if ( ! $r->definitivo() ) {
			$n->fallo = array(
				'cuando'     => $ahora,
				'motivo'     => (string) $r->codigo,
				'mensaje'    => $r->mensaje,
				'reintentar' => $r->reintentarEn,
			);

			return $n;
		}

		$n->fallo    = null;
		$n->aviso    = '';
		$n->contacto = $ahora;

		if ( 'activate' === $r->accion && '' !== $tienda ) {
			$n->tienda = $tienda;
		}

		if ( Resultado::CORRECTO === $r->tipo ) {
			$n->prueba    = $r->prueba;
			$n->pendiente = '';
			$n->heredada  = null;

			return $n;
		}

		if ( 'no_activada' === $r->codigo ) {
			$n->olvidarClave( 'no_activada' );

			return $n;
		}

		if ( 'no_encontrada' === $r->codigo ) {
			$primera = self::pendienteValida( $e, $ctx, $ahora );

			if ( null === $primera ) {
				$n->pendiente = $r->prueba;

				return $n;
			}

			if ( $r->emitido() - (int) $primera['emitido'] >= $ctx->esperaNoEncontrada ) {
				$n->prueba    = $r->prueba;
				$n->pendiente = '';
				$n->heredada  = null;
			}

			return $n;
		}

		// otro_producto, limite_dominios, dominio_no_permitido, licencia_no_activa.
		$n->prueba    = $r->prueba;
		$n->pendiente = '';
		$n->heredada  = null;

		return $n;
	}

	/**
	 * Primer `no_encontrada` guardado, si es de esta clave, web y plugin.
	 *
	 * @return array<string, mixed>|null
	 */
	public static function pendienteValida( Estado $e, Contexto $ctx, int $ahora ): ?array {
		if ( '' === $e->pendiente || '' === $e->clave ) {
			return null;
		}

		$c = $ctx->comprobar( $e->pendiente, $e->clave, self::ACCIONES_ESTADO, null, $ahora );

		return ( null !== $c && 'no_encontrada' === $c['error'] ) ? $c : null;
	}

	public static function etiquetaEstado( string $estado ): string {
		switch ( $estado ) {
			case 'activa':
				return Evaluacion::ACTIVA;
			case 'expirada':
				return Evaluacion::CADUCADA;
			case 'revocada':
			case 'suspendida':
				return Evaluacion::REVOCADA;
			default:
				return Evaluacion::NO_VALIDA;
		}
	}

	public static function etiquetaCodigo( string $codigo ): string {
		switch ( $codigo ) {
			case 'no_activada':
			case 'limite_dominios':
			case 'dominio_no_permitido':
				return Evaluacion::INACTIVA;
			default:
				return Evaluacion::NO_VALIDA;
		}
	}
}
