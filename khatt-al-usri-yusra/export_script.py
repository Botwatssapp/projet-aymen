import re
from pathlib import Path
t = Path("scene.html").read_text(encoding="utf-8")
caps = re.findall(r"text: '([^']+)'", t)
lines = []
for i, c in enumerate(caps, 1):
    spoken = c.replace("*", "").replace("{", "").replace("}", "")
    spoken = spoken.replace("/", " ")
    lines.append(spoken.strip())
Path("script-voice.txt").write_text("\n".join(lines), encoding="utf-8")
print(len(lines))