#!/usr/bin/env python3
"""check-puc-vendor.py - the Plugin Update Checker's vendor files are in the theme AND in git.

The theme bundles the Plugin Update Checker in theme/braillewright/lib/plugin-update-checker/.
Its Autoloader loads vendor/Parsedown.php and vendor/PucReadmeParser.php, and Parsedown.php
loads vendor/ParsedownModern.php. Until 2026-12-08 the repo's .gitignore line `vendor/` (meant
for Composer) also kept that folder out of git, so CI's `wpcom` artifact (what TTT staging
deploys), every worktree and every fresh clone lacked those three files; staging ran without
them, and the release zips had them only because the main checkout held an untracked copy.

This check fails (exit 1) when any of those files is missing, empty, or present but not
tracked by git (a fresh clone, and so the CI artifact, would lack it). The list is READ FROM
THE LIBRARY ITSELF - the Autoloader's static map, then each vendor file's own
`require __DIR__ . '/X.php'` - never typed here, so a library upgrade carries its own list.
It fails closed: no Autoloader, or a static map with no vendor entry, is a failure.
The release zip builder (ops/build_release_zip.py, outside this repo) runs the same rule on
every zip it builds and refuses one without them.

    python3 tools/check-puc-vendor.py               # checks theme/braillewright
    python3 tools/check-puc-vendor.py <theme dir>
    python3 tools/check-puc-vendor.py --self-test   # proves each failure on a temporary copy

Runs as a BLOCKING step in the php-lint job of .github/workflows/ci.yml, with its self-test.
"""
import os
import posixpath
import re
import shutil
import subprocess
import sys
import tempfile

PUC = "lib/plugin-update-checker"
AUTOLOADER = re.compile(re.escape(PUC) + r"/Puc/v\d+p\d+/Autoloader\.php")
MAP_ENTRY = re.compile(r"=>\s*'(vendor/[^']+\.php)'")
DIR_REQUIRE = re.compile(r"\b(?:require|include)(?:_once)?\s*\(?\s*__DIR__\s*\.\s*'/([^']+\.php)'")
DEFAULT_THEME = os.path.join(os.path.dirname(os.path.dirname(os.path.abspath(__file__))), "theme", "braillewright")


def theme_files(theme):
    out = set()
    for dp, dn, fn in os.walk(theme):
        dn[:] = [d for d in dn if d != ".git"]
        for f in fn:
            out.add(os.path.relpath(os.path.join(dp, f), theme).replace(os.sep, "/"))
    return out


def read(theme, rel):
    with open(os.path.join(theme, *rel.split("/")), "rb") as f:
        return f.read()


def vendor_files(theme, names):
    """(theme-relative vendor paths, None) or (None, reason)."""
    loaders = sorted(n for n in names if AUTOLOADER.fullmatch(n))
    if len(loaders) != 1:
        return None, f"expected exactly one {PUC}/Puc/v*p*/Autoloader.php, found {len(loaders)}"
    todo = MAP_ENTRY.findall(read(theme, loaders[0]).decode("utf-8", "replace"))
    if not todo:
        return None, f"no vendor/ entry in the static map of {loaders[0]}"
    need = []
    while todo:
        rel = PUC + "/" + posixpath.normpath(todo.pop(0))
        if rel in need:
            continue
        need.append(rel)
        if rel in names:
            for inc in DIR_REQUIRE.findall(read(theme, rel).decode("utf-8", "replace")):
                todo.append(posixpath.join(posixpath.dirname(rel[len(PUC) + 1:]), inc))
    return need, None


def tracked(theme):
    """Theme-relative paths git tracks under the PUC folder, or None when this is not a git checkout."""
    try:
        r = subprocess.run(["git", "-C", theme, "ls-files", "-z", "--", PUC],
                           capture_output=True, timeout=60)
    except (OSError, subprocess.SubprocessError):
        return None
    if r.returncode != 0:
        return None
    return {p.decode("utf-8") for p in r.stdout.split(b"\0") if p}


def problems(theme):
    names = theme_files(theme)
    vendor, why = vendor_files(theme, names)
    if why:
        return [why], []
    out = []
    git = tracked(theme)
    for rel in vendor:
        if rel not in names:
            out.append(f"missing {rel}")
        elif not read(theme, rel):
            out.append(f"empty {rel}")
        elif git is not None and rel not in git:
            out.append(f"not tracked by git (a fresh clone and the CI artifact would lack it): {rel}")
    return out, vendor


def self_test():
    tmp = tempfile.mkdtemp(prefix="puc-vendor-selftest-")
    results = []

    def expect(label, theme, want_fail, needle=""):
        bad, _ = problems(theme)
        ok = bool(bad) == want_fail and (not needle or any(needle in b for b in bad))
        results.append(ok)
        print(f"{'PASS' if ok else 'FAIL'}  {label}: {bad or 'clean'}")

    try:
        copy = os.path.join(tmp, "theme")
        shutil.copytree(os.path.join(DEFAULT_THEME, *PUC.split("/")), os.path.join(copy, *PUC.split("/")))
        _, vendor = problems(copy)
        results.append(len(vendor) >= 3)
        print(f"{'PASS' if results[-1] else 'FAIL'}  the library names at least the three files of 2026-12-08: {vendor}")
        expect("a full copy (not a git checkout) is clean", copy, False)
        for rel in vendor:
            aside = os.path.join(tmp, "aside")
            src = os.path.join(copy, *rel.split("/"))
            shutil.move(src, aside)
            expect(f"fails without {rel}", copy, True, "missing")
            shutil.move(aside, src)
        empty = os.path.join(copy, *vendor[0].split("/"))
        keep = read(copy, vendor[0])
        open(empty, "wb").close()
        expect(f"fails on an empty {vendor[0]}", copy, True, "empty")
        with open(empty, "wb") as f:
            f.write(keep)
        loader = sorted(n for n in theme_files(copy) if AUTOLOADER.fullmatch(n))[0]
        aside = os.path.join(tmp, "aside")
        shutil.move(os.path.join(copy, *loader.split("/")), aside)
        expect("fails closed without the Autoloader", copy, True, "Autoloader")
        shutil.move(aside, os.path.join(copy, *loader.split("/")))
        # A git checkout where one vendor file is on disk but not in the index: the 2026-12-08 bug.
        git = ["git", "-C", copy, "-c", "core.autocrlf=false"]
        if subprocess.run(git + ["init", "-q"], capture_output=True).returncode == 0:
            subprocess.run(git + ["add", "--", PUC], check=True, capture_output=True)
            subprocess.run(git + ["rm", "-q", "--cached", "--", vendor[-1]], check=True, capture_output=True)
            expect(f"fails when {vendor[-1]} is on disk but not tracked", copy, True, "not tracked")
            subprocess.run(git + ["add", "--", vendor[-1]], check=True, capture_output=True)
            expect("a git checkout tracking all of them is clean", copy, False)
        else:
            results.append(False)
            print("FAIL  git init did not run, so the tracked-by-git case was not proven")
    finally:
        shutil.rmtree(tmp, ignore_errors=True)
    print(f"self-test: {sum(results)} of {len(results)} passed")
    return 0 if all(results) else 1


def main():
    args = sys.argv[1:]
    if args == ["--self-test"]:
        return self_test()
    if len(args) > 1 or (args and args[0].startswith("-")):
        print(__doc__)
        return 2
    theme = args[0] if args else DEFAULT_THEME
    bad, vendor = problems(theme)
    if bad:
        print("FAILED: the Plugin Update Checker's vendor files are not all in the theme and in git:")
        for b in bad:
            print(f"  - {b}")
        return 1
    print(f"OK: {len(vendor)} vendor file(s) present and tracked: {', '.join(vendor)}")
    return 0


if __name__ == "__main__":
    sys.exit(main())
