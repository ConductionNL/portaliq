# One phone menu for mijn.conduction.nl

On a phone, the signed-in header of mijn.conduction.nl has two buttons. "Menu" opens the five nav items, without the items under Tickets. The account button opens Account, Team and Uitloggen, without the person's email address. Board conduction/PtChromePhone draws one menu instead, in this order:

1. The nav: Overzicht, Tickets with its items listed under it (Mijn tickets with its count, Ticket aanmaken, App of omgeving aanvragen), Documenten, Berichten, Omgeving.
2. The person: initials, name and email address.
3. "Organisatie" with the person's organisations, the active one checked, when they read for more than one.
4. Account, Team, Uitloggen.

Changing the shared phone header would break Zuiddrecht and the other portals that draw MobileHome with two buttons. So this is opt-in per portal, as `headerTools.compactMenu` was: `headerTools.phoneMenuHoldsAccount: true`. With it, on a screen narrower than 768px, the menu lists each nav menu's items under its title. The account part follows, built from the same entries as the account menu. The separate account button is hidden at that width. Wider screens are unchanged, and a portal without the flag keeps both buttons. mijn-conduction turns it on.

Every line comes from data the header already has: the nav menus and their items, the session's person and organisations, and the account menu's entries. The email address is the session's. When the session carries none, the line is left out. Nothing is made up.

Story: ConductionNL/portaliq#5223 (the 390px half of scenario "Phone width", board PtChromePhone). Content stays configuration in `lib/Settings/sites/mijn-conduction.json` over the generic header (ADR-109, ADR-017). The portal schema and the register get a minor version bump past main's at merge time.
