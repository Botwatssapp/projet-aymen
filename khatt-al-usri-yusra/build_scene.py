# -*- coding: utf-8 -*-
from pathlib import Path

def wd(s):
    s = s.replace("*", "").replace("{", "").replace("}", "").replace("/", " ")
    return max(1, len([w for w in s.split() if w]))

beats_spec = [
  ("أتظنّ *الكرب*/ خاتمةً للأمر؟", "navy", None, "clock", []),
  ("الناسُ ترسم *النهاية*", "navy", "wipe", "crowd_sad", []),
  ("لكن *سورة الشرح*/ تقول غيرَ ذلك", "night", "iris", "book", ["[CX, MID-40*u]"]),
  ("فَإِنَّ مَعَ *الْعُسْرِ*/ يُسْرًا", "night", "wipe", "glow_verse", []),
  ("ليس في غدٍ بعيد", "peach", None, "fig_stand", []),
  ("*مَعَهُ* في آنٍ واحد", "peach", None, "halo", []),
  ("لماذا *تكرّرت* الآية؟", "navy", "wipe", "qmark", []),
  ("إِنَّ مَعَ *الْعُسْرِ*/ يُسْرًا", "night", "iris", "book2", ["[CX, GY-260*u]"]),
  ("ثانيةً… *تأكيد*", "cream", None, "check", []),
  ("ليس *عسرًا* واحدًا", "navy", "wipe", "scribble", []),
  ("*يُسْران* يغلِبَانه", "cream", "iris", "two_sun", ["[CX+100*u, GY-200*u]"]),
  ("ليس الأمرُ أنّ *الكرب*/ يبقى", "navy", "wipe", "sad_big", []),
  ("بل أنّك *تستعجل*", "navy", None, "clock2", []),
  ("العسر كَ*جحر*/ في الأرض", "sand", "iris", "hole_open", ["[CX, GY-8*u]"]),
  ("ضيقٌ من الداخل", "navy", "wipe", "hole_fig", []),
  ("واليسر يدخل/ *ويُخرجه*", "cream", "iris", "rescue", ["[CX, GY-8*u]"]),
  ("في التفسير…/ مثلٌ بسيط", "peach", None, "think", []),
  ("العسر داخل *الجحر*", "navy", "wipe", "hole_scrib", []),
  ("واليسر خلفه/ *حالًا*", "peach", "iris", "orange_walk", ["[CX+80*u, GY-200*u]"]),
  ("{سورة الشرح} نزلت/ *مرتين*", "night", "wipe", "book", []),
  ("فَإِنَّ مَعَ *الْعُسْرِ*/ يُسْرًا", "night", None, "rays", []),
  ("إِنَّ مَعَ *الْعُسْرِ*/ يُسْرًا", "night", "iris", "rays2", ["[CX, GY-280*u]"]),
  ("لا يغلب عسرٌ/ *يُسْرَيْن*", "cream", "wipe", "bars", []),
  ("هل أنت في *ضيق*/ الآن؟", "navy", "wipe", "hl_fig", []),
  ("اليسر *قريب*", "peach", "iris", "door", ["[CX+60*u, GY-220*u]"]),
  ("فَإِذَا فَرَغْتَ/ *فَانْصَبْ*", "sand", "wipe", "stand", []),
  ("وَإِلَىٰ رَبِّكَ/ *فَارْغَبْ*", "peach", "iris", "dua", ["[CX, GY-300*u]"]),
  ("ارفع يديك/ *بصبر*", "cream", None, "raise", []),
  ("الضيق *يضمحل*", "sand", "wipe", "scrib_shrink", []),
  ("واليسر *يكبر*", "peach", "iris", "rings", ["[CX, GY-320*u]"]),
  ("لا تستعجل/ على *الفرج*", "navy", "wipe", "clock_slow", []),
  ("واصل *خطواتك*", "cream", None, "walk", []),
  ("نحو اليسر", "peach", "iris", "walk_sun", ["[CX+80*u, GY-150*u]"]),
  ("ولو لم ترَه/ *بعد*", "sand", "wipe", "lookup", []),
  ("ربُّك قالها/ *مرتين*", "night", "iris", "book_sm", ["[CX, MID]"]),
  ("لئلّا *تنسى*", "cream", "wipe", "bulb", []),
  ("فَإِنَّ مَعَ *الْعُسْرِ*/ يُسْرًا", "peach", None, "cheer", []),
  ("إِنَّ مَعَ *الْعُسْرِ*/ يُسْرًا", "sand", "iris", "arcs", ["[CX, GY-280*u]"]),
  ("اليسر *مَعَك*", "peach", "wipe", "two_rings", []),
  ("اذكرها/ *إذا ضاق بك*", "cream", None, "end_motif", []),
]

