# Tasks: site article page follows the board

- [x] 1. `lib/pageHeading.js`: `nlNewsArticle` owns the h1.
- [x] 2. `nlNewsArticle`: `sectionHref`, `sectionLabel`, emits `subject`; meta fields.
- [x] 3. `lib/subjectTrail.js`, `WidgetGrid.vue`, `App.vue`: trail, menu mark and tab title from the subject.
- [x] 4. `nlNewsArticle/article.js` `articleParts()` and the facts block style.
- [x] 5. `tests/site-look/article-page.spec.mjs` (runs under `check:site-look`).
- [x] 6. Live check on :8092 with a dev site build (needs learniq's `sectionHref` declaration for the trail through the section).
  - Run 29 Nov 2026 (live-portaliq-1) on a sandbox Nextcloud 34.0.6 + MariaDB, OpenRegister main, portaliq, learniq and thematiq development, the school example sets, with the `/nieuws` widgets of learniq#2956 (`sectionHref`, `sectionLabel`, `kindLabel`, the light sign-in card heading the aside) on the stored pages. "De Kinderboekenweek is begonnen" beside wilgenboom/Artikel: one h1, the article's; the trail "Home › Nieuws en documenten › De Kinderboekenweek is begonnen"; "Nieuws" marked in the menu; the tab "De Kinderboekenweek is begonnen - Mijn Wilgenboom"; the "Nieuws" pill before the date; the facts under "Boekenmarkt op het plein" as a grey block of labels and values. Left to story data (not this change, as the proposal says): the photo and the closing paragraph.
