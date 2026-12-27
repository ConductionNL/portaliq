# You choose light, dark or your device's scheme

Board conduction/PtAccount draws a "Weergave" choice in the "Taal en weergave" card: "Volg mijn apparaat", "Licht" and "Donker", with the line "Licht, donker of volg je apparaat.". Board conduction/PtAccountDark draws the same portal dark. The portal has no dark mode yet: `src/site` has no colour-scheme handling at all.

This change adds three things:

- The choice is stored per person on their own portal account (`portalAccount.displayScheme`: `device`, `light` or `dark`, default `device`), so it holds on every device they sign in on. Only the bearer reads and writes their own choice.
- The Taal en weergave card offers the Weergave choice in nl, en, fr and de.
- The page applies the dark tokens: a `data-theme` attribute on the root for Licht or Donker, and `prefers-color-scheme: dark` for Volg mijn apparaat.

The dark tokens come from the dark variant of the site's thematiq set, decided in refinement. If the set mijn-conduction uses has no dark variant yet, it is added in thematiq, never as portal-local colours.

Story: ConductionNL/portaliq#5544, split out of #5229. ADRs followed: ADR-109 (the public portal runs the shared manifest runtime), ADR-017 (component composition), ADR-010 (NL Design System theming).
