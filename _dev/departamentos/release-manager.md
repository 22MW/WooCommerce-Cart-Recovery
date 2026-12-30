# Release Manager

## Última actualización

2026-06-24

## Resumen humano

Auditoría release ejecutada en solo lectura. La release no está lista: hay desalineación documental, exclusiones incompletas en workflow y QA/seguridad pendientes.

## Descubierto

- Plugin y constante: `0.1.48`.
- `CHANGELOG.md` llega a `0.1.48`.
- `readme.txt` mantiene `Stable tag: 0.1.34` y changelog público hasta `0.1.28`.
- `DOCUMENTATION.md` declara versión `0.1.45`.
- Publicación (desde la 1.1.0): `_dev/deploy-release.sh` crea el ZIP limpio, lo firma y publica la release. Sustituye a `.github/workflows/release.yml`, que no firmaba.

## Hecho

- Revisado versionado, documentación, changelog, workflow y riesgos de empaquetado.

## Pendiente

- Alinear documentación y versión antes de publicar.
- Ajustar exclusiones del workflow si se va a usar release automática.
- Validar ZIP limpio.
- Ejecutar QA funcional y cerrar seguridad.

## No volver a investigar

- `_dev/` no debe entrar en release pública.
- No publicar release sin QA funcional y seguridad revisada.

## Riesgos o bloqueos

- Release bloqueada por versión/documentación/workflow/QA/seguridad.

## Próximo paso recomendado

- Ejecutar `R1` solo después de `F1`, `S1` y `QA1`, salvo que el usuario decida preparar solo documentación/workflow sin publicar.
