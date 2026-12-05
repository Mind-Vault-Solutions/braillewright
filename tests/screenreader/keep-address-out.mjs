#!/usr/bin/env node
/**
 * Take the address of the site under test out of the files a run uploads.
 *
 * This repository is public, so anyone signed in to GitHub can download the report files of a
 * run. GitHub masks a secret in the LOG only, and Playwright writes the address of every page it
 * opened into its HTML report (inside a zip inside the page). Until 2026-12-04 every nightly
 * staging report carried staging's address that way, which is the one thing SR_BASE_URL is a
 * secret for.
 *
 * What is kept: the text files of a failed test (test-results/**), with the address replaced by
 * SITE-UNDER-TEST. What is removed: the HTML report, and every file that is not text. Everything
 * the tests print, the spoken logs included, is in the run's log.
 *
 *     node keep-address-out.mjs              # uses SR_BASE_URL
 *     node keep-address-out.mjs --self-test  # proves it on made-up files
 *
 * Exits 1 when a kept file still holds the address, so the upload step after it does not run.
 */
import fs from "node:fs";
import os from "node:os";
import path from "node:path";
import { fileURLToPath } from "node:url";

const TEXT = /\.(md|txt|json|html|xml|log)$/i;

function filesUnder(dir) {
    if (!fs.existsSync(dir)) {
        return [];
    }
    return fs.readdirSync(dir, { withFileTypes: true }).flatMap((entry) => {
        const p = path.join(dir, entry.name);
        return entry.isDirectory() ? filesUnder(p) : [p];
    });
}

export function clean(root, baseUrl) {
    const host = new URL(baseUrl).host;
    const holds = (text) => text.toLowerCase().includes(host.toLowerCase());
    const pattern = new RegExp(host.replace(/[.*+?^${}()|[\]\\]/g, "\\$&"), "gi");
    fs.rmSync(path.join(root, "playwright-report"), { recursive: true, force: true });
    let changed = 0;
    let removed = 0;
    for (const file of filesUnder(path.join(root, "test-results"))) {
        if (!TEXT.test(file)) {
            fs.rmSync(file);
            removed++;
            continue;
        }
        const was = fs.readFileSync(file, "utf8");
        if (holds(was)) {
            fs.writeFileSync(file, was.replace(pattern, "SITE-UNDER-TEST"));
            changed++;
        }
    }
    const left = filesUnder(path.join(root, "test-results"));
    const bad = left.filter((file) => holds(file) || holds(fs.readFileSync(file, "utf8")));
    return { kept: left.length, changed, removed, bad: bad.length };
}

function selfTest() {
    const root = fs.mkdtempSync(path.join(os.tmpdir(), "bw-keep-"));
    const put = (rel, body) => {
        fs.mkdirSync(path.dirname(path.join(root, rel)), { recursive: true });
        fs.writeFileSync(path.join(root, rel), body);
    };
    const secret = "https://staging-1234.example.test";
    put("playwright-report/index.html", `page.goto(${secret}/)`);
    put("playwright-report/data/x.zip", "PK");
    put("test-results/one/error-context.md", `- /url: ${secret}/a and STAGING-1234.example.test again`);
    put("test-results/one/shot.png", Buffer.from([0x89, 0x50]));
    put("test-results/two/error-context.md", "nothing to hide");
    const r = clean(root, secret);
    const md = fs.readFileSync(path.join(root, "test-results/one/error-context.md"), "utf8");
    const checks = {
        "the HTML report is gone": !fs.existsSync(path.join(root, "playwright-report")),
        "the picture is gone": !fs.existsSync(path.join(root, "test-results/one/shot.png")),
        "the address is gone in both spellings": md === "- /url: https://SITE-UNDER-TEST/a and SITE-UNDER-TEST again",
        "the other note is untouched": fs.readFileSync(path.join(root, "test-results/two/error-context.md"), "utf8") === "nothing to hide",
        "the counts are right": JSON.stringify(r) === JSON.stringify({ kept: 2, changed: 1, removed: 1, bad: 0 }),
        "a folder without results is fine": clean(fs.mkdtempSync(path.join(os.tmpdir(), "bw-none-")), secret).kept === 0,
    };
    for (const [name, ok] of Object.entries(checks)) {
        console.log(ok ? "ok  " : "FAIL", name);
    }
    process.exit(Object.values(checks).every(Boolean) ? 0 : 1);
}

if (process.argv.includes("--self-test")) {
    selfTest();
}
if (!process.env.SR_BASE_URL) {
    console.error("SR_BASE_URL is not set, so the address to take out is unknown.");
    process.exit(1);
}
const result = clean(path.dirname(fileURLToPath(import.meta.url)), process.env.SR_BASE_URL);
console.log(`kept ${result.kept} files, took the address out of ${result.changed}, removed ${result.removed} that are not text`);
process.exit(result.bad ? 1 : 0);
