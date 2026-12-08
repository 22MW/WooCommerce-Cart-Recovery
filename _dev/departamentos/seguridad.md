# Seguridad

## Última actualización

2026-06-24

## Resumen humano

Revisión de seguridad de lectura ejecutada. El plugin tiene buenas bases en admin/AJAX/SQL/escaping, pero quedan riesgos relevantes en PII, tokens de recuperación y updater.

## Descubierto

- Admin usa `manage_woocommerce` y AJAX admin con nonce/capability.
- AJAX público de captura usa nonce y sanitización, pero no rate limit propio.
- `email` y `cart_payload` se cifran; `customer_name` queda en claro.
- `email_hash` usa SHA-256 sin HMAC/sal específica.
- Cifrado AES-256-CBC sin autenticación/MAC y fallback silencioso si OpenSSL falla.
- Token de recuperación es válido hasta expiración y no se revoca individualmente tras click.
- Updater GitHub no valida checksum/firma del paquete.

## Hecho

- Revisadas superficies: admin, AJAX público/admin, SQL, tokens, PII, updater y uninstall.

## Pendiente

- Decidir corrección mínima de PII y tokens.
- Añadir rate limit al AJAX público si se aprueba.
- Definir política de verificación de paquetes del updater.

## No volver a investigar

- No se detectó SQLi confirmado en la revisión de lectura.
- Acceso directo bloqueado confirmado en archivos revisados.
- `_dev/` no debe guardar secretos.

## Riesgos o bloqueos

- Medio: PII parcialmente protegida.
- Medio: updater sin verificación criptográfica propia.
- Bajo/medio: token reutilizable hasta expiración.
- Bajo: preferencia visual guardada por GET sin nonce.

## Próximo paso recomendado

- Ejecutar bloque `S1`: endurecimiento PII/tokens/updater antes de release.
