## Tasks

- [x] 1. Decide where the dark tokens come from: the dark variant of the site's thematiq set, applied by a `data-theme` attribute on the root (Licht, Donker) or `prefers-color-scheme: dark` (Volg mijn apparaat).
- [x] 2. Store and read the person's display preference: `portalAccount.displayScheme`, `OwnDisplayScheme`, and the bearer-only `GET`/`PUT /portal/api/identity/display-scheme`.
- [ ] 3. The Weergave choice in the Taal en weergave card, in nl, en, fr and de (strings and `src/site/displayScheme.js` done; the card itself is next).
- [ ] 4. Render light and dark at 1440 and 390 px and compare with PtAccount and PtAccountDark.
