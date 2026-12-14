# Plugin icon and banner for wordpress.org: Quick Post list in front, statistics chart behind
COLORS = ['#3366cc', '#dc3912', '#ff9900', '#109618']

def chart():
    # Stacked bars like the daily statistics, the lower ones are partly behind the Quick Post card
    bars = [[34, 22, 16, 14], [22, 30, 10, 12], [44, 14, 26, 12], [40, 24, 18, 10], [30, 36, 20, 16],
            [48, 18, 22, 14], [26, 28, 30, 12]]
    s = '  <g filter="url(#shadow)"><rect x="104" y="24" width="128" height="128" rx="14" fill="#ffffff"/></g>\n'
    for i, parts in enumerate(bars):
        x, y = 118, 36 + i * 15.5
        for c, w in enumerate(parts):
            s += f'  <rect x="{x}" y="{y}" width="{w}" height="11" fill="{COLORS[c]}"/>\n'
            x += w
    return s

def quick_post():
    # Letter only in the first row of a letter, like the Quick Post page
    rows = [('A', 30, [14, 22, 18]), ('', 38, [16, 24, 14]), ('B', 26, [18, 26, 16]), ('C', 34, [14, 20, 18]),
            ('', 24, [20, 26, 16]), ('', 36, [14, 22, 14]), ('D', 28, [18, 24, 18])]
    top, h = 92, 18
    s = '  <g filter="url(#shadow)"><rect x="24" y="92" width="160" height="126" rx="14" fill="#ffffff"/></g>\n'
    s += '  <clipPath id="qpclip"><rect x="24" y="92" width="160" height="126" rx="14"/></clipPath>\n  <g clip-path="url(#qpclip)">\n'
    for i, (letter, name_w, links) in enumerate(rows):
        y = top + i * h
        s += f'  <rect x="24" y="{y}" width="160" height="{h}" fill="{"#f6f7f7" if i % 2 == 0 else "#ffffff"}"/>\n'
        if letter:
            s += f'  <text x="38" y="{y + 13.5}" font-family="Inter, DejaVu Sans, sans-serif" font-weight="700" font-size="12" fill="#1d2327" text-anchor="middle">{letter}</text>\n'
        s += f'  <rect x="50" y="{y + 7}" width="{name_w}" height="4" rx="2" fill="#8c8f94"/>\n'
        x = 50 + name_w + 5
        for w in links:
            s += f'  <rect x="{x}" y="{y + 6}" width="{w}" height="6" rx="1.5" fill="#2271b1"/>\n'
            x += w + 4
    return s + '  </g>\n'

def defs(dy, sd):
    return f'''  <defs>
    <linearGradient id="bg" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0" stop-color="#2271b1"/>
      <stop offset="1" stop-color="#0a4b78"/>
    </linearGradient>
    <filter id="shadow" x="-20%" y="-20%" width="140%" height="140%">
      <feDropShadow dx="0" dy="{dy}" stdDeviation="{sd}" flood-color="#000" flood-opacity="0.3"/>
    </filter>
  </defs>
'''

drawing = '<g transform="translate(0 10)">\n' + chart() + quick_post() + '</g>\n'

icon = ('<svg xmlns="http://www.w3.org/2000/svg" width="256" height="256" viewBox="0 0 256 256">\n' + defs(5, 7)
        + '  <rect width="256" height="256" fill="url(#bg)"/>\n' + drawing
        + '  <text x="18" y="58" font-family="DM Sans, DejaVu Sans, sans-serif" font-weight="700" font-size="34" fill="#ffffff">MCL</text>\n</svg>\n')

banner = ('<svg xmlns="http://www.w3.org/2000/svg" width="1544" height="500" viewBox="0 0 1544 500">\n' + defs(5, 7)
          + '  <rect width="1544" height="500" fill="url(#bg)"/>\n  <g transform="translate(90 6) scale(1.92)">\n' + drawing + '  </g>\n'
          + '  <text x="590" y="230" font-family="DM Sans, DejaVu Sans, sans-serif" font-weight="700" font-size="78" fill="#ffffff">Media Consumption Log</text>\n'
          + '  <text x="592" y="300" font-family="DM Sans, DejaVu Sans, sans-serif" font-size="34" fill="#ffffff" opacity="0.85">Track TV shows, movies, books, comics, games and more</text>\n</svg>\n')

open('icon.svg', 'w').write(icon)
open('banner.svg', 'w').write(banner)
