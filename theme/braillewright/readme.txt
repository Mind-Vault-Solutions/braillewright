=== Braillewright ===
Requires at least: 5.2
Tested up to: 7.1
Stable tag: 2.0.35
License: GNU General Public License v2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html
Tags: accessibility-ready, custom-logo, custom-menu, featured-images, two-columns, left-sidebar, right-sidebar

Accessibility-first WordPress theme, maintained in-house.

== Description ==

Braillewright is an accessibility-first WordPress theme maintained in-house by Aaron Di Blasi. It is a fork of the GPL-licensed Period theme (1.750), remediated against the WCAG 2.2 AA success criteria and checked on every change by automated accessibility tests and nightly screen-reader runs. Its layout, color, font, header-image, and display features (forked from Period Pro 1.16) are built directly into the theme.

== Provenance ==

Forked from Period 1.750 (GPLv2-or-later) Source integrity hashes and full attribution are in docs/PROVENANCE.md in the Braillewright repository. "Period" and "Compete Themes" are the upstream author's marks and are not used in Braillewright's branding.

== Credits ==

Braillewright is created and maintained by Aaron Di Blasi of Mind Vault Solutions, Ltd. on behalf of Top Tech Tidbits, with engineering support from Claude Code.

== Changelog ==

= 2.0.35 =
* Pictures for Dark Mode takes a picture whose file name holds a letter outside plain ASCII, such as "logo-150-×-150.png", written as it appears on the page or percent-encoded, and finds that picture on a dark page either way; such a line had been left out when saved.

= 2.0.34 =
* In Dark Mode, a post's tag buttons keep dark words on their light fill under the mouse and with keyboard focus; the words had taken the light link color and all but vanished.
* In Dark Mode, a dividing line a post draws inside a light box of its own (a colored price card, a callout) is drawn near-black, so it shows; the dark page's gray line had vanished on such a box.
* In Dark Mode, a link under the mouse or with keyboard focus is measured once the mouse or focus moves on, not while it wears its passing colors; a focused button's fill could be painted dark for good when a late story arrived.

= 2.0.33 =
* In Dark Mode, a dropdown menu that opens as a box over the page (on a computer screen) is dark with light words, and the item under the mouse a step lighter; it had stayed the site's white box. The menu bar itself, and a dropdown inside the folded phone menu, keep the site's own colors.

= 2.0.32 =
* In Dark Mode, Jetpack's infinite-scroll footer (the bar along the bottom of list pages such as the front page, categories and search) is dark with light words, as it reads in light mode; it had stayed a near-white bar.
* In Dark Mode, the bullet beside a list item that holds only a link is measured and recolored like words, so it no longer stays dark on a dark box.
* In Dark Mode, dividing lines stay plain to see: the theme's own lines are a middle gray instead of a dark gray that all but disappeared, and a line a post draws in black for a white page is redrawn in that gray, so a page's sections no longer run together.

= 2.0.31 =
* Dark Mode underlines only links inside a sentence. A link drawn as a button or a bar, or a link with nothing else written beside it (a title, a list of links, a numbered line), keeps the look it has on a light page; until now every link in a post was underlined in Dark Mode, buttons and bars included.
* Dark Mode now reads the colors a page fades in correctly: page fades are switched off while the theme measures, so words on a box that fades to dark are no longer painted near-black.
* In Dark Mode, a focus ring a page draws in a dark color is drawn white (or near-black on a light box) while that control has keyboard focus.
* Jetpack's Share buttons read on a dark page: a light icon and words on a dark button with a light edge.
* In Dark Mode, a small icon drawn in one dark color for a white page, which all but vanishes on a dark one, is drawn in the dark page's text color. Icons of several colors (a logo, a drawing) are left alone.

= 2.0.30 =
* Pictures for Dark Mode, in Customizer > Dark Mode: for a picture made for a light page, such as a logo with dark lettering, give a version made for a dark page, one picture per line. On a dark page the picture shows that version and keeps its size, link and description; light pages are not changed, and nothing changes on a site that leaves the box empty.

