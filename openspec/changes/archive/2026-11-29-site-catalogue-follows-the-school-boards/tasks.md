# Tasks: site catalogue follows the school boards

- [x] 1. `PublicCatalogueQuery`: facets by kind and by audience; `PublicCatalogue` keeps a news item's audience; endpoint `facetsBy`.
- [x] 2. `publicCatalogue.js` sends `facetsBy`; `catalogue.js` helpers (`facetsByOf`, `facetControl`, `chooseOne`, `metaLine`).
- [x] 3. `NlCatalogue.vue`: radios and menus, hidden label, rail search, meta card style, chevron, dated top line; styles; meta fields.
- [x] 4. Tests: `tests/site-look/catalogue-boards.spec.mjs`, `PublicCatalogueTest`.
- [x] 5. Live check on :8092 (needs learniq's block props for the filters and styles).
  - Run 29 Nov 2026 (live-portaliq-1) on a sandbox Nextcloud 34.0.6 + MariaDB, OpenRegister main, portaliq, learniq and thematiq development, the school example sets, with learniq#2957's `nlCatalogue` props on the stored search pages. De Wilgenboom's "Nieuws en documenten" beside wilgenboom/Zoeken: the field without a visible label and its button; "Filters" with "Soort" as checkboxes ("Nieuws (6)") and "Voor wie" as radios ("hele school (5)", "groep 7 (1)"); "6 resultaten" and "Sorteren: Nieuwste eerst"; each card with the kind pill, the date and the audience and a chevron. Esdoornveen's Opleidingen draws meta cards (the first fact as a label under the summary), "Beste match" first; the academy's Cursusaanbod the search in the filter rail with a magnifier button and date tiles.
  - Found and fixed: the date and the audience above a title stood side by side without the board's middle dot ("1 oktober 2026 · hele school"); `.nl-catalogue__line > time + span::before` adds it; test in `tests/site-look/catalogue-boards.spec.mjs` (red before, green after).
  - Not this change (as the proposal says): programme links and facts, the level as the first fact, "Schooljaar", "Leerjaar" and "Richting" facets, newsletters, documents and open days in the results (story data and the public index).
