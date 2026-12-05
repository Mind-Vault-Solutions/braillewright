#!/usr/bin/env python3
"""build-icon-fonts.py -- small icon fonts that hold only the icons this theme prints.

WHY THIS EXISTS
---------------
The theme carries all of Font Awesome Free, so that authors can use any icon. Every page shows a handful of them
(the social icons, the arrow back to the top, the magnifying glass), and a browser had to fetch two whole fonts for
those: fa-brands-400.woff2 at 118 KB and fa-solid-900.woff2 at 156 KB. Google's test of 2026-12-04 named both as
the slowest text on the page.

This builds one small font per style with just the icons the theme itself can print, and tells the browser in
style.css and rtl.css which characters it covers (unicode-range). A page that shows no other icon never fetches the
big fonts; a page that does still gets them, because their own rules in all.min.css stay as they are. Nothing in the
markup changes, and the icons look the same: they are the same outlines.

The list is read from the theme, never written by hand: every social network in functions.php, every
"fas fa-...", "far fa-..." or "fab fa-..." in its PHP and JavaScript, and every icon its stylesheets write themselves
(content: "..."), such as the arrow beside a menu item with a dropdown. Version 2.0.24 missed those, and the sites with
such a menu still fetched the large font for one arrow.

The small fonts are named "Braillewright Icons" inside the file: Font Awesome's license (SIL OFL 1.1) keeps its own
name for the original. Their file names carry a fingerprint, because WordPress.com lets browsers keep a theme file
for ten years.

USAGE
    python -X utf8 tools/build-icon-fonts.py            # build the fonts and write both stylesheets (needs fonttools and brotli)
    python -X utf8 tools/build-icon-fonts.py --check    # is the list still right, and are the files there? (needs nothing)
Afterwards run `node tools/build-css.js`, as after every change to a stylesheet.
"""
import hashlib
import re
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
THEME = ROOT / "theme" / "braillewright"
FA = THEME / "assets" / "font-awesome"
SHEETS = [THEME / "style.css", THEME / "rtl.css"]
BEGIN = "/* icon fonts: begin. Written by tools/build-icon-fonts.py; change them there. */"
END = "/* icon fonts: end */"
STYLES = {
    "brands": ("Font Awesome 6 Brands", 400, "fa-brands-400.woff2"),
    "solid": ("Font Awesome 6 Free", 900, "fa-solid-900.woff2"),
    "regular": ("Font Awesome 6 Free", 400, "fa-regular-400.woff2"),
}
PREFIX = {"fab": "brands", "fas": "solid", "far": "regular", "fa-brands": "brands", "fa-solid": "solid", "fa-regular": "regular"}
# functions.php prints these under another name than the social network's own.
RENAMED = {"twitter": "x-twitter", "ok-ru": "odnoklassniki", "wechat": "weixin", "pocket": "get-pocket", "linkedin_personal": "linkedin"}
NOT_BRANDS = {"rss", "email", "email-form", "podcast", "phone"}          # printed as solid or regular icons, found below by their class


def icons():
    """{style: {icon name, ...}} for everything the theme can print."""
    out = {s: set() for s in STYLES}
    php = (THEME / "functions.php").read_text(encoding="utf-8")
    block = re.search(r"\$social_sites = array\((.*?)\n\t\t\);", php, re.S).group(1)
    for name in re.findall(r"'([a-z0-9_-]+)'\s*=>", block):
        if name.startswith("social_icon_custom_") or name in NOT_BRANDS:
            continue
        out["brands"].add(RENAMED.get(name, name))
    for f in list(THEME.rglob("*.php")) + list(THEME.rglob("*.js")):
        if "font-awesome" in f.parts or "lib" in f.parts:
            continue
        for p, name in re.findall(r"\b(fab|fas|far|fa-brands|fa-solid|fa-regular) fa-([a-z0-9-]+)", f.read_text(encoding="utf-8")):
            out[PREFIX[p]].add(name)
    return out


def css_icons():
    """{style: {name: code point}} for the icons the stylesheets write: characters of the private area in a content rule."""
    out = {s: {} for s in STYLES}
    for sheet in SHEETS:
        t = sheet.read_bytes().decode("utf-8")
        if "Font Awesome 5" in t:
            sys.exit(f"{sheet.name}: a rule asks for Font Awesome 5, which only the large fonts answer. Write Font Awesome 6.")
        for text in re.findall(r"content:\s*\"([^\"]*)\"", t):
            for ch in text:
                if 0xE000 <= ord(ch) <= 0xF8FF:
                    out["solid"][f"css-{ord(ch):x}"] = ord(ch)                  # the theme writes solid icons only (font-weight: 900)
    return out


def code_points(names):
    """{icon name: code point} from Font Awesome's own stylesheet. A network it has no icon for is left out, as on the page."""
    css = (FA / "css" / "all.css").read_text(encoding="utf-8")
    table = {}
    for sel, code in re.findall(r"((?:\.fa-[a-z0-9-]+(?:::?before)?,?\s*)+)\{\s*content:\s*\"\\([0-9a-f]+)\"", css):
        for n in re.findall(r"\.fa-([a-z0-9-]+)", sel):
            table[n] = int(code, 16)
    return {n: table[n] for n in sorted(names) if n in table}, sorted(n for n in names if n not in table)


def ranges(points):
    pts, out, i = sorted(set(points)), [], 0
    while i < len(pts):
        j = i
        while j + 1 < len(pts) and pts[j + 1] == pts[j] + 1:
            j += 1
        out.append(f"U+{pts[i]:X}" if i == j else f"U+{pts[i]:X}-{pts[j]:X}")
        i = j + 1
    return ", ".join(out)


