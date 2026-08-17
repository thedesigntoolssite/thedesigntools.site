"""Default OpenGraph card, used when a post has no featured image.

Same 1200x1200-then-crop trick as the tool cards (qlmanage scales an SVG to
fit the square it is given), and the same tokens from 7-DESIGN-SYSTEM.md.
"""
import subprocess, pathlib, math

INK, SUB, LINE, PAPER, CANVAS, ACCENT = '#171717', '#71717A', '#E6E6E6', '#FFFFFF', '#F7F7F7', '#2454FF'

# A restrained arc of discipline colours — says "many disciplines, one place"
# without resorting to a logo salad.
dots = []
for i, c in enumerate(['#2454FF', '#7C3AED', '#0F766E', '#9A4708', '#076B43']):
    cx, cy = 880 + (i % 3) * 92, 250 + (i // 3) * 92
    dots.append(f'<circle cx="{cx}" cy="{cy}" r="34" fill="{c}" opacity="0.92"/>')

SVG = f'''<svg xmlns="http://www.w3.org/2000/svg" width="1200" height="1200" viewBox="0 0 1200 1200"
     font-family="Helvetica Neue, Helvetica, Arial, sans-serif">
  <rect width="1200" height="1200" fill="{CANVAS}"/>
  <g transform="translate(0,285)">
    <rect x="48" y="24" width="1104" height="582" rx="32" fill="{PAPER}" stroke="{LINE}" stroke-width="2"/>
    {''.join(dots)}
    <text x="104" y="196" font-size="30" font-weight="700" fill="{ACCENT}" letter-spacing="2.6">THE DESIGN TOOLS</text>
    <text x="104" y="292" font-size="60" font-weight="700" fill="{INK}" letter-spacing="-1.6">Every tool.</text>
    <text x="104" y="364" font-size="60" font-weight="700" fill="{INK}" letter-spacing="-1.6">Every discipline.</text>
    <text x="104" y="436" font-size="60" font-weight="700" fill="{INK}" letter-spacing="-1.6">One place.</text>
    <text x="104" y="524" font-size="28" fill="{SUB}">473 tools, reviewed by hand — including what each one does badly.</text>
    <text x="104" y="578" font-size="26" font-weight="700" fill="{INK}">thedesigntools.site</text>
  </g>
</svg>'''

pathlib.Path('og-default.svg').write_text(SVG, encoding='utf-8')
subprocess.run(['qlmanage', '-t', '-s', '1200', '-o', '.', 'og-default.svg'], capture_output=True)
subprocess.run(['sips', '-s', 'format', 'png', 'og-default.svg.png', '--out', 'og-default.png'], capture_output=True)
subprocess.run(['sips', '-c', '630', '1200', 'og-default.png'], capture_output=True)
print(subprocess.run(['sips', '-g', 'pixelWidth', '-g', 'pixelHeight', 'og-default.png'],
                     capture_output=True, text=True).stdout.strip())
