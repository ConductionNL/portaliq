## Tasks

- [x] 1. Decide where the dark tokens come from: the dark variant of the site's thematiq set, applied as `data-theme-light` or `data-theme-dark` on the body (Licht, Donker), neither for Volg mijn apparaat (the set's `prefers-color-scheme` rule); `conduction-new` already has its dark variant.
- [x] 2. Store and read the person's display preference: `portalAccount.displayScheme`, `OwnDisplayScheme`, and the bearer-only `GET`/`PUT /portal/api/identity/display-scheme`.
- [x] 3. The Weergave choice in the Taal en weergave card, in nl, en, fr and de (`nlLanguageNav` `showScheme`, on in mijn-conduction), and the stored scheme applied on every page once signed in.
- [ ] 4. Render light and dark at 1440 and 390 px and compare with PtAccount and PtAccountDark.
