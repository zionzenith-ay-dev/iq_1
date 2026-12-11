"""IQSkool — draws the home page illustrations (original SVGs) into public/assets/img/home/. Run from the repo root:
   python3 scripts/dev/generators/home_illustrations.py
"""
import os
OUT = 'public/assets/img/home'
W, H = 600, 400

def bg(id_, c1, c2):
    return f'''<defs><linearGradient id="{id_}" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="{c1}"/><stop offset="1" stop-color="{c2}"/></linearGradient>
<radialGradient id="{id_}g" cx=".8" cy=".15" r=".7"><stop offset="0" stop-color="#fff" stop-opacity=".35"/><stop offset="1" stop-color="#fff" stop-opacity="0"/></radialGradient></defs>
<rect width="{W}" height="{H}" fill="url(#{id_})"/><rect width="{W}" height="{H}" fill="url(#{id_}g)"/>
<circle cx="70" cy="340" r="90" fill="#fff" opacity=".08"/><circle cx="540" cy="70" r="60" fill="#fff" opacity=".1"/>
<g fill="#fff" opacity=".35"><circle cx="110" cy="70" r="4"/><circle cx="500" cy="330" r="5"/><circle cx="460" cy="120" r="3"/><circle cx="150" cy="300" r="3"/></g>'''

def svg(name, body, w=W, h=H):
    s = f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {w} {h}" width="{w}" height="{h}">{body}</svg>\n'
    open(os.path.join(OUT, name + '.svg'), 'w').write(s)

shadow = '<filter id="sh" x="-20%" y="-20%" width="140%" height="160%"><feDropShadow dx="0" dy="10" stdDeviation="12" flood-color="#1e0b3a" flood-opacity=".28"/></filter>'

# --- courses -------------------------------------------------------------------------------------------------
svg('course-scratch', bg('a', '#f59e0b', '#ea580c') + f'<defs>{shadow}</defs><g filter="url(#sh)">' +
    ''.join(f'<path d="M{x} {y}h40l8 8h24l8-8h{w}a10 10 0 0 1 10 10v36a10 10 0 0 1-10 10H{x+90}l-8 8h-24l-8-8H{x}a10 10 0 0 1-10-10V{y+10}a10 10 0 0 1 10-10z" fill="{c}"/>'
            f'<rect x="{x+20}" y="{y+18}" width="{w-10}" height="12" rx="6" fill="#fff" opacity=".7"/>'
            for x, y, w, c in [(170, 90, 150, '#fde047'), (200, 160, 190, '#38bdf8'), (200, 230, 120, '#a78bfa'), (170, 300, 170, '#4ade80')]) +
    '</g><g fill="#fff"><path d="M470 120l10 22 24 3-18 16 5 24-21-12-21 12 5-24-18-16 24-3z"/></g>')

svg('course-digital-marketing', bg('a', '#ec4899', '#9333ea') + f'<defs>{shadow}</defs><g filter="url(#sh)">'
    '<rect x="120" y="90" width="360" height="230" rx="20" fill="#fff"/>'
    '<rect x="150" y="250" width="40" height="45" rx="6" fill="#f9a8d4"/><rect x="205" y="220" width="40" height="75" rx="6" fill="#f472b6"/>'
    '<rect x="260" y="185" width="40" height="110" rx="6" fill="#ec4899"/><rect x="315" y="150" width="40" height="145" rx="6" fill="#be185d"/>'
    '<path d="M150 210 220 180 280 150 340 120" fill="none" stroke="#9333ea" stroke-width="5" stroke-linecap="round"/>'
    '<circle cx="340" cy="120" r="9" fill="#9333ea"/>'
    '<rect x="380" y="120" width="80" height="24" rx="12" fill="#ede9fe"/><rect x="380" y="160" width="70" height="14" rx="7" fill="#f3e8ff"/>'
    '<rect x="380" y="186" width="60" height="14" rx="7" fill="#f3e8ff"/></g>'
    '<g filter="url(#sh)"><path d="M470 250h50a14 14 0 0 1 14 14v26a14 14 0 0 1-14 14h-30l-14 14v-14h-6a14 14 0 0 1-14-14v-26a14 14 0 0 1 14-14z" fill="#fde047"/>'
    '<path d="M497 296s-16-9-16-19a8 8 0 0 1 16-2 8 8 0 0 1 16 2c0 10-16 19-16 19z" fill="#e11d48"/></g>')

