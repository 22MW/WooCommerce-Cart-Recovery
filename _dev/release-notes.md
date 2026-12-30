# Release Notes Operativas

## Última actualización

2026-12-30

## Entrará en la próxima release

- 1.1.0 (preparada el 2026-12-30): licencia 22MW, admin con el kit 2.7.0, guías nuevas y publicación firmada. Detalle en `CHANGELOG.md`.

## Publicadas

- 0.2.8 (2026-12-08): release en GitHub (tag `v0.2.8`, `main` en `5b2e7db`, ZIP por el flujo de GitHub, revisado: sin `_dev/`, `tests/` ni `vendor/`, versión 0.2.8). P22, P24 a P35 y componente `.wccr-field-pair`. Probado: 218/218 tests, QA en Local. Sin probar: tarea de limpieza a su hora real, multisitio, vista lista y móvil, catalán y alemán en pantalla, Plugin Check sobre el ZIP instalado, QA partes 4 a 8.
- 0.2.7 (2026-12-08): release en GitHub (tag `v0.2.7`, `main` en `8bc9739`, ZIP por el flujo de GitHub). Suma a la 0.2.6 las etapas 1-3 de la revisión, los dos arreglos de las pruebas y las cabeceras WordPress 7.1 / WooCommerce 11.3. Probado: 146/146 tests, Plugin Check, captura de invitado en checkout clásico, Elementor y bloques (curl), aviso al borrar. Sin probar: QA partes 4 a 8, almacenamiento clásico, cron parado, Plugin Check sobre el ZIP instalado, navegador real en ventana privada.
- 0.2.6: no se publicó sola; incluida en la 0.2.7.

## Queda fuera

- `_dev/` queda fuera de cualquier ZIP, release o deploy público.
- Cambios de código: fuera de alcance de la auditoría completa.
- Commit/push/release/deploy: fuera de alcance de la auditoría completa.

## Validaciones pendientes

- Alinear versión entre cabecera del plugin, constante, `CHANGELOG.md`, `readme.txt` y `DOCUMENTATION.md`.
- Ejecutar QA funcional antes de publicar.
- Revisar seguridad y aplicar/decidir correcciones PII/tokens/updater antes de publicar.
- Validar ZIP limpio sin `_dev/`, `.env`, secretos, logs ni archivos locales.
- Seguir `_dev/plan-produccion.md` antes de permitir producción.
- Confirmar release body de GitHub si se publica por workflow.

## Riesgos antes de publicar

- `readme.txt` declara `Stable tag: 0.1.34` y el plugin declara `0.1.48`.
- `DOCUMENTATION.md` declara versión `0.1.45`.
- Workflow de release no excluye explícitamente `_dev/`, `.env`, `.env.*`, `*.key`, `*.pem` ni `.DS_Store`.
- QA funcional no ejecutado.
- Riesgos de seguridad pendientes: PII parcialmente cifrada, token reutilizable, updater sin checksum/firma.
- Posible desajuste entre hooks documentados y hooks registrados para captura.

## Limpieza post-release

- Actualizar estado, roadmap, decisiones, release notes y visual después de cualquier release aprobada.
- Mantener `_dev/` fuera del paquete distribuible.
