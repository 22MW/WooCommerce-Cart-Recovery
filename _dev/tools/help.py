#!/usr/bin/env python3
"""Generate the web help pages in _dev/help/ from docs/, docs/en_US/ and the screenshots.

Usage, from any folder (needs Pillow; on macOS /usr/bin/python3 has it):
  python3 _dev/tools/help.py --capturas <folder with PNG>   # converts them to WebP and generates
  python3 _dev/tools/help.py                                # generates with the images in img/

Exit code 1 if a screenshot note has no image or a link, anchor or image is broken.
"""
import argparse
import re
import sys
import unicodedata
from pathlib import Path

PLUGIN = Path(__file__).resolve().parents[2]
HELP = PLUGIN / "_dev" / "help"
IMG = HELP / "img"
CATEGORY = "Cart Recovery"
NOTE = re.compile(r"^[ \t]*<!--\s*captura:\s*(\S+)\s*·\s*(.*?)\s*-->[ \t]*$")
BACK = re.compile(r"^\[←[^\]]*\]\(index\.md\)\s*$")
LINK = re.compile(r"(!?)\[([^\[\]]*)\]\(([^()\s]+)\)")

# Order of the index. Each guide: (source file, {language: (slug, description)}).
PAGES = [
    ("index.md", {
        "es": ("que-es-cart-recovery", "Qué hace Cart Recovery, cómo recupera un carrito abandonado y qué datos guarda."),
        "en": ("what-is-cart-recovery", "What Cart Recovery does, how it recovers an abandoned cart and what data it stores."),
    }),
    ("instalacion.md", {
        "es": ("instalacion-y-primeros-pasos", "Requisitos, instalación, activación y primera prueba de recuperación."),
        "en": ("installation-and-first-steps", "Requirements, installation, activation and a first recovery test."),
    }),
    ("tab-carritos.md", {
        "es": ("carritos", "Las cifras, la lista de carritos, sus estados y lo que puedes hacer con cada uno."),
        "en": ("carts", "The figures, the list of carts, their statuses and what you can do with each one."),
    }),
    ("tab-ajustes.md", {
        "es": ("ajustes", "Tiempos, exclusiones, los tres emails, sus textos y la limpieza de carritos y pedidos."),
        "en": ("settings", "Times, exclusions, the three emails, their texts and the cleanup of carts and orders."),
    }),
    ("tab-licencia.md", {
        "es": ("licencia", "Cómo activar la licencia, qué significa cada estado y cómo cambiar de web."),
        "en": ("license", "How to activate the license, what each status means and how to move to another site."),
    }),
    ("preguntas.md", {
        "es": ("preguntas-frecuentes", "Qué mirar cuando no se guardan carritos, no llegan los emails o algo no cuadra."),
        "en": ("common-questions", "What to check when carts are not saved, emails do not arrive or something looks off."),
    }),
    ("novedades.md", {
        "es": ("novedades-1-1-0", "Qué cambia en la versión 1.1.0 y qué tener listo antes de actualizar."),
        "en": ("whats-new-1-1-0", "What changes in version 1.1.0 and what to have ready before updating."),
    }),
]

LANGUAGES = {
    "es": {
        "source": PLUGIN / "docs", "folder": HELP, "img": "img/", "index": "00-LEEME.md",
        "title": "Índice de la ayuda de Cart Recovery", "slug": "00-leeme",
        "description": "Páginas de ayuda del plugin Cart Recovery para WooCommerce.",
        "body": [
            "# Ayuda web de Cart Recovery", "",
            "Son las páginas de ayuda del plugin **Cart Recovery** para WooCommerce. Cada archivo es una página, con su título y su dirección (`slug`) en la cabecera.", "",
            "## Cómo publicarlas", "",
            "1. Crea cada página en 22mw.online con el **título** de la cabecera.",
            "2. Usa como dirección el **slug** de la cabecera.",
            "3. Sube las imágenes de `img/` y pega el contenido (está en Markdown).",
            "4. Cambia los enlaces entre páginas y las rutas de las imágenes por las direcciones de la web.", "",
            "## Índice", "",
        ],
    },
    "en": {
        "source": PLUGIN / "docs" / "en_US", "folder": HELP / "en", "img": "../img/", "index": "00-README.md",
        "title": "Cart Recovery help index", "slug": "00-readme",
        "description": "Help pages of the Cart Recovery plugin for WooCommerce.",
        "body": [
            "# Cart Recovery web help", "",
            "These are the help pages of the **Cart Recovery** plugin for WooCommerce. Each file is one page, with its title and address (`slug`) in the header.", "",
            "## How to publish them", "",
            "1. Create each page on 22mw.online with the **title** in the header.",
            "2. Use the **slug** in the header as its address.",
            "3. Upload the images in `img/` and paste the content (it is Markdown).",
            "4. Replace the links between pages and the image paths with the web addresses.", "",
            "## Index", "",
        ],
    },
}

README = """# Ayuda web (generada)

Esta carpeta la genera `_dev/tools/help.py`: **no se edita a mano**. Los textos salen de `docs/` (castellano) y `docs/en_US/` (inglés); las imágenes de `img/`, un solo juego en inglés para las dos lenguas.

Regenerar, desde la carpeta del plugin:

```
/usr/bin/python3 _dev/tools/help.py                               # con las imágenes de img/
/usr/bin/python3 _dev/tools/help.py --capturas <carpeta con PNG>  # convierte capturas nuevas
```

Índices: [castellano](00-LEEME.md) · [inglés](en/00-README.md).
"""


