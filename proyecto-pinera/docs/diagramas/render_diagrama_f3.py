#!/usr/bin/env python3
"""Genera el diagrama SVG de la fase F3."""

from html import escape
from pathlib import Path
from xml.etree import ElementTree as ET

base = Path(__file__).resolve().parent

root = ET.parse(base / "ER_F3.drawio").getroot()

cells = {
    cell.attrib["id"]: cell
    for cell in root.findall(".//mxCell")
}

parts = [
    '<svg xmlns="http://www.w3.org/2000/svg" '
    'width="1400" height="900" viewBox="0 0 1400 900">',
    '<rect width="1400" height="900" fill="white"/>',
]

# Dibujar relaciones
for cell in cells.values():

    if cell.get("edge") != "1":
        continue

    source = cells[cell.get("source")]
    target = cells[cell.get("target")]

    a = source.find("mxGeometry")
    b = target.find("mxGeometry")

    ax, ay, aw, ah = (
        float(a.get(k))
        for k in ("x", "y", "width", "height")
    )

    bx, by, bw, bh = (
        float(b.get(k))
        for k in ("x", "y", "width", "height")
    )

    if abs(bx - ax) > abs(by - ay):
        x1, y1 = ax + aw, ay + ah / 2
        x2, y2 = bx, by + bh / 2
    else:
        x1, y1 = ax + aw / 2, ay + ah
        x2, y2 = bx + bw / 2, by

    dash = (
        ' stroke-dasharray="7 5"'
        if "dashed=1" in cell.get("style", "")
        else ""
    )

    parts.append(
        f'<line x1="{x1}" y1="{y1}" '
        f'x2="{x2}" y2="{y2}" '
        f'stroke="#64748b" stroke-width="2"{dash}/>'
    )

    parts.append(
        f'<text x="{(x1+x2)/2}" '
        f'y="{(y1+y2)/2-8}" '
        'text-anchor="middle" font-family="Arial" '
        'font-size="12" fill="#334155">'
        f'{escape(cell.get("value", ""))}</text>'
    )

# Dibujar entidades
for cell in cells.values():

    if cell.get("vertex") != "1":
        continue

    geometry = cell.find("mxGeometry")

    x, y, w, h = (
        float(geometry.get(k))
        for k in ("x", "y", "width", "height")
    )

    style = cell.get("style", "")
    value = cell.get("value", "")

    if "rounded=1" in style:

        if cell.get("id") == "seccion":
            fill = "#dcfce7"
            stroke = "#16a34a"
            dash = ""

        elif "dashed=1" in style:
            fill = "#f3f4f6"
            stroke = "#6b7280"
            dash = ' stroke-dasharray="7 5"'

        else:
            fill = "#dbeafe"
            stroke = "#2563eb"
            dash = ""

        parts.append(
            f'<rect x="{x}" y="{y}" '
            f'width="{w}" height="{h}" rx="10" '
            f'fill="{fill}" stroke="{stroke}" '
            f'stroke-width="2"{dash}/>'
        )

        for i, line in enumerate(value.splitlines()):

            size = 15 if i == 0 else 13
            weight = "bold" if i == 0 else "normal"

            parts.append(
                f'<text x="{x+12}" y="{y+28+i*21}" '
                f'font-family="Arial" font-size="{size}" '
                f'font-weight="{weight}" fill="#111827">'
                f'{escape(line)}</text>'
            )

    else:

        for i, line in enumerate(value.splitlines()):

            size = 22 if cell.get("id") == "title" else 14

            parts.append(
                f'<text x="{x}" y="{y+26+i*21}" '
                f'font-family="Arial" font-size="{size}" '
                f'fill="#111827">{escape(line)}</text>'
            )

parts.append("</svg>")

destino = base / "ER_F3.svg"

destino.write_text(
    "".join(parts),
    encoding="utf-8"
)

print(f"Diagrama generado correctamente: {destino}")