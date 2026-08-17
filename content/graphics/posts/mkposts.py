"""Featured graphics for the 11 posts that had none.

Same dark, information-carrying house style as the existing comparison cards
(see penpot-vs-figma.png): no stock photography, no text-heavy screenshots —
each card states something true about the post.

Every factual claim here is taken from the post's own excerpt. Where the
official/community status of a server is not something I can state with
confidence, the card lists the tools without asserting a status.
"""
import subprocess, pathlib, html

BG, INK, SUB, FAINT = '#12151C', '#FFFFFF', '#9AA3B2', '#6B7280'
GREEN, PURPLE, BLUE, AMBER, RED = '#4ADE80', '#A78BFA', '#60A5FA', '#FBBF24', '#F87171'
PANEL = '#191D27'

def esc(t): return html.escape(str(t), quote=False)

def badge(x, y, text, colour, w=None):
    w = w or (len(text) * 13 + 40)
    return (f'<rect x="{x}" y="{y-27}" width="{w}" height="44" rx="22" fill="{colour}" fill-opacity="0.16"/>'
            f'<text x="{x+w/2}" y="{y+4}" text-anchor="middle" font-size="25" font-weight="700" '
            f'fill="{colour}">{esc(text)}</text>')

def rows_body(rows):
    """Tool name on the left, status badge on the right.

    Spacing adapts to the row count: four rows need a tighter step to clear the
    footer, three can breathe. Either way the first row starts well below the
    two-line title rather than crowding it."""
    n = len(rows)
    y = 336 if n <= 3 else 322
    step = 84 if n <= 3 else 68
    out = []
    for name, status, colour in rows:
        out.append(f'<text x="104" y="{y+8}" font-size="34" font-weight="600" fill="{INK}">{esc(name)}</text>')
        if status:
            bw = len(status) * 13 + 40
            out.append(badge(1096 - bw, y, status, colour, bw))
        out.append(f'<line x1="104" y1="{y+40}" x2="1096" y2="{y+40}" stroke="#FFFFFF" stroke-opacity="0.08"/>')
        y += step
    return ''.join(out)

def stat_body(big, caption, colour):
    return (f'<text x="104" y="372" font-size="150" font-weight="700" fill="{colour}" '
            f'letter-spacing="-5">{esc(big)}</text>'
            f'<text x="104" y="440" font-size="31" fill="{SUB}">{esc(caption)}</text>')

CARDS = [
 ('post-mcp-architects', 'MCP FOR ARCHITECTS', ['Revit, Rhino', 'and BIM'], BLUE,
  rows_body([('Revit', 'Official · 138 tools', GREEN), ('Rhino', 'Community', AMBER),
             ('Older releases', 'Read the catch', SUB)])),
 ('post-mcp-web-builders', 'MCP FOR WEB BUILDERS', ['Webflow ships one.', 'Framer does not.'], PURPLE,
  rows_body([('Webflow', 'Official · open source', GREEN), ('Framer', 'None', RED)])),
 ('post-mcp-design-systems', 'MCP FOR DESIGN SYSTEMS', ['Storybook', 'meets Figma'], GREEN,
  rows_body([('Storybook', 'Official', GREEN), ('Figma', 'Official', GREEN),
             ('Together', 'Intent vs shipped', BLUE)])),
 ('post-mcp-vibe-coding', 'MCP FOR VIBE CODING', ['More servers', 'make it worse'], AMBER,
  stat_body('4–6', 'servers actually earn a slot. The rest are context bloat.', AMBER)),
 ('post-mcp-graphic-design', 'MCP FOR GRAPHIC DESIGN', ['Adobe ships two.', 'They differ.'], PURPLE,
  stat_body('2', 'different things called an Adobe MCP server. Only one is yours.', PURPLE)),
 ('post-mcp-product-design', 'MCP FOR PRODUCT DESIGN', ['Design-to-code,', 'honestly'], BLUE,
  rows_body([('Figma Dev Mode', 'Official', GREEN), ('Mobbin', 'Reference', BLUE),
             ('Sketch', 'Covered', SUB)])),
 ('post-mcp-mechanical', 'MCP FOR MECHANICAL ENGINEERS', ['The licence', 'catch'], RED,
  stat_body('2', 'licence restrictions disqualify the most-recommended free options.', RED)),
 ('post-mcp-industrial', 'MCP FOR INDUSTRIAL DESIGN', ['Rhino, KeyShot', 'and Shapr3D'], GREEN,
  rows_body([('Rhino + Grasshopper', 'Parametric', GREEN), ('KeyShot', 'Rendering', BLUE),
             ('Shapr3D', 'iPad CAD', PURPLE), ('Every one', 'With its downsides', AMBER)])),
 ('post-mcp-hub', 'MCP SERVERS', ['For design', 'and engineering'], BLUE,
  rows_body([('Figma · Adobe', 'Design', PURPLE), ('Blender · Rhino', '3D', GREEN),
             ('FreeCAD · Onshape', 'CAD', BLUE), ('Official vs community', 'Stated plainly', AMBER)])),
 ('post-qwen-status', 'RELEASE STATUS', ['Qwen 3.8 27B', 'is not out'], AMBER,
  rows_body([('Weights', 'Not released', RED), ('Benchmarks', 'None published', RED),
             ('Licence', 'Unstated', RED), ('Announcement', 'Yes', GREEN)])),
 ('post-deepseek', 'BENCHMARKS', ['DeepSeek', 'V4-Flash'], GREEN,
  rows_body([('vs its own flagship', 'Wins on every one', GREEN),
             ('vs Claude Opus 4.8', 'Near parity', BLUE),
             ('vs GPT-5.6 Luna', 'Near parity', BLUE),
             ('Cost', 'A fraction', AMBER)])),
]

TPL = '''<svg xmlns="http://www.w3.org/2000/svg" width="1200" height="1200" viewBox="0 0 1200 1200"
     font-family="Helvetica Neue, Helvetica, Arial, sans-serif">
  <rect width="1200" height="1200" fill="{bg}"/>
  <g transform="translate(0,285)">
    <rect x="0" y="0" width="1200" height="630" fill="{panel}"/>
    <rect x="0" y="0" width="8" height="630" fill="{accent}"/>
    <text x="104" y="104" font-size="26" font-weight="700" fill="{accent}" letter-spacing="3.4">{eyebrow}</text>
    <text x="104" y="186" font-size="58" font-weight="700" fill="{ink}" letter-spacing="-1.6">{l1}</text>
    <text x="104" y="250" font-size="58" font-weight="700" fill="{ink}" letter-spacing="-1.6">{l2}</text>
    {body}
    <text x="104" y="600" font-size="24" fill="{faint}">thedesigntools.site</text>
  </g>
</svg>'''

if __name__ == '__main__':
    for name, eyebrow, lines, accent, body in CARDS:
        svg = TPL.format(bg=BG, panel=PANEL, accent=accent, ink=INK, faint=FAINT,
                         eyebrow=esc(eyebrow), l1=esc(lines[0]), l2=esc(lines[1]), body=body)
        pathlib.Path(f'{name}.svg').write_text(svg, encoding='utf-8')
        subprocess.run(['qlmanage','-t','-s','1200','-o','.',f'{name}.svg'], capture_output=True)
        subprocess.run(['sips','-s','format','png',f'{name}.svg.png','--out',f'{name}.png'], capture_output=True)
        subprocess.run(['sips','-c','630','1200',f'{name}.png'], capture_output=True)
        print(name, 'ok')