svg('course-office', bg('a', '#0ea5e9', '#2563eb') + f'<defs>{shadow}</defs><g filter="url(#sh)">'
    '<rect x="130" y="70" width="340" height="220" rx="16" fill="#0f172a"/><rect x="144" y="84" width="312" height="192" rx="8" fill="#fff"/>'
    '<rect x="270" y="290" width="60" height="30" fill="#1e293b"/><rect x="220" y="318" width="160" height="12" rx="6" fill="#1e293b"/></g>'
    '<rect x="160" y="100" width="130" height="14" rx="4" fill="#2563eb"/>'
    + ''.join(f'<rect x="{160 + c*45}" y="{126 + r*26}" width="40" height="20" rx="3" fill="{"#dbeafe" if r % 2 else "#eff6ff"}"/>' for r in range(5) for c in range(3)) +
    '<rect x="310" y="100" width="130" height="80" rx="6" fill="#16a34a" opacity=".15"/><path d="M318 170l25-25 20 15 30-35 35 20" fill="none" stroke="#16a34a" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>'
    '<rect x="310" y="192" width="130" height="10" rx="5" fill="#e2e8f0"/><rect x="310" y="210" width="100" height="10" rx="5" fill="#e2e8f0"/><rect x="310" y="228" width="115" height="10" rx="5" fill="#e2e8f0"/>')

svg('course-mobile-app', bg('a', '#14b8a6', '#0e7490') + f'<defs>{shadow}</defs><g filter="url(#sh)">'
    '<rect x="230" y="40" width="160" height="320" rx="28" fill="#0f172a"/><rect x="242" y="58" width="136" height="284" rx="16" fill="#f0fdfa"/></g>'
    '<rect x="290" y="47" width="40" height="6" rx="3" fill="#334155"/>'
    + ''.join(f'<rect x="{256 + c*40}" y="{80 + r*44}" width="30" height="30" rx="9" fill="{col}"/>'
              for (r, c), col in zip([(r, c) for r in range(3) for c in range(3)], ['#f472b6', '#facc15', '#38bdf8', '#a78bfa', '#4ade80', '#fb923c', '#f87171', '#22d3ee', '#818cf8'])) +
    '<rect x="256" y="222" width="108" height="50" rx="12" fill="#ccfbf1"/><rect x="266" y="236" width="60" height="8" rx="4" fill="#0f766e"/><rect x="266" y="252" width="80" height="8" rx="4" fill="#5eead4"/>'
    '<rect x="256" y="288" width="108" height="36" rx="18" fill="#0d9488"/>'
    '<g filter="url(#sh)"><rect x="410" y="130" width="110" height="70" rx="14" fill="#fff"/><circle cx="440" cy="165" r="14" fill="#14b8a6"/><rect x="462" y="155" width="44" height="8" rx="4" fill="#99f6e4"/><rect x="462" y="170" width="32" height="8" rx="4" fill="#ccfbf1"/></g>'
    '<g filter="url(#sh)"><rect x="90" y="220" width="110" height="70" rx="14" fill="#fff"/><path d="M115 265l15-18 15 12 20-24 15 10" fill="none" stroke="#0d9488" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/></g>')