= 2.0.29 =
* Dark Mode follows each reader's own device: a reader whose phone or computer is set to dark gets dark pages without pressing anything, and the page changes with the device, until the reader presses the button; from then on their own choice wins.
* On a phone the Dark Mode button stands beside the menu button, in view at the top, instead of inside the folded menu.

= 2.0.28 =
* An empty link, such as the picture link a Content Views list prints for a post with no featured picture, is skipped by screen readers and the keyboard too when the post's title link beside it goes to the same place. Version 2.0.27 did this only for links holding a picture.

= 2.0.27 =
* Headings in a post that skip a level, such as a list's level 4 titles straight under the page's title, are announced at the level they really have, so a reader who moves by headings meets no gap. They look the same.
* A picture link with no words, beside a title link to the same post, is skipped by screen readers and the keyboard, so each post in a list is announced once.
* A frame in a post with no name, such as a Formsite form or a Google calendar, is announced as what it is with the page's title, as "Form: Speaking Engagements", instead of only "frame".

= 2.0.26 =
* A Dark Mode switch for readers, off until a site turns it on (Customizer > Dark Mode). When it is on, a "Dark Mode" button sits beside the icons in the header. A reader who presses it reads every page of the site on a dark background until they press it again, and their browser remembers the choice. The header, the menu, the breadcrumbs and the footer keep the site's own colors.
* While a page is dark, boxes a post paints white or light gray itself (a newsletter's sections, a table's cells) turn dark too, and words a post colors itself (a gray note, a yellow label) are measured against what is behind them: any that would be hard to read get the dark page's own colors where those read well, otherwise white or near-black. Links in a post keep an underline. All of it goes back as it was when the reader switches dark mode off.
* Thanks to RichBeardsley2001, who first proposed a dark mode for Braillewright (pull request 78).

= 2.0.25 =
* The arrow beside a menu item with a dropdown comes from the small icon font too. Version 2.0.24 missed it, so sites with such a menu still fetched the large font, 153 KB, for one arrow.
* Jetpack's "Share this" and "Like this" headings are announced as level 2, like "Related" since 2.0.24, so no heading level is skipped after a post's title. They look the same.

= 2.0.24 =
* Faster pages. The logo, the header picture and the featured pictures come in the size the screen needs, and their place on the page is held from the start. Until now every phone got the full-size files: on donnajodhan.com a 689 KB logo and a 905 KB header picture, to show them 366 and 412 pixels wide.
* The theme's own icons come from three small fonts, 14 KB together, instead of two large ones, 274 KB together. Any other Font Awesome icon still works, from the large fonts, as before.
* Pages stay still while they load. WordPress puts a picture in the place of every emoji in the menu, and the menu's lines broke anew at that moment. The emoji now keep one width from the start. A picture in a post or a widget that says its size in its file name has its place held too.
* Search forms: every one on a page has its own field id, and the forms on the search and the not-found page have names of their own for screen readers. Three boxes in the editor (Layout, Featured Image Size, Last Updated Date) have labels. Reported in GitHub issue 83 and fixed in pull request 84 by Casey Mathews. Thank you!
* The "User Reviews" picture on the theme's page in the dashboard is gone, because those ratings were given to the older theme Braillewright comes from. So are six links in the Customizer that led nowhere.
* Footer text: write {year} where the year belongs, for example "2004 - {year}", and it changes by itself every January.
* In a list of posts, a post with comments closed and none written no longer says "Comments closed".
* With Jetpack's related posts, no heading level is skipped any more for readers who move by headings: "Related" is announced as level 2 and each post under it as level 3. They look the same.
* The green "Read More" button of the Content Views plugin is a darker green, 4.63 to 1 against its white text. It was 2.48 to 1. A color chosen in Content Views Pro still wins.
* Roboto chosen by name in the Customizer is no longer loaded twice.

= 2.0.23 =
* Link previews show the description you wrote again. With Yoast SEO, every post or page with its own meta description, and the front page, had no Open Graph description (og:description) and no link-preview (oEmbed) description at all, so Facebook, LinkedIn, Mastodon and the rest showed none. The theme's own filter cut Yoast's description at "Continue reading" and returned nothing when those words were not there. On toptechtidbits.com that was 451 of 1,361 published posts and pages.
* Descriptions Yoast builds from the excerpt are unchanged: the "Continue reading" link text is still cut off them.

