#!/usr/bin/env python3
"""Genera un SVG a partir de los nodos y relaciones del archivo draw.io F1."""
from html import escape
from pathlib import Path
from xml.etree import ElementTree as ET

base = Path(__file__).resolve().parent
root = ET.parse(base / 'ER_F1.drawio').getroot()
cells = {cell.attrib['id']: cell for cell in root.findall('.//mxCell')}
parts = ['<svg xmlns="http://www.w3.org/2000/svg" width="1200" height="840" viewBox="0 0 1200 840"><rect width="1200" height="840" fill="white"/>']
for cell in cells.values():
    if cell.get('edge') != '1':
        continue
    source, target = cells[cell.get('source')], cells[cell.get('target')]
    a, b = source.find('mxGeometry'), target.find('mxGeometry')
    ax, ay, aw, ah = (float(a.get(k)) for k in ('x', 'y', 'width', 'height'))
    bx, by, bw, bh = (float(b.get(k)) for k in ('x', 'y', 'width', 'height'))
    if abs(bx-ax) > abs(by-ay):
        x1,y1,x2,y2=ax+aw,ay+ah/2,bx,by+bh/2
    else:
        x1,y1,x2,y2=ax+aw/2,ay+ah,bx+bw/2,by
    dash = ' stroke-dasharray="7 5"' if 'dashed=1' in cell.get('style','') else ''
    parts.append(f'<line x1="{x1}" y1="{y1}" x2="{x2}" y2="{y2}" stroke="#64748b" stroke-width="2"{dash}/><text x="{(x1+x2)/2}" y="{(y1+y2)/2-8}" text-anchor="middle" font-family="Arial" font-size="12" fill="#334155">{escape(cell.get("value", ""))}</text>')
for cell in cells.values():
    if cell.get('vertex') != '1':
        continue
    g=cell.find('mxGeometry'); x,y,w,h=(float(g.get(k)) for k in ('x','y','width','height'))
    style=cell.get('style',''); value=cell.get('value','')
    if 'rounded=1' in style:
        future='dashed=1' in style; fill='#f3f4f6' if future else '#dbeafe'; stroke='#6b7280' if future else '#2563eb'; dash=' stroke-dasharray="7 5"' if future else ''
        parts.append(f'<rect x="{x}" y="{y}" width="{w}" height="{h}" rx="10" fill="{fill}" stroke="{stroke}" stroke-width="2"{dash}/>')
        for i,line in enumerate(value.splitlines()):
            parts.append(f'<text x="{x+12}" y="{y+28+i*21}" font-family="Arial" font-size="{15 if i==0 else 13}" font-weight="{"bold" if i==0 else "normal"}" fill="#111827">{escape(line)}</text>')
    else:
        for i,line in enumerate(value.splitlines()):
            parts.append(f'<text x="{x}" y="{y+26+i*21}" font-family="Arial" font-size="{22 if cell.get("id")=="title" else 14}" fill="#111827">{escape(line)}</text>')
parts.append('</svg>')
(base/'ER_F1.svg').write_text(''.join(parts), encoding='utf-8')
