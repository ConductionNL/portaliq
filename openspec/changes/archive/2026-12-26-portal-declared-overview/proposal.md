## Why

The client portals Mijn Conduction and Mijn commonground.nu open, after sign-in, on portaliq's
generic overview: "Welkom, Fatima", "Wat je nog moet doen", "Nieuwe berichten". The boards
conduction/PtHome, conduction/PtHomeMkb and commonground/PtStart draw a dashboard instead: a
greeting band with the client's name and organisation, a row of key figures over the band's
edge, the environment with its apps and versions, the next step, open tickets, messages and
(commonground) health tiles.

No contributing app (pipelinq, stackiq, shillinq) marks a page `home: true` for a client
portal, and none should: which figures a portal shows is the portal's choice, not the app's.
Configuration cannot express the board today, because the overview is composed only from
contributed home pages.

## What Changes

- A portal may declare its own overview (`portal.overview`) in its site definition: an ordered
  list of blocks, each naming the app and collection it reads. `/mijn` renders that list instead
  of the generic composition when it is present. Without it nothing changes.
- New generic block `figures`: a row of key figures, each a label, a value read from a
  collection (a count, optionally filtered, or one field of the first row), a state and a note.
  A figure whose source is absent or fails shows the portal's calm empty value (`empty`, such as
  "Nog niet bekend"), never an error and never a zero it cannot vouch for. Display `overEdge`
  draws the row over the lower edge of the greeting band (boards PtHome, PtStart).
- The greeting band takes the portal's eyebrow line (`{organisationName} · klant sinds
  {clientSince}`), a summary line and actions, reusing `greetingLine`, `greetingOrganisation`
  and `greetingActions`, with a time-of-day greeting.
- The existing blocks (collection, inbox, tasks, detail) stand in the declared overview as they
  do on a contribution page, so the tickets table (pipelinq `clientRequests`), the environment
  (stackiq `clientEnvironments`) and invoices (shillinq `salesInvoices`) need no new code.
- Both client portals declare their overview after the boards; their overview wording uses "je".

## Impact

- `src/site/components/mijn/MijnHome.vue`, `home.js` (choose the declared overview), a new
  `FiguresBlock.vue` with a plain `figures.js` the node tests run.
- `lib/Service/Cms/PortalShell.php` projects `overview` (a new `PortalOverview` projector with
  unit tests, like `PortalBlockLayout`).
- `lib/Settings/sites/mijn-conduction.json`, `mijn-commonground.json`.
- No change to the contribution contract; apps stay generic.
