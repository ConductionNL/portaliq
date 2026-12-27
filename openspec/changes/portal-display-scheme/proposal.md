# You choose light, dark or your device's scheme

Board conduction/PtAccount draws a "Weergave" choice in the "Taal en weergave" card: "Volg mijn apparaat", "Licht" and "Donker", with the line "Licht, donker of volg je apparaat.". Board conduction/PtAccountDark draws the same portal dark. The portal has no dark mode yet: `src/site` has no colour-scheme handling at all.

This change adds three things:

- The choice is stored per person on their own portal account (`portalAccount.displayScheme`: `device`, `light` or `dark`, default `device`), so it holds on every device they sign in on. Only the bearer reads and writes their own choice.
- The Taal en weergave card offers the Weergave choice in nl, en, fr and de.
- The page applies the choice the way Nextcloud and thematiq's dark sets expect: `data-theme-light` or `data-theme-dark` on the body for Licht or Donker, neither for Volg mijn apparaat, where the set's `prefers-color-scheme` rule follows the device.

The dark tokens come from the dark variant of the site's thematiq set, decided in refinement. mijn-conduction uses `conduction-new`, whose hand-designed dark variant (`css/tokens/dark/conduction-new.css`) already keys on those body attributes, so no portal-local colours and no thematiq change are needed.

Story: ConductionNL/portaliq#5544, split out of #5229. ADRs followed: ADR-109 (the public portal runs the shared manifest runtime), ADR-017 (component composition), ADR-010 (NL Design System theming).
