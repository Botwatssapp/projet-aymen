from pathlib import Path

lines = Path(r"C:\Users\hp\.cursor\skills\khatt-w-noor\SKILL.md").read_text(encoding="utf-8").splitlines()
job = Path(__file__).parent

def extract_after(marker_in_next_line, min_len=50):
    for i, l in enumerate(lines):
        if l.strip() != "```js" and l.strip() != "```py":
            continue
        if i + 1 < len(lines) and marker_in_next_line in lines[i + 1]:
            end = i + 1
            while end < len(lines) and not (lines[end].strip() == "```" and end > i + min_len):
                end += 1
            return lines[i + 1 : end]
    raise SystemExit(f"block not found: {marker_in_next_line}")

job.joinpath("engine.js").write_text("\n".join(extract_after("engine.js")) + "\n", encoding="utf-8")
job.joinpath("sync.py").write_text("\n".join(extract_after("# python3 -I sync.py", min_len=20)) + "\n", encoding="utf-8")
job.joinpath("sfx.py").write_text("\n".join(extract_after("# python3 sfx.py", min_len=20)) + "\n", encoding="utf-8")
eng = job.joinpath("engine.js").read_text(encoding="utf-8")
print("engine lines", len(eng.splitlines()), "has render", "function render" in eng)