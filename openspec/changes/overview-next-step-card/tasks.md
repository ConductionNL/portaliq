## 1. Next-step card

- [x] 1.1 `PortalOverview`: `nextStep` in the collection displays, its `rows` kept as for a list,
      `more`/`mores` kept on a collection block; PHPUnit `testANextStepBlockKeepsItsRowAndItsLink`.
- [x] 1.2 Register: the overview item takes `more` and `mores`.
- [x] 1.3 `nextStep.js` (`nextStepOf`) and `NextStepCard.vue`; `ContributionPage` draws a
      `nextStep` block as the card and opens its row from the link; node test
      `tests/overview-next-step-card.spec.mjs`.
- [x] 1.4 Mijn Conduction's "Volgende stap" block took the display; since main drew it with the `nlOwnMaintenance` widget (#4852), the site keeps only that widget and `nextStep` stays a generic display for any portal.
- [ ] 1.5 Signed-in render at 1440 and 390 next to the board PNG (needs a seeded stack with
      stackiq `clientMaintenance`).
      (31 Dec 2026, local stack: the hexagon badge, the eyebrow "Volgende stap" and the card stand as the board draws them; without stackiq the card reads "Geen onderhoud gepland", so the planned-work title and link are not checked yet.)
- [ ] 1.6 Archive.