svg('course-game-dev', bg('a', '#6366f1', '#7c3aed') + f'<defs>{shadow}</defs>'
    + ''.join(f'<rect x="{x}" y="{y}" width="14" height="14" fill="#fff" opacity="{o}"/>' for x, y, o in [(100, 90, .5), (114, 76, .3), (480, 280, .5), (494, 294, .3), (460, 90, .4), (130, 300, .4)]) +
    '<g filter="url(#sh)"><path d="M190 160h220c40 0 70 40 80 100 6 40-30 60-55 35l-40-40H205l-40 40c-25 25-61 5-55-35 10-60 40-100 80-100z" fill="#1e1b4b"/></g>'
    '<path d="M215 205h50M240 180v50" stroke="#a5b4fc" stroke-width="14" stroke-linecap="round"/>'
    '<circle cx="370" cy="190" r="12" fill="#f472b6"/><circle cx="400" cy="215" r="12" fill="#facc15"/><circle cx="340" cy="215" r="12" fill="#4ade80"/><circle cx="370" cy="240" r="12" fill="#38bdf8"/>'
    '<g fill="#fde047"><path d="M300 60l8 18 20 2-15 13 4 20-17-10-17 10 4-20-15-13 20-2z"/></g>')

svg('course-python', bg('a', '#2563eb', '#1e3a8a') + f'<defs>{shadow}</defs><g filter="url(#sh)">'
    '<rect x="110" y="70" width="380" height="260" rx="16" fill="#0f172a"/></g>'
    '<rect x="110" y="70" width="380" height="36" rx="16" fill="#1e293b"/><circle cx="135" cy="88" r="6" fill="#f87171"/><circle cx="155" cy="88" r="6" fill="#facc15"/><circle cx="175" cy="88" r="6" fill="#4ade80"/>'
    '<g font-family="Menlo, Consolas, monospace" font-size="20">'
    '<text x="135" y="145" fill="#e2e8f0" xml:space="preserve"><tspan fill="#f9a8d4">def</tspan> <tspan fill="#93c5fd">greet</tspan>(name):</text>'
    '<text x="135" y="180" fill="#e2e8f0" xml:space="preserve">    <tspan fill="#f9a8d4">return</tspan> <tspan fill="#86efac">f"Hello, {name}!"</tspan></text>'
    '<text x="135" y="225" fill="#e2e8f0">print(<tspan fill="#93c5fd">greet</tspan>("Ada"))</text>'
    '<text x="135" y="275" fill="#e2e8f0" xml:space="preserve"><tspan fill="#facc15">&gt;&gt;&gt;</tspan> Hello, Ada!</text></g>'
    '<g filter="url(#sh)"><circle cx="470" cy="310" r="38" fill="#facc15"/><path d="M455 300c0-10 30-10 30 0v8h-30zM455 320c0 10 30 10 30 0v-8h-30z" fill="#1e3a8a"/></g>')

svg('course-web', bg('a', '#f97316', '#db2777') + f'<defs>{shadow}</defs><g filter="url(#sh)">'
    '<rect x="100" y="60" width="400" height="280" rx="16" fill="#fff"/></g>'
    '<rect x="100" y="60" width="400" height="34" rx="16" fill="#fde68a"/><rect x="100" y="80" width="400" height="14" fill="#fde68a"/>'
    '<rect x="150" y="70" width="300" height="14" rx="7" fill="#fff"/>'
    '<rect x="125" y="112" width="350" height="70" rx="10" fill="#fce7f3"/><rect x="145" y="130" width="160" height="14" rx="7" fill="#db2777"/><rect x="145" y="152" width="110" height="10" rx="5" fill="#f9a8d4"/>'
    '<rect x="380" y="125" width="76" height="44" rx="8" fill="#f472b6"/>'
    + ''.join(f'<rect x="{125 + i*120}" y="198" width="110" height="120" rx="10" fill="#fff7ed" stroke="#fed7aa" stroke-width="2"/><rect x="{137 + i*120}" y="210" width="86" height="50" rx="6" fill="{c}"/><rect x="{137 + i*120}" y="272" width="70" height="9" rx="4" fill="#fdba74"/><rect x="{137 + i*120}" y="288" width="50" height="9" rx="4" fill="#fed7aa"/>' for i, c in enumerate(['#fb923c', '#f472b6', '#facc15'])) +
    '<g filter="url(#sh)"><rect x="440" y="250" width="110" height="60" rx="12" fill="#1e293b"/><text x="458" y="288" font-family="Menlo, monospace" font-size="22" fill="#fda4af">&lt;/&gt;</text></g>')

