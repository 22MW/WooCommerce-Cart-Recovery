# Release Notes Operativas

## Última actualización

2026-12-08

## Entrará en la próxima release

- 0.2.7 (en `wcrDev`, preparada el 2026-12-08, sin commit, sin ZIP, sin publicar): suma a la 0.2.6 las etapas 1-3 de la revisión del arquitecto, los dos arreglos de las pruebas (avisos del escritorio y captura en checkout clásico/Elementor) y las cabeceras de compatibilidad (WordPress 7.1, WooCommerce 11.3). Detalle en `CHANGELOG.md`. Falta QA partes 4 a 8, almacenamiento clásico, cron parado y Plugin Check sobre el ZIP instalado.
- 0.2.6 (ajustes probados en staging sobre la 0.2.5): no llegó a publicarse sola; queda incluida en la 0.2.7.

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
