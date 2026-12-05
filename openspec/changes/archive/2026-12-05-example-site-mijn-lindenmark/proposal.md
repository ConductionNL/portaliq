# Proposal: example-site-mijn-lindenmark

## Why

Only PortalIQ portals with designed boards on /screens stay in the workspace demos (PORTAL SCOPE,
4 Dec 2026): Mijn KVK, MijnOverheid (voorbeeld), Mijn Zuidwaard and La Frankendesk's. The first
three ship as example sites; La Frankendesk's has twelve boards (design-system
screens-src/frankendesk, PtHeader to PtMyData) and no site. The boards draw Mijn Lindenmark, the
portal of the fictitious Ministerie van Burgerzaken en Binnenland of the Republic of Lindenmark.

## What changes

- A new example site `lib/Settings/sites/mijn-lindenmark.json`, installed with
  `occ portaliq:example-site:install mijn-lindenmark`:
  - the portal `mijn-lindenmark` ("Mijn Lindenmark", theme `frankendesk`, the instance's default
    organisation, the v1 emblem as logo), open to visitors, with the European digital identity
    and the account at the ministry as its ways in (board PtStart), nl and en;
  - the start page `/` after PtStart: "Wat heeft u nodig?" with the service search and the often
    searched services, the sign-in card, the six most used services as cards with cost, time to
    fill in and turnaround, "Uw rechten online" and "Liever een mens?";
  - a page per service, an "Alle diensten" page by subject, and the information pages of the
    footer after PtFooter (Over het portaal, Hulp, Taal), in nl and en.
- A link in a link list may carry `facts`: short lines under its description, such as a
  service's cost and duration (generic, `nlLinkList`).
- The sign-in card may stand beside the hero's text (`aside`), with the ways in the host gives
  the same card on the page (generic, `hero`).
- A portal may set the theme layer's own knobs, the `--thematiq-*` token family, such as the
  hero band's colour (generic, `PortalTokenCss`). The site uses it for the board's white hero
  on the frankendesk set, whose hero band is violet.

## Follow-ups (not in this change)

- The signed-in pages (PtOverview, PtCase, PtMessages, PtDocuments, PtMyData) and an example
  resident, Noor Lindqvist, in an example set.
- The service catalogue as data (PtCatalogue, PtService) and the intake form (PtForm, PtCheck).
- The ministry's name under the portal name in the header, and French and German (PtHeader).