svg('course-robotics', bg('a', '#64748b', '#0f766e') + f'<defs>{shadow}</defs>'
    '<g stroke="#99f6e4" stroke-width="3" fill="none" opacity=".6"><path d="M60 330h120v-60h60"/><path d="M540 300h-110v-80h-40"/><path d="M80 120h90v60"/></g>'
    '<g fill="#99f6e4"><circle cx="240" cy="270" r="6"/><circle cx="390" cy="220" r="6"/><circle cx="170" cy="180" r="6"/></g>'
    '<g filter="url(#sh)"><rect x="220" y="110" width="160" height="130" rx="30" fill="#f8fafc"/><rect x="245" y="250" width="110" height="90" rx="20" fill="#e2e8f0"/></g>'
    '<line x1="300" y1="110" x2="300" y2="75" stroke="#f8fafc" stroke-width="6"/><circle cx="300" cy="68" r="12" fill="#facc15"/>'
    '<rect x="240" y="140" width="120" height="60" rx="20" fill="#0f172a"/><circle cx="275" cy="170" r="12" fill="#22d3ee"/><circle cx="325" cy="170" r="12" fill="#22d3ee"/>'
    '<rect x="280" y="215" width="40" height="8" rx="4" fill="#94a3b8"/><rect x="265" y="275" width="70" height="12" rx="6" fill="#14b8a6"/><circle cx="300" cy="310" r="10" fill="#f472b6"/>'
    '<rect x="200" y="160" width="20" height="40" rx="8" fill="#cbd5e1"/><rect x="380" y="160" width="20" height="40" rx="8" fill="#cbd5e1"/>')

svg('course-data-science', bg('a', '#0891b2', '#4f46e5') + f'<defs>{shadow}</defs><g filter="url(#sh)">'
    '<rect x="90" y="70" width="270" height="260" rx="18" fill="#fff"/><rect x="380" y="70" width="140" height="120" rx="18" fill="#fff"/><rect x="380" y="210" width="140" height="120" rx="18" fill="#fff"/></g>'
    '<path d="M120 300V100M120 300h210" stroke="#cbd5e1" stroke-width="3"/>'
    + ''.join(f'<circle cx="{x}" cy="{y}" r="7" fill="{c}"/>' for x, y, c in [(150, 270, '#22d3ee'), (175, 250, '#6366f1'), (200, 255, '#22d3ee'), (220, 225, '#6366f1'), (245, 210, '#22d3ee'), (265, 180, '#6366f1'), (290, 170, '#22d3ee'), (310, 135, '#6366f1'), (185, 230, '#a5b4fc'), (280, 200, '#a5b4fc')]) +
    '<path d="M140 280 330 125" stroke="#f472b6" stroke-width="4" stroke-linecap="round" stroke-dasharray="10 8"/>'
    '<circle cx="450" cy="130" r="38" fill="#e0e7ff"/><path d="M450 130V92a38 38 0 0 1 36 50z" fill="#6366f1"/><path d="M450 130l36 12a38 38 0 0 1-30 25z" fill="#22d3ee"/>'
    + ''.join(f'<rect x="{400 + i*26}" y="{310 - h}" width="18" height="{h}" rx="4" fill="{c}"/>' for i, (h, c) in enumerate([(30, '#a5b4fc'), (55, '#818cf8'), (40, '#22d3ee'), (75, '#6366f1')])))

