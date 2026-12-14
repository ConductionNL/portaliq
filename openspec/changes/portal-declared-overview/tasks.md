## 1. Wording

- [x] 1.1 Both client portals word the overview with "je" through `portal.texts` (the generic
      strings say "u"; the Conduction voice is "je").

## 2. Declared overview

- [ ] 2.1 `PortalOverview` projector in PHP (allowed block types, app, collection, labels per
      language), projected by `PortalShell` as `overview`; PHPUnit tests.
- [x] 2.2 `home.js`: `declaredOverviewOf(portal, contributions)` resolves each block to its
      contribution; node tests.
- [ ] 2.3 `MijnHome.vue` renders the declared overview when present.

## 3. Figures block

- [x] 3.1 `figures.js`: the value of a figure from a collection count, a filtered count or a
      field; the empty value when the source is absent or fails; node tests.
- [ ] 3.2 `FiguresBlock.vue`, display `overEdge`, Den Haag CSS, tokens only.

## 4. Greeting band

- [ ] 4.1 Time-of-day greeting with the portal's eyebrow, line and actions in the band.

## 5. The two portals

- [ ] 5.1 mijn-conduction: band, four figures (uptime, tickets, invoices, next update),
      Je omgeving, next step, open tickets, messages (boards PtHome, PtHomeMkb).
- [ ] 5.2 mijn-commonground: band, five figures (availability, users, storage, apps, tickets),
      health tiles, open tickets, next update (board PtStart).
- [ ] 5.3 Render both in the conduction demo and compare with the boards.
