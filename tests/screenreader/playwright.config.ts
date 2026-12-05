import { defineConfig } from "@playwright/test";
import { screenReaderConfig } from "@guidepup/playwright";

/**
 * Screen-reader smoke config for Braillewright.
 *
 * `screenReaderConfig` (from @guidepup/playwright) supplies the settings real
 * screen readers require: a headed browser, a single worker, and no test
 * parallelism. We layer our own project split on top so CI can run
 * `--project=nvda` on a Windows runner and `--project=voiceover` on a macOS
 * runner; tests are matched by filename suffix (`*.nvda.spec.ts` /
 * `*.voiceover.spec.ts`).
 *
 * Timeouts are generous: driving a real screen reader step-by-step is slow.
 */
export default defineConfig({
    ...screenReaderConfig,
    testDir: ".",
    timeout: 5 * 60 * 1000,
    expect: { timeout: 30 * 1000 },
    // Retries are set per-project below: NVDA starts every time, VoiceOver on the macOS runner does
    // not. This top-level value is the NVDA default.
    retries: 2,
    reporter: [["list"], ["html", { open: "never" }]],
    projects: [
        // NVDA passes on the first attempt; the top-level 2 retries applies here.
        { name: "nvda", testMatch: /.*\.nvda\.spec\.ts/ },
        // VoiceOver: a start can fail ("VoiceOver cannot be started") and succeed on the next try; 1 of 9
        // did on macos-26 in the first run there (2026-12-04), about half on macos-14 before. Four retries
        // cover that. It was ten, and then a check that really fails takes the job to its time limit.
        // Which Mac it runs on, and why: the workflow matrix.
        { name: "voiceover", testMatch: /.*\.voiceover\.spec\.ts/, retries: 4 },
    ],
});
