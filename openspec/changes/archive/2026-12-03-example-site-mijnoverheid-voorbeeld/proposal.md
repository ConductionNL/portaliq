# Proposal: example-site-mijnoverheid-voorbeeld

## Why

workspace-demo becomes four setups (WORKSPACE-TYPES, 2 Dec 2026). Each shows a client-facing
PortalIQ portal, so its README can show a live screenshot of it. The `ministry` setup (Ministerie
van Voorbeeldzaken, house style `rijkshuisstijl`) has no portal yet. The boards
rijkshuisstijl/PtStart, PtHeader, PtOverview, PtCase, PtForm and PtFooter (design-system #1320)
draw it: an example modelled on mijn.overheid.nl, marked as an example on every page.

## What changes

- A new example site `lib/Settings/sites/mijnoverheid-voorbeeld.json`, installed with
  `occ portaliq:example-site:install mijnoverheid-voorbeeld` like `zuiddrecht` and `mijn-kvk`:
  - the portal `mijnoverheid-voorbeeld` ("MijnOverheid (voorbeeld)", organisation
    `voorbeeldzaken`, theme `rijkshuisstijl`), open to visitors and signed in with DigiD (the
    demo's example-resident cards), a resident menu after PtHeader (Overzicht, Berichtenbox,
    Lopende zaken, Uw gegevens, Instellingen), and a footer after PtFooter: four link columns
    and the example statement;
  - the start page `/` after PtStart: the notice, the name, two promises, the DigiD sign-in card
    with its demo note, the three columns (Berichtenbox, Lopende zaken, Uw gegevens), the
    connected organisations and contact;
  - the pages the start page and footer link to: aangesloten organisaties, contact, veelgestelde
    vragen, over deze site, privacyverklaring, toegankelijkheid.
- No code: configuration of the existing site renderer and widgets.

## How the demo uses it

`occ app:enable portaliq`, `occ portaliq:example-site:install mijnoverheid-voorbeeld`; the site
answers at `/index.php/apps/portaliq/site?portal=mijnoverheid-voorbeeld`.

## Follow-ups (not in this change)

- The signed-in overview, case page and Woo form of PtOverview, PtCase and PtForm need the
  ministry example set (lane demo-ministry): the resident Esther van Dam with a portaliq
  `exampleResident` entry on this portal, and her dossiq cases (Woo-verzoek MVZ-2026-1187).
- English pages: the installer keys a page by its route, so a second locale of the same route
  cannot ship yet.