# --- spotlights and hero ------------------------------------------------------------------------------------
svg('studymate', bg('a', '#fde68a', '#f9b0f7') + f'<defs>{shadow}</defs>'
    '<g filter="url(#sh)"><rect x="150" y="50" width="300" height="200" rx="12" fill="#14532d"/><rect x="160" y="60" width="280" height="180" rx="6" fill="#166534"/></g>'
    '<g font-family="Georgia, serif" fill="#fefce8" text-anchor="middle"><text x="300" y="135" font-size="44" font-style="italic">Love to</text><text x="300" y="195" font-size="54" font-weight="700">LEARN</text></g>'
    '<path d="M200 215h60M340 215h50" stroke="#fef9c3" stroke-width="3" stroke-linecap="round" opacity=".6"/>'
    '<g filter="url(#sh)"><path d="M90 300c50-25 110-25 160 0v80c-50-25-110-25-160 0z" fill="#fff"/><path d="M250 300c50-25 110-25 160 0v80c-50-25-110-25-160 0z" fill="#f8fafc"/></g>'
    '<path d="M250 300v80" stroke="#cbd5e1" stroke-width="3"/>'
    + ''.join(f'<rect x="{x}" y="{y}" width="{w}" height="6" rx="3" fill="#cbd5e1"/>' for x, y, w in [(110, 310, 110), (110, 326, 90), (110, 342, 100), (270, 310, 110), (270, 326, 80), (270, 342, 100)]) +
    '<g filter="url(#sh)"><rect x="440" y="270" width="120" height="100" rx="14" fill="#fff"/></g>'
    + ''.join(f'<rect x="{455 + i*24}" y="{355 - h}" width="16" height="{h}" rx="4" fill="{c}"/>' for i, (h, c) in enumerate([(25, '#bbf7d0'), (40, '#86efac'), (55, '#4ade80'), (70, '#16a34a')])) +
    '<g filter="url(#sh)"><circle cx="520" cy="80" r="34" fill="#9333ea"/></g><path d="M504 80l11 11 21-22" fill="none" stroke="#fff" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>')

svg('techkids', bg('a', '#fdba74', '#f472b6') + f'<defs>{shadow}</defs>'
    '<rect x="0" y="300" width="600" height="100" fill="#7c2d12" opacity=".25"/>'
    '<g filter="url(#sh)"><rect x="140" y="110" width="250" height="160" rx="12" fill="#0f172a"/><rect x="152" y="122" width="226" height="136" rx="6" fill="#1e1b4b"/>'
    '<path d="M110 270h310l-20 24H130z" fill="#334155"/></g>'
    '<g font-family="Menlo, monospace" font-size="15"><text x="166" y="150" fill="#e2e8f0" xml:space="preserve"><tspan fill="#f9a8d4">import</tspan> weather</text>'
    '<text x="166" y="176" fill="#e2e8f0" xml:space="preserve"><tspan fill="#93c5fd">city</tspan> = "Lagos"</text>'
    '<text x="166" y="202" fill="#e2e8f0">show(<tspan fill="#86efac">weather.now(city)</tspan>)</text>'
    '<text x="166" y="236" fill="#facc15">☀ 31°C</text></g>'
    '<g filter="url(#sh)"><rect x="430" y="180" width="80" height="70" rx="16" fill="#f8fafc"/><rect x="440" y="250" width="60" height="45" rx="10" fill="#e2e8f0"/></g>'
    '<rect x="442" y="198" width="56" height="28" rx="10" fill="#0f172a"/><circle cx="458" cy="212" r="6" fill="#22d3ee"/><circle cx="482" cy="212" r="6" fill="#22d3ee"/>'
    '<line x1="470" y1="180" x2="470" y2="160" stroke="#f8fafc" stroke-width="4"/><circle cx="470" cy="155" r="7" fill="#facc15"/>'
    '<g filter="url(#sh)"><rect x="40" y="200" width="80" height="90" rx="10" fill="#16a34a"/></g>'
    '<g fill="#bbf7d0"><circle cx="60" cy="225" r="5"/><circle cx="100" cy="225" r="5"/><circle cx="60" cy="265" r="5"/><circle cx="100" cy="265" r="5"/></g><path d="M60 225h40v40H60z" fill="none" stroke="#bbf7d0" stroke-width="3"/>'
    '<g filter="url(#sh)"><rect x="380" y="40" width="160" height="60" rx="14" fill="#fff"/></g><circle cx="408" cy="70" r="14" fill="#2563eb"/><path d="M401 70l5 5 10-10" stroke="#fff" stroke-width="3" fill="none" stroke-linecap="round"/><rect x="430" y="60" width="90" height="8" rx="4" fill="#bfdbfe"/><rect x="430" y="76" width="60" height="8" rx="4" fill="#dbeafe"/>')

