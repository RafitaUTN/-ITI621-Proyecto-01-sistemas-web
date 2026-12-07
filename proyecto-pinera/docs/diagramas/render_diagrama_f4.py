#!/usr/bin/env python3
"""Genera el SVG editable de referencia a partir del XML Draw.io de F4."""

from html import escape
from pathlib import Path
from xml.etree import ElementTree as ET

base = Path(__file__).resolve().parent
root = ET.parse(base / "ER_F4.drawio").getroot()
cells = {cell.attrib["id"]: cell for cell in root.findall(".//mxCell")}
parts = [
    '<svg xmlns="http://www.w3.org/2000/svg" width="1600" height="1050" viewBox="0 0 1600 1050">',
    '<rect width="1600" height="1050" fill="white"/>',
]

for cell in cells.values():
    if cell.get("edge") != "1":
        continue
    source, target = cells[cell.get("source")], cells[cell.get("target")]
    a, b = source.find("mxGeometry"), target.find("mxGeometry")
    ax, ay, aw, ah = (float(a.get(k)) for k in ("x", "y", "width", "height"))
    bx, by, bw, bh = (float(b.get(k)) for k in ("x", "y", "width", "height"))
    if abs(bx - ax) > abs(by - ay):
        x1, y1, x2, y2 = ax + aw, ay + ah / 2, bx, by + bh / 2
    else:
        x1, y1, x2, y2 = ax + aw / 2, ay + ah, bx + bw / 2, by
    parts.append(f'<line x1="{x1}" y1="{y1}" x2="{x2}" y2="{y2}" stroke="#64748b" stroke-width="2"/>')
    label_y = 80 if cell.get("id") == "e1" else (y1 + y2) / 2 - 8
    parts.append(f'<text x="{(x1+x2)/2}" y="{label_y}" text-anchor="middle" font-family="Arial" font-size="12" fill="#334155">{escape(cell.get("value", ""))}</text>')

for cell in cells.values():
    if cell.get("vertex") != "1":
        continue
    geometry, style = cell.find("mxGeometry"), cell.get("style", "")
    x, y, w, h = (float(geometry.get(k)) for k in ("x", "y", "width", "height"))
    lines = cell.get("value", "").splitlines()
    if "rounded=1" in style:
        colors = ("#fef3c7", "#d97706") if "#fef3c7" in style else (("#dcfce7", "#16a34a") if "#dcfce7" in style else ("#dbeafe", "#2563eb"))
        parts.append(f'<rect x="{x}" y="{y}" width="{w}" height="{h}" rx="10" fill="{colors[0]}" stroke="{colors[1]}" stroke-width="2"/>')
        for index, line in enumerate(lines):
            size, weight = (15, "bold") if index == 0 else (13, "normal")
            parts.append(f'<text x="{x+12}" y="{y+28+index*21}" font-family="Arial" font-size="{size}" font-weight="{weight}" fill="#111827">{escape(line)}</text>')
    else:
        for index, line in enumerate(lines):
            size = 22 if cell.get("id") == "title" else 14
            parts.append(f'<text x="{x}" y="{y+26+index*21}" font-family="Arial" font-size="{size}" fill="#111827">{escape(line)}</text>')

parts.append("</svg>")
(base / "ER_F4.svg").write_text("".join(parts), encoding="utf-8")
print("ER_F4.svg generado correctamente")