= 2.0.22 =
* No more PHP warning when an excerpt is built away from a list of posts. Yoast SEO does that for the description it adds to every link preview (oEmbed) of a post with no meta description of its own, and on toptechtidbits.com each one logged "Attempt to read property "post_content" on null" (1,151 times in 30 days, mostly link previews of older newsletters).
* Nothing a visitor or a link preview sees changes: the excerpt, the "Continue reading" link and Yoast's description are the same as before.

= 2.0.21 =
* Emoji in menu labels stay on screen for quick visual identification, but screen readers and braille displays skip them, so "News" followed by a newspaper is read as "News". A label that is only an emoji is left as it is.
* The browser tab title no longer carries emoji, whoever writes it (WordPress or Yoast). Screen readers announce that title on every page load, and it cannot hide part of its text.
* Page content is not changed.

= 2.0.20 =
* The current page's main menu item no longer turns black on black (or any color on the current-page background) while the pointer is in its dropdown. It now looks the same as when the pointer is on the item itself. Seen on sites that chose a Primary Menu Current Background and no Primary Menu Background on Hover.

= 2.0.19 =
* On phones and tablets, tapping a main menu item now shows its tapped colors at once. A light tap used to catch the colors halfway through a fade, a faded background with gray text, just before the next page opened. The mouse hover fade on computers is unchanged.

= 2.0.18 =
* The Customizer's list of settings is now in alphabetical order, from Additional CSS to Widgets. The active theme stays at the top, anything a plugin adds is sorted in with the rest, and the entries inside each group keep their order.
* The "PRO" tags beside Customizer sections are gone. There is no Pro version of Braillewright: every setting is part of the theme.
* The Customizer preview no longer shows a placeholder "Braillewright WordPress Theme" link when the footer text is emptied; the preview now matches the page, which shows nothing.
* Every minified script is now rebuilt from its source by one tool, checked on every change.

= 2.0.17 =
* New Dropdown Menus section in the Customizer, for the lists that open under a main menu item. Every setting starts at the theme's usual look, so updating changes nothing until you choose.
* Dropdown Text Size: its own size for dropdown items, apart from the main menu's.
* Dropdown Link Color on Hover and Dropdown Background on Hover, for the item under the mouse or keyboard focus. Left empty, the hover text keeps your main menu's hover color where it is easy to read, and uses black or white where it is not.
* Dropdown Link Color (Current Page), for the item of the page being viewed.
* Use the Dropdown Colors on Phones Too? On narrow screens, dropdown items can take the dropdown colors instead of looking like main menu items.
* Space Between Dropdown Items and Space Inside the Dropdown Box, in pixels.
* Dropdown Border (none or a thin line, in a color you choose) and Dropdown Shadow (none or soft).
* The Dropdown Link Color and Dropdown Background settings moved here from Colors, Menus, with their saved values kept.
* The Customizer warns under the dropdown colors when a pair measures below 4.5 to 1.

= 2.0.16 =
* With Bold the Current Page in the Menu switched on, the current page's item in a dropdown menu is no longer drawn twice as heavy. The theme has always shown that item in bold type, and the option's heavier outline was added on top of it. Now the outline alone marks the current page, in the dropdown as in the top row.
* One scroll bar in the Customizer. At some display scaling settings, WordPress let the open settings section scroll inside the settings panel, which already scrolls, so two scroll bars appeared side by side. Now only the panel scrolls.

= 2.0.15 =
* When the front page shows your latest posts (Settings, Reading, Your latest posts), breadcrumbs now show Home, then Blog, on it, and Home, then Blog, then Page 2 on its later pages. A static front page still shows no breadcrumbs. As before, nothing shows until breadcrumbs are switched on under Appearance, Customize, Breadcrumbs.

= 2.0.14 =
* The logo spacing setting is now Space Above and Below the Menu. On pages without breadcrumbs it also sets the space from the bottom of the menu's words to the page below, so the space above and below the menu is always the same. Before this, a page without breadcrumbs, such as the home page, kept the theme's fixed 30 pixel gap under the menu, 38 pixels as seen on toptechtidbits.com. Pages with breadcrumbs keep the breadcrumbs' own spacing.

