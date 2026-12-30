# Ayuda web (generada)

Esta carpeta la genera `_dev/tools/help.py`: **no se edita a mano**. Los textos salen de `docs/` (castellano) y `docs/en_US/` (inglés); las imágenes de `img/`, un solo juego en inglés para las dos lenguas.

Regenerar, desde la carpeta del plugin:

```
/usr/bin/python3 _dev/tools/help.py                               # con las imágenes de img/
/usr/bin/python3 _dev/tools/help.py --capturas <carpeta con PNG>  # convierte capturas nuevas
```

Índices: [castellano](00-LEEME.md) · [inglés](en/00-README.md).