svg('hero', f'<defs>{shadow}<linearGradient id="h" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#ede9fe"/><stop offset="1" stop-color="#fce7f3"/></linearGradient></defs>'
    '<rect width="600" height="420" rx="28" fill="url(#h)"/>'
    '<circle cx="470" cy="90" r="70" fill="#f9b0f7" opacity=".5"/><circle cx="110" cy="350" r="80" fill="#c4b5fd" opacity=".35"/>'
    # desk
    '<rect x="40" y="330" width="520" height="16" rx="8" fill="#a78bfa"/>'
    # laptop
    '<g filter="url(#sh)"><rect x="250" y="170" width="250" height="160" rx="12" fill="#1e1b4b"/><rect x="262" y="182" width="226" height="136" rx="6" fill="#312e81"/>'
    '<path d="M230 330h290l-16 -0z" fill="none"/><path d="M228 322h294l-14 12H242z" fill="#475569"/></g>'
    '<g font-family="Menlo, monospace" font-size="15"><text x="276" y="212" fill="#e2e8f0" xml:space="preserve"><tspan fill="#f9a8d4">for</tspan> star in sky:</text>'
    '<text x="276" y="238" fill="#e2e8f0" xml:space="preserve">  <tspan fill="#93c5fd">draw</tspan>(star)</text><text x="276" y="264" fill="#86efac"># 12 stars drawn</text></g>'
    '<rect x="276" y="282" width="190" height="10" rx="5" fill="#4c1d95"/><rect x="276" y="282" width="140" height="10" rx="5" fill="#ee22e7"/>'
    # child
    '<g filter="url(#sh)"><circle cx="160" cy="175" r="48" fill="#7c4a2d"/><path d="M112 168c4-40 92-48 96 0-20-18-70-20-96 0z" fill="#1f2937"/>'
    '<path d="M95 330c0-70 30-100 65-100s65 30 65 100z" fill="#ee22e7"/></g>'
    '<circle cx="144" cy="180" r="4" fill="#111"/><circle cx="176" cy="180" r="4" fill="#111"/><path d="M148 198q12 10 24 0" stroke="#111" stroke-width="3" fill="none" stroke-linecap="round"/>'
    '<path d="M205 280c20 10 40 20 50 30" stroke="#7c4a2d" stroke-width="16" stroke-linecap="round" fill="none"/>'
    # floating items
    '<g filter="url(#sh)"><rect x="60" y="50" width="120" height="70" rx="14" fill="#fff"/></g><path d="M80 100l20-22 18 14 26-30 20 14" fill="none" stroke="#16a34a" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>'
    '<g filter="url(#sh)"><circle cx="520" cy="250" r="36" fill="#facc15"/></g><path d="M520 228v12M520 260v8M507 245h26" stroke="#78350f" stroke-width="5" stroke-linecap="round"/>'
    '<g filter="url(#sh)"><path d="M330 70l60-24 60 24-60 24z" fill="#1e1b4b"/><path d="M350 80v28c20 14 60 14 80 0V80l-40 16z" fill="#312e81"/></g><path d="M450 70v34" stroke="#facc15" stroke-width="4"/>', 600, 420)
print('ok', len(os.listdir(OUT)))