def import_images(folder: Path) -> int:
    from PIL import Image

    pngs = sorted(folder.glob("*.png"))
    if not pngs:
        sys.exit(f"No hay PNG en: {folder}")
    IMG.mkdir(parents=True, exist_ok=True)
    for old in IMG.glob("*.webp"):
        old.unlink()
    for png in pngs:
        with Image.open(png) as image:
            image.convert("RGB").save(IMG / (png.stem + ".webp"), "WEBP", quality=85, method=6)
    return len(pngs)


def images_of(note_id: str, existing: set) -> list:
    """Files of one note: id[-day|-night], or its pieces id-1, id-2..."""
    pattern = re.compile(re.escape(note_id) + r"(?:-(\d+))?(?:-(?:dia|noche))?$")
    found = [(int(m.group(1) or 0), name) for name in existing if (m := pattern.match(name))]
    return [name for _, name in sorted(found)]


def header(title: str, slug: str, description: str) -> str:
    return f"---\ntitle: {title}\nslug: {slug}\ndescription: {description}\ncategoria: {CATEGORY}\n---\n\n"


def anchor(heading: str) -> str:
    """Anchor of a heading, as GitHub builds it."""
    text = unicodedata.normalize("NFC", heading.lower())
    return re.sub(r"[^\w\- ]", "", text).replace(" ", "-")


def generate():
    existing = {p.stem for p in IMG.glob("*.webp")}
    used, missing = set(), []
    for lang, data in LANGUAGES.items():
        folder = data["folder"]
        folder.mkdir(parents=True, exist_ok=True)
        for old in folder.glob("*.md"):
            old.unlink()
        names = {source: info[lang][0] + ".md" for source, info in PAGES}
        unknown = {p.name for p in data["source"].glob("*.md")} - set(names)
        if unknown:
            sys.exit(f"Guías sin entrada en PAGES ({lang}): {sorted(unknown)}")
        index = list(data["body"])

        def relink(match):
            bang, label, target = match.groups()
            file, _, mark = target.partition("#")
            if bang or "://" in target or (file and file not in names):
                return match.group(0)
            return f"[{label}]({names.get(file, '')}{'#' + mark if mark else ''})"

        for source, info in PAGES:
            slug, description = info[lang]
            lines, title, skip_blank = [], None, False
            for line in (data["source"] / source).read_text(encoding="utf-8").split("\n"):
                if BACK.match(line):
                    skip_blank = True
                    continue
                if skip_blank and not line.strip():
                    skip_blank = False
                    continue
                skip_blank = False
                if title is None and line.startswith("# "):
                    title = line[2:].strip()
                note = NOTE.match(line)
                if not note:
                    lines.append(LINK.sub(relink, line))
                    continue
                note_id, alt = note.groups()
                pieces = images_of(note_id, existing)
                if not pieces:
                    missing.append(f"{lang}/{source}: {note_id}")
                    lines.append(line)
                    continue
                for number, name in enumerate(pieces, 1):
                    text = alt if len(pieces) == 1 else f"{alt} ({number}/{len(pieces)})"
                    lines += ([""] if number > 1 else []) + [f"![{text}]({data['img']}{name}.webp)"]
                    used.add(name)
            (folder / names[source]).write_text(
                header(title, slug, description) + "\n".join(lines).rstrip("\n") + "\n", encoding="utf-8")
            index.append(f"- [{title}]({names[source]}): {description}")
        (folder / data["index"]).write_text(
            header(data["title"], data["slug"], data["description"]) + "\n".join(index) + "\n", encoding="utf-8")
    (HELP / "README.md").write_text(README, encoding="utf-8")
    return used, existing, missing


def check() -> list:
    """Every relative link, anchor and image of the generated pages, and no note left."""
    broken = []
    for page in sorted(HELP.rglob("*.md")):
        text = page.read_text(encoding="utf-8")
        if page.name != "README.md" and "<!--" in text:
            broken.append(f"{page.relative_to(HELP)}: queda una nota sin sustituir")
        for _, _, target in LINK.findall(text):
            if "://" in target:
                continue
            file, _, mark = target.partition("#")
            path = (page.parent / file) if file else page
            if not path.is_file():
                broken.append(f"{page.relative_to(HELP)}: {target}")
            elif mark and mark not in {anchor(h) for h in re.findall(r"^#{1,6} (.+)$", path.read_text(encoding="utf-8"), re.M)}:
                broken.append(f"{page.relative_to(HELP)}: ancla {target}")
    return broken


def main():
    parser = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    parser.add_argument("--capturas", type=Path, help="carpeta con las capturas en PNG")
    args = parser.parse_args()
    if args.capturas:
        if not args.capturas.is_dir():
            sys.exit(f"No existe la carpeta de capturas: {args.capturas}")
        print(f"Capturas convertidas a WebP: {import_images(args.capturas)}")
    used, existing, missing = generate()
    unused, broken = sorted(existing - used), check()
    weight = sum(p.stat().st_size for p in IMG.glob("*.webp"))
    print(f"Páginas: {len(PAGES)} por lengua, más índices. Imágenes: {len(existing)} ({weight / 1024:.0f} KB); usadas: {len(used)}")
    for label, items in (("NOTAS SIN IMAGEN", missing), ("AVISO, imágenes sin usar", unused), ("ROTO", broken)):
        if items:
            print(f"{label}: " + "; ".join(items))
    sys.exit(1 if missing or broken else 0)


if __name__ == "__main__":
    main()
