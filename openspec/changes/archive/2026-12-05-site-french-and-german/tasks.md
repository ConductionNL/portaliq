# Tasks: site-french-and-german

- [x] **T01**: `src/shared/readingLanguage.js` (`textLanguage`, `formatTag`); every site module that picks `en` or else `nl` for words, dates or numbers uses it, so a language a module does not carry reads English (REQ-SFG-001)
  - node `reading-language.spec.mjs`; the existing module specs stay green for nl and en
- [x] **T02**: `src/shared/i18n/fr.json` and `de.json`, loaded as their own chunk only for a fr or de page; English until loaded (REQ-SFG-002)
  - node `site-i18n-bundles.spec.mjs` (fr and de key-for-key equal to en); `check-site-chunks` budget unchanged for nl and en
- [x] **T03**: French and German in the `{ nl, en }` tables of the signed-out modules: brand header, footer, hero search, sign-in card, link lists, language switch (REQ-SFG-003)
- [x] **T04**: Mijn Lindenmark declares `nl`, `en`, `fr`, `de`; `/`, the six footer menus' fr and de rows, and the footer's information pages in French and German (REQ-SFG-004)
  - PHPUnit `MijnLindenmarkSiteTest`
- [x] **T05**: Live: Nextcloud 34 + PostgreSQL 16, `/` of mijn-lindenmark in nl, en, fr, de at 1440 and 390; the switch shows NL EN FR DE as board frankendesk/PtHeader; no Dutch on the fr and de pages; no page errors
  - Playwright `tests/e2e/site-french-and-german.spec.ts`, 8/8 green on Nextcloud 34 + PostgreSQL 16 + OpenRegister main (5 Dec 2026). The pass found and fixed: the header switch read the names (portal `languageSwitch: codes`, REQ-SFG-004), the skip link and the form layer's words stayed Dutch on fr/de, the sign-in card's 'or' stayed English, and two fr/de quick-search links were English. A phone draws no header switch (board zuiddrecht/MobileHome); the footer lists the languages there
  - PHPUnit `MijnLindenmarkSiteTest`, `PortalShellTest` green