draw_bodies = {
  "clock": "clock(CX, GY-320*u, 52, lt, .35) + fig({x:CX, pose:P.ask(lt)})",
  "clock2": "clock(CX+40*u, GY-300*u, 48, lt, .8) + fig({x:CX-60*u, pose:P.think()})",
  "crowd_sad": "crowd(4, {s:.58, gap:130}, i=>({pose:P.sad()}))",
  "book": "book(CX, MID-40*u, span(lt,.2,1.2), lt, .85) + fig({x:CX-140*u, s:.9, pose:P.lookUp()})",
  "book_sm": "book(CX, MID, span(lt,.2,1), lt, .7)",
  "glow_verse": "cone(CX, span(lt,.1,1), 140) + arcs(CX, GY-200*u, 120*u, lt)",
  "fig_stand": "fig({x:CX, pose:P.shrug()})",
  "halo": "(()=>{fig({x:CX, hl:1, pose:P.stand()}); return halo(fig.last.head[0], fig.last.head[1], fig.last.hr*2.2, span(lt,.3,1), lt);})()",
  "qmark": "qmark(CX, MID-30*u, 70, span(lt,.2,.9))",
  "book2": "book(CX, MID-20*u, span(lt,.15,1), lt) + rays(CX, GY-260*u, 40*u, 110*u, 12, span(lt,.4,1), lt)",
  "check": "check(CX, GY-280*u, 34, span(lt,.2,1))",
  "scribble": "scribble(CX, GY-380*u, 38*u, span(lt,.1,1), lt)",
  "two_sun": "sun(CX-100*u, span(lt,.2,1), lt, 48) + sun(CX+100*u, span(lt,.35,1), lt+1, 48)",
  "sad_big": "scribble(CX, GY-400*u, 46*u, .9, lt) + fig({x:CX, pose:P.sad()})",
  "clock_slow": "clock(CX+20*u, GY-300*u, 46, lt, .15) + fig({x:CX-80*u, pose:P.think()})",
  "hole_open": "hole(CX, span(lt,0,1)) + scribble(CX, GY-50*u, 22*u, span(lt,.3,1), lt)",
  "hole_fig": "hole(CX,1) + fig({x:CX, g:GY-18*u, s:.85, pose:mixPose(P.sit(),P.sad(),.6)}) + scribble(CX, GY-120*u, 28*u, .8, lt)",
  "rescue": "(()=>{const k=span(lt,.2,1); return hole(CX,1)+fig({x:CX, g:GY-18*u, s:.85, alpha:1-k, pose:P.sad()})+fig({x:CX+140*u, hl:1, pose:P.walk(lt)})+rays(CX, GY-80*u, 30*u, 90*u, 14, k, lt);})()",
  "think": "fig({x:CX, pose:P.think()}) + bulb(CX+100*u, GY-350*u, span(lt,.3,1), lt, .75)",
  "hole_scrib": "hole(CX,1)+scribble(CX, GY-90*u, 32*u, 1, lt)+cross(CX+120*u, GY-320*u, 22, span(lt,.4,1))",
  "orange_walk": "hole(CX,1)+fig({x:CX-160*u+span(lt,0,1.8)*200*u, hl:1, pose:P.walk(lt)})+sun(CX, span(lt,.5,1.3), lt, 55)",
  "rays": "rays(CX, GY-280*u, 50*u, 130*u, 16, span(lt,.2,1), lt)+fig({x:CX, pose:P.lookUp()})",
  "rays2": "rays(CX, GY-300*u, 55*u, 140*u, 18, 1, lt)+rings(CX, GY-250*u, 100*u, lt)",
  "bars": "bars(CX, [.4,.55,.7,.95], span(lt,.2,1))",
  "hl_fig": "fig({x:CX, hl:1, pose:P.sad()}) + scribble(CX+10*u, GY-360*u, 30*u, .7, lt)",
  "door": "door(CX+60*u, span(lt,.35,1.2), lt, 95, 200) + fig({x:CX-90*u, pose:P.walk(lt)})",
  "stand": "fig({x:CX, pose:P.stand()}) + check(CX, GY-300*u, 28, span(lt,.5,1))",
  "dua": "fig({x:CX, pose:P.dua()}) + glow(CX, GY-340*u, 130*u, .4*span(lt,.2,1))",
  "raise": "fig({x:CX, pose:P.raise(lt)}) + arcs(CX, GY-360*u, 110*u, lt)",
  "scrib_shrink": "scribble(CX, GY-380*u, 20*u+16*u*(1-span(lt,.2,1.2)), 1, lt)",
  "rings": "rings(CX, GY-320*u, 130*u, lt) + sun(CX, span(lt,.2,1), lt, 58)",
  "walk": "hole(CX-40*u,.6)+fig({x:CX-120*u+span(lt,0,2)*140*u, pose:P.walk(lt)})",
  "walk_sun": "fig({x:CX-span(lt,0,1.6)*100*u, hl:1, pose:P.walk(lt)}) + sun(CX+80*u, span(lt,.3,1.1), lt)",
  "lookup": "fig({x:CX, pose:P.lookUp()}) + qmark(CX, GY-400*u, 40, span(lt,.3,.9), OR)",
  "bulb": "bulb(CX, GY-360*u, span(lt,.2,1), lt)",
  "cheer": "fig({x:CX, hl:1, pose:P.cheer(lt)})",
  "arcs": "arcs(CX, GY-280*u, 140*u, lt, 5) + glow(CX, GY-300*u, 160*u, .45)",
  "two_rings": "(()=>{let s=fig({x:CX-70*u, hl:1}); s+=rings(fig.last.head[0],fig.last.head[1]+50*u,90*u,lt); s+=fig({x:CX+70*u}); s+=rings(fig.last.head[0],fig.last.head[1]+50*u,90*u,lt+.3); return s;})()",
  "end_motif": "hole(CX,1)+sun(CX, span(lt,.2,1), lt, 52)+fig({x:CX, pose:P.raise(lt)})",
}