= 2.0.13 =
* No more empty space under an image logo. The logo used to sit on a line of text sized for the site title, and the room that line keeps for letters like g and y stayed empty below it, 8 to 16 pixels on the sites measured. A tagline beside the logo does not move. The logo's link now wraps the image exactly, so the keyboard focus outline fits the logo.
* New Space Between the Logo and the Menu setting in the Customizer's Logo section, measured as you see it, from the bottom of the logo to the tops of the menu's words. It starts at 48 pixels.
* New Primary Menu Links (Current Page) color in Colors, Menus: the text of the link to the page being viewed. Left empty, it keeps your link color where that is easy to read on the current-page background, and uses black or white where it is not. Before this, the current page's link kept the ordinary link color on any background, for example white on yellow at 1.51 to 1.
* New Bold the Current Page in the Menu and Bold Menu Links on Hover options, both off by default. The letters are drawn heavier without getting wider, so the menu never shifts.
* The Customizer warns under the current-page and hover colors when either measures below 4.5 to 1 on its menu background.

= 2.0.12 =
* New Breadcrumb Page setting on each category's edit screen (Posts, Categories, Edit). Choose a page, and posts in that category show that page in their breadcrumbs, linked, instead of the category. For example, a site whose newsletters are filed under a category named Newsletter, while visitors know the section as its Newsletters page, now shows Home, then Newsletters, then the issue. The page brings its own parent pages with it, and the blog page is not added in front of it. It is empty by default, so updating changes nothing until you choose a page.

