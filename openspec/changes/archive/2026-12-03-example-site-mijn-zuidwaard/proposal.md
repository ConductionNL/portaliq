# Proposal: example-site-mijn-zuidwaard

## Why

workspace-demo has a fifth setup, `business` (WORKSPACE-TYPES, 2 Dec 2026): Zuidwaard
Installatietechniek, a fictitious installer of heat pumps and solar panels in the Zuiddrecht
region. Every setup shows a client-facing PortalIQ portal so its README can show a live screenshot
of it; the business setup has none yet. The boards zuidwaard/PtHeader, PtStart, PtFooter,
PtOverview and PtProject (design-system #1328, #1330) draw it: Mijn Zuidwaard, where the client
Wilma Brands follows her heat pump installation.

## What changes

- A new example site `lib/Settings/sites/mijn-zuidwaard.json`, installed with
  `occ portaliq:example-site:install mijn-zuidwaard` like `zuiddrecht` and `mijnoverheid-voorbeeld`:
  - the portal `mijn-zuidwaard` ("Mijn Zuidwaard", organisation `zuidwaard`, theme `zuidwaard`),
    open to visitors, a resident menu (Overzicht, Berichten, Mijn gegevens) and a footer after
    PtFooter: the contact lines, the call to action and the example statement;
  - the main menu after PtHeader (Warmtepompen, Zonnepanelen, Onderhoud en storing, Over ons,
    Contact, Offerte aanvragen) and two footer columns (Snel naar, Over deze website);
  - the start page `/` after PtStart: the name and its promise, the sign-in card with its demo
    note, the six "zonder in te loggen" blocks and the out-of-hours fault service;
  - the 16 pages the menus and the start page link to.
- portaliq's fragment of the zuidwaard example set (`lib/Settings/example-sets/zuidwaard.json`):
  Wilma Brands' portal account, her one-click card and the `nextcloud` way in as a change on the
  installed portal. Her account id comes from OpenRegister's zuidwaard cast (openregister, main).
- No code: configuration of the existing site renderer and widgets.

## How the demo uses it

`occ app:enable portaliq`, `occ portaliq:example-site:install mijn-zuidwaard`, then
`occ openregister:example-set:install zuidwaard` (portaliq's fragment joins), and
`occ config:app:set portaliq example_resident_demo_login --value=yes`. The site answers at
`/index.php/apps/portaliq/site?portal=mijn-zuidwaard`.

## Follow-ups (not in this change)

- The signed-in overview and project page of PtOverview and PtProject (project steps,
  appointments, invoices, documents, installations) need portal contributions from planninq and
  shillinq for a client; portaliq shows its own overview until then.
- The e-mail link, DigiD and eHerkenning buttons of the board's sign-in card: the demo signs in
  with the example-client card only.
- "Je afspraak of storing volgen zonder in te loggen" (job number and postcode) needs a public
  lookup in planninq.
- English pages: the installer keys a page by its route, so a second locale of the same route
  cannot ship yet.