def block(files, pts, absent):
    # Icons the theme can name and Font Awesome's font does not hold: --check must not ask for them.
    lines = [BEGIN]
    if any(absent.values()):
        lines.append("/* not in Font Awesome's own fonts: " + "; ".join(f"{s}: {', '.join(v)}" for s, v in absent.items() if v) + " */")
    for s, (family, weight, _src) in STYLES.items():
        if not pts[s]:
            continue
        lines += ["@font-face {", f'  font-family: "{family}";', "  font-style: normal;", f"  font-weight: {weight};", "  font-display: block;",
                  f'  src: url("assets/font-awesome/webfonts/{files[s]}") format("woff2");', f"  unicode-range: {ranges(pts[s].values())};", "}"]
    return "\n".join(lines + [END])


def find_files():
    return {s: next((p.name for p in sorted((FA / "webfonts").glob(f"braillewright-{s}-*.woff2"))), None) for s in STYLES}


def build():
    from fontTools import subset
    from fontTools.ttLib import TTFont
    names, pts, files, absent, from_css = icons(), {}, {}, {}, css_icons()
    for s, (_family, _weight, src) in STYLES.items():
        pts[s], missing = code_points(names[s])
        pts[s].update(from_css[s])
        for old in (FA / "webfonts").glob(f"braillewright-{s}-*.woff2"):
            old.unlink()
        if not pts[s]:
            continue
        font = TTFont(FA / "webfonts" / src, recalcTimestamp=False)      # else the hour of the build is in the file, and its name changes
        have = font.getBestCmap()
        gone = [n for n, c in pts[s].items() if c not in have]
        for n in gone:
            del pts[s][n]
        absent[s] = sorted(gone)
        opt = subset.Options(flavor="woff2", layout_features=[], name_IDs=[0, 1, 2, 3, 4, 5, 6, 13, 14], notdef_outline=True, hinting=False, desubroutinize=True)
        sub = subset.Subsetter(opt)
        sub.populate(unicodes=list(pts[s].values()))
        sub.subset(font)
        for rec in font["name"].names:
            if rec.nameID in (1, 3, 4, 6):
                rec.string = ("BraillewrightIcons-" if rec.nameID == 6 else "Braillewright Icons ") + s.capitalize()
        font.flavor = "woff2"
        font["head"].modified = font["head"].created                     # the same icons give the same file, whenever it is built
        tmp = FA / "webfonts" / f"braillewright-{s}.tmp"
        font.save(tmp, reorderTables=True)
        data = tmp.read_bytes()
        tmp.unlink()
        files[s] = f"braillewright-{s}-{hashlib.sha256(data).hexdigest()[:8]}.woff2"
        (FA / "webfonts" / files[s]).write_bytes(data)
        print(f"{files[s]}: {len(pts[s])} icons, {len(data):,} bytes (the whole font: {(FA / 'webfonts' / src).stat().st_size:,})"
              + (f"; no icon for {', '.join(sorted(missing + gone))}" if missing or gone else ""))
    for sheet in SHEETS:
        t = sheet.read_bytes().decode("utf-8")
        new = block(files, pts, absent)
        if BEGIN in t:
            t = t[:t.index(BEGIN)] + new + t[t.index(END) + len(END):]
        else:
            sys.exit(f"{sheet.name} has no place for the block; put the two marker lines into it first")
        sheet.write_bytes(t.encode("utf-8"))
    return 0


def check():
    names, bad, from_css = icons(), [], css_icons()
    files = find_files()
    for sheet in SHEETS:
        t = sheet.read_bytes().decode("utf-8")
        have = t[t.index(BEGIN):t.index(END) + len(END)] if BEGIN in t and END in t else ""
        for s, (family, weight, src) in STYLES.items():
            pts, _missing = code_points(names[s])
            pts.update(from_css[s])
            m = re.search(r"@font-face \{\s*font-family: \"%s\";\s*font-style: normal;\s*font-weight: %d;.*?url\(\"assets/font-awesome/webfonts/([^\"]+)\"\).*?unicode-range: ([^;]+);" % (re.escape(family), weight), have, re.S)
            if not pts:
                continue
            if not m:
                bad.append(f"{sheet.name}: no rule for the {s} icons")
                continue
            if not (FA / "webfonts" / m.group(1)).exists() or m.group(1) != files[s]:
                bad.append(f"{sheet.name}: {m.group(1)} is not the file in assets/font-awesome/webfonts ({files[s]})")
            covered = set()
            for r in m.group(2).split(","):
                a, _, b = r.strip()[2:].partition("-")
                covered |= set(range(int(a, 16), int(b or a, 16) + 1))
            known = re.search(r"/\* not in Font Awesome's own fonts: (.*?) \*/", have)
            absent = {x for part in (known.group(1).split("; ") if known else []) if part.startswith(s + ": ") for x in part[len(s) + 2:].split(", ")}
            lacking = [n for n, c in pts.items() if c not in covered and n not in absent]
            if lacking:
                bad.append(f"{sheet.name}: the {s} font lacks {', '.join(lacking[:8])}")
    for b in bad:
        print("FAIL", b)
    print("RESULT:", "FAIL -- run: python -X utf8 tools/build-icon-fonts.py" if bad else f"PASS -- {sum(len(v) for v in names.values())} icons in the theme's own code and {sum(len(v) for v in from_css.values())} in its stylesheets, all in the small fonts.")
    return 1 if bad else 0


if __name__ == "__main__":
    sys.exit(check() if "--check" in sys.argv else build())