= 2.0.11 =
* Breadcrumbs are now built into the theme, with no plugin needed. Switch them on under Appearance, Customize, Breadcrumbs. They are off by default, so updating changes nothing until you choose to.
* The trail sits in a box above the content, in your site's link color, so it reads the same on any header color. The old breadcrumbs were white text on the header, and a long title ran off the header onto the gray page, where it could not be read.
* Screen readers find the trail as a labeled navigation region and a list, hear which item is the current page, and do not hear the separators. The "skip to content" link moves past it the same way it moves past the menu.
* Posts show their category, and on sites with a separate blog page, the blog page too. When an SEO plugin has stored a post's main category, that category is used.
* Emoji are left out of the trail by default, because screen readers read each one aloud. Your page titles are not changed.
* Search engines get the same trail as structured data. With Yoast SEO active, the trail is handed to Yoast, so its structured data matches what visitors see instead of listing a different one.
* Every breadcrumb setting is in the one Breadcrumbs section, with Title Case names such as Link Color on Hover: the background (a box like the theme's other boxes, the header color, the page color, or a color you choose), the text size, the text, link and hover colors, and the margin around the trail. Colors left empty are picked to contrast with the background, and the Customizer warns when a color you choose measures below 4.5 to 1.
* One setting, Margin Around the Breadcrumbs, sets the space around the trail. Inside the box the space is the same on all four sides as you see it: the extra height of each line of text is taken off the top and bottom, which otherwise looked twice as roomy as the sides at large text sizes. Outside the box, the space above the trail, under the menu, equals the space below it; the theme's usual 30 pixel gap under the menu is reduced on pages that show a trail, allowing for the space the menu's own text already leaves.
* A long page title continues on the same line as the links before it and wraps from there, instead of dropping to a line of its own. A very long trail is cut off on screen after three lines; screen readers still read all of it.
* The theme's text uses American spelling throughout, for example color and gray.
* Theme files now carry the time they last changed in their web address, so an update reaches visitors whose browsers had saved the previous version. WordPress.com tells browsers to keep theme files for ten years, and the address used to change only when the theme's version number did.
* Yoast SEO's own breadcrumbs, for sites that turned them on in Yoast, now use the same box and settings.

= 2.0.10 =
* Featured videos render again. The featured-image slot ran through wp_kses_post(), which does not allow iframe, so every featured video shipped as an empty div. Measured on WordPress 7.1: 448 bytes in, 218 out. The slot now uses wp_kses() with an allowlist that adds iframe and source; script is still not allowed.
* Migration tools: theme mods are read from the active stylesheet instead of a hardcoded theme_mods_period, a destination holding only the theme's first-boot keys is no longer mistaken for an already-migrated site, and a refusal now exits non-zero instead of reading as success.
* New tools to carry per-post settings and editor panel positions across a Period to Braillewright cutover.

= 2.0.9 =
* Fixed the theme's own right-to-left stylesheet canceling the settings you chose in the Customizer. On a right-to-left site WordPress loaded rtl.css AFTER the Customizer's own styles, so 30 of 31 overlapping settings lost - including the link color, which fell back to the same color as body text. The stylesheet is now loaded in the proper place in the queue so your settings win.
* Added a build check that fails if theme code ever attaches Customizer styles to a stylesheet handle that was never registered. That is what let this go unnoticed: doing so fails silently, with no notice and no error anywhere.

= 2.0.8 =
* The theme name in the Infinite Scroll footer credit is now a link to the Braillewright page at https://toptechtidbits.com/braillewright/. Only the words Proudly powered by WordPress were linked before. It opens in the same tab rather than a new window.

= 2.0.7 =
* The scroll-to-top arrow no longer covers the credit line in the Infinite Scroll footer bar. At a 1280px window the text ran 40px underneath the button and the theme name was unreadable. Room is now reserved for the arrow, and only when the arrow is switched on.
* The arrow no longer covers the theme's own footer credit either. That line is centered, so it only reached the arrow once it grew long enough: at a 790px window it ran 14px underneath the button. Room is now reserved on both sides, which keeps the line centered and works the same way on right-to-left sites.
* Raised the contrast of that credit line. It shipped at #888 on a near-white bar, which measures 3.43 to 1 and fails the 4.5 to 1 that 12px text needs. It is now 15 to 1, and the WordPress link is underlined so it is still recognizable as a link.

= 2.0.6 =
* Added a second LinkedIn slot, so a site can show a company page and a personal profile side by side. Only one LinkedIn icon was available before.
* Screen readers now announce the two LinkedIn icons as LinkedIn Business Page and LinkedIn Personal Profile instead of both reading as linkedin.

= 2.0.5 =
* Fixed a missing stylesheet on right-to-left sites. The theme asked for features/styles/rtl.min.css on every right-to-left page and that file did not exist, so those sites lost a whole layer of styling. It has been missing since the June feature merge.
* Rebuilt every minified stylesheet from its source. Several had drifted: the root style.min.css was two months stale and still carried an old focus-outline defect, and the features stylesheet was missing a line-height its source specifies.
* Removed five dead links from the Braillewright dashboard in WordPress admin and pointed the Changelog link at the GitHub releases page. They led nowhere and opened in a new tab.
* Added two build checks so neither problem can return quietly: minified stylesheets are now verified against their sources, and every enqueued asset is verified to exist.

= 2.0.4 =
* Fixed the "no search results" message rendering on the dark masthead instead of in the page body, and added a search form so a visitor can retry without going back.
* Fixed a class-name collision with WordPress' own body class that added unintended padding and margin to every no-results search page.

= 2.0.3 =
* Updated the dashboard Support link to the renamed GitHub organization (MVSLTD).

= 2.0.2 =
* Added the Braillewright logo to the admin dashboard, with a full descriptive alt text.
* Refreshed the theme screenshot (theme card).

= 2.0.1 =
* Added the project authorship/credit line (no functional change).

= 2.0.0 =
* First self-maintained versioned release of Braillewright.
* Built-in automatic updates: the theme keeps itself updated for your security and ongoing accessibility (self-hosted update channel, no third-party phone-home).
* Single fused theme - the former Pro feature set (layouts, colors, fonts, header image, display controls) is built in; no companion plugin.
* WCAG 2.2 AA remediation: landmark labels, visible focus indicators, accessible search and navigation, and ongoing fixes.
* Continuously verified by automated screen-reader (NVDA + VoiceOver) and accessibility checks.

= Fork - 2026 =
* Forked from Period 1.750 and Period Pro 1.16 (the Pro feature set is merged into the theme).
* Removed the EDD Software Licensing / auto-updater (no vendor phone-home).
* Rebranded to Braillewright; the former Pro plugin is now built in.
* Ongoing accessibility remediation.
