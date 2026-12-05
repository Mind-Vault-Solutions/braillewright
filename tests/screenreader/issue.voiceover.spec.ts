import { voiceOverTest as test } from "@guidepup/playwright";
import {
    BASE_URL,
    ISSUE_BRAND,
    ISSUE_PATH,
    assertIssueStructure,
    collectHeadingWalk,
    expectOwnPage,
    expectSpoken,
} from "./lib/checks";

test.describe("Braillewright issue page — VoiceOver", () => {
    test("post landmark, headings and Back-to-top labels are exposed", async ({ page, voiceOver }) => {
        await page.goto(`${BASE_URL}${ISSUE_PATH}`, { waitUntil: "load" });

        // 1) Deterministic structure (DOM / accessibility tree).
        await assertIssueStructure(page);

        // 2) What VoiceOver announces walking into the article content.
        const walk = await collectHeadingWalk(page, voiceOver, voiceOver.keyboardCommands.findNextHeading);
        console.log(`[VoiceOver issue spoken log] ${walk.note}\n${walk.speech}`);
        expectOwnPage(walk);
        expectSpoken(walk.speech, ["heading", ISSUE_BRAND]);
    });
});
