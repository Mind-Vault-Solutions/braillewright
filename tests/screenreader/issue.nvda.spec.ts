import { nvdaTest as test } from "@guidepup/playwright";
import {
    BASE_URL,
    ISSUE_BRAND,
    ISSUE_PATH,
    assertIssueStructure,
    collectHeadingWalk,
    expectOwnPage,
    expectSpoken,
} from "./lib/checks";

test.describe("Braillewright issue page — NVDA", () => {
    test("post landmark, headings and Back-to-top labels are exposed", async ({ page, nvda }) => {
        await page.goto(`${BASE_URL}${ISSUE_PATH}`, { waitUntil: "load" });

        // 1) Deterministic structure (DOM / accessibility tree).
        await assertIssueStructure(page);

        // 2) What NVDA announces walking into the article content.
        const walk = await collectHeadingWalk(page, nvda, nvda.keyboardCommands.moveToNextHeading);
        console.log(`[NVDA issue spoken log] ${walk.note}\n${walk.speech}`);
        expectOwnPage(walk);
        expectSpoken(walk.speech, ["heading", ISSUE_BRAND]);
    });
});
