# Release Notes Operativas

## Última actualización

2026-11-27

## Entrará en la próxima release

- 0.2.6 (en `wcrDev`, sin publicar): ajustes probados en staging sobre la 0.2.5. Detalle en `CHANGELOG.md`. Falta QA de la 0.2.6.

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