lines = []
total = 0
for text, bg, tr, key, at in beats_spec:
    words = wd(text)
    d = max(1.6, 0.42 * words + 1.0)
    if text.startswith("فَإِنَّ") or text.startswith("إِنَّ مَعَ"):
        d = max(d, 2.5)
    d = round(d, 2)
    total += d
    parts = [f"d: {d}", f"bg: '{bg}'", f"text: '{text}'"]
    if tr:
        parts.append(f"tr: '{tr}'")
    if at:
        parts.append(f"at: {at[0]}")
    if key in ("rescue", "orange_walk", "walk", "walk_sun", "door"):
        parts.append("sfx: [[.3,'step',-8],[.7,'step',-8]]")
    elif key == "dua" or key == "end_motif":
        parts.append("sfx: [[.5,'chime',-4]]")
    elif tr == "wipe":
        parts.append("sfx: [[.2,'pop',-6]]")
    body = draw_bodies[key]
    parts.append(f"draw: lt => {body}")
    lines.append("  { " + ", ".join(parts) + " },")

print(f"// total ~{total:.1f}s")

template = r'''<!doctype html><html><head><meta charset="utf-8">
<link rel="stylesheet" href="node_modules/@fontsource/ibm-plex-sans-arabic/arabic-700.css">
<link rel="stylesheet" href="node_modules/@fontsource/ibm-plex-sans-arabic/arabic-500.css">
<link rel="stylesheet" href="node_modules/@fontsource/ibm-plex-sans-arabic/latin-700.css">
<script>
const q = new URLSearchParams(location.search);
window.CFG = { W: +(q.get('w') || 1080), H: +(q.get('h') || 1920) };
</script>
<style>
html,body{margin:0;background:#000}
#stage{position:relative;overflow:hidden}
#svg{position:absolute;inset:0}
#caps{position:absolute;inset:0;pointer-events:none}
.cap{position:absolute;left:6%;right:6%;direction:rtl;text-align:center;font-family:'IBM Plex Sans Arabic';font-weight:700;color:var(--ink);white-space:normal}
.cap span{display:inline-block;will-change:transform}
.cap .hl{color:#EE7B30}
.cap .sm{font-size:.42em;font-weight:500;vertical-align:.55em;opacity:.9}
</style></head><body>
<div id="stage"><svg id="svg"></svg><div id="caps"></div></div>
<script src="timing.js"></script><script src="engine.js"></script>
<script>
function hole(x, k) {
  const hw = 58 * u * span(k, 0, 1, easeOut), hh = 24 * u * span(k, 0, 1, easeOut), y = GY - 6 * u;
  const id = gid();
  return `<ellipse cx="${f1(x)}" cy="${f1(y)}" rx="${f1(hw)}" ry="${f1(hh)}" fill="${BG.dark ? '#0a0c12' : '#2a221c'}" opacity="${f1(.75 + .2 * span(k, 0, 1))}"/><ellipse cx="${f1(x)}" cy="${f1(y + hh * .35)}" rx="${f1(hw * .85)}" ry="${f1(hh * .55)}" fill="${OR}" opacity="${f1(.12 * span(k, .4, 1))}"/>`;
}
const BEATS = [
'''
template += "\n".join(lines) + "\n];\ninit();\n</script></body></html>\n"

Path("scene.html").write_text(template, encoding="utf-8")
Path("timing.js").write_text("window.TIMING = null;\n", encoding="utf-8")
print("scene.html written", len(beats_spec), "beats", round(total,1), "s")