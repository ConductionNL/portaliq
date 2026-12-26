## 1. Wording

- [x] 1.1 Both client portals word the overview with "je" through `portal.texts` (the generic
      strings say "u"; the Conduction voice is "je").

## 2. Declared overview

- [x] 2.1 `PortalOverview` projector in PHP (allowed block types, app, collection, labels per
      language), projected by `PortalShell` as `overview`; PHPUnit tests.
- [x] 2.2 `home.js`: `declaredOverviewOf(portal, contributions)` resolves each block to its
      contribution; node tests.
- [x] 2.3 `MijnHome.vue` renders the declared overview when present.

## 3. Figures block

- [x] 3.1 `figures.js`: the value of a figure from a collection count, a filtered count or a
      field; the empty value when the source is absent or fails; node tests.
- [x] 3.2 `FiguresBlock.vue`, display `overEdge`, Den Haag CSS, tokens only.

## 4. Greeting band

- [x] 4.1 Time-of-day greeting with the portal's eyebrow, line and actions in the band. Built: `greeting.js` salutation by the hour, `GreetingBlock.vue` eyebrow, last-sign-in line and band (tests/greeting-salutation-and-last-login, greeting-eyebrow, greeting-band .spec.mjs), `greetingActions` in the band (tests/Unit/Service/Cms/PortalShellTest.php).

## 5. The two portals

- [x] 5.1 mijn-conduction: band, four figures (uptime, tickets, invoices, next update),
      Je omgeving, next step, open tickets, messages (boards PtHome, PtHomeMkb).
- [x] 5.2 mijn-commonground: band, five figures (availability, users, storage, apps, tickets),
      health tiles, open tickets, next update (board PtStart).
- [x] 5.4 A `collection` block with `display: tiles` draws its rows as status tiles: `PortalOverview`
      keeps the block's `rows`, `CollectionTable` lays the list out as a grid (the render of 18 Dec
      showed the health block as a raw table).
- [x] 5.5 A `collection` block may keep only the rows it names (`where: {field, in}`); both client
      portals' "Open tickets" keep the open statuses (the render of 18 Dec listed a resolved one).
- [x] 5.6 mijn-commonground's Gebruikers and Apps figures read the environment (`usersActive30d`,
      the length of `apps`); a list field of a figure's first row reads as its length (the render of
      18 Dec showed "Nog niet bekend").
- [x] 5.7 mijn-commonground's Opslag figure reads `storageUsedBytes`; a field figure with
      `format: bytes` writes its number as kB, MB, GB or TB ("1,84 TB").
- [x] 5.8 A `widget` block mounts a public live site widget on the overview; mijn-commonground
      places nlOwnUsage as "Opslag en gebruikers" (board commonground/PtStart).
- [ ] 5.3 Render both in the conduction demo and compare with the boards.
