# The phone menu as an icon on the logo row

On a phone the designed header lays its tools out in a grid: the logo and the person on the first row, then a Menu bar with a top border across the width (board zuiddrecht/MobileHome). Board conduction/PtHomePhone draws something else for mijn.conduction.nl: one 64px row with the emblem, the name, the language button, the bell and an icon-only menu button at its end.

Changing the shared phone rule would break Zuiddrecht and the other portals that draw MobileHome, so this is an opt-in per portal: `headerTools.compactMenu: true`. With it, HeaderTools carries the class `pq-header-tools--compact-menu`, and a rule scoped to that class puts the menu button on the logo row as a 44px icon. The word "Menu" stays the button's accessible name. Wider screens are unchanged, and every portal without the flag keeps its Menu bar. mijn-conduction turns it on.

Story: ConductionNL/portaliq#5223. Content stays configuration in `lib/Settings/sites/mijn-conduction.json` over the generic header (ADR-109, ADR-017). The portal schema moves to 0.154.0 and the register to 0.273.0.
