## Why

Conduction and commonground.nu run Nextcloud environments for their clients, and both client
portals (mijn.conduction.nl, mijn.commonground.nu) open on the state of that environment: does it
work, which apps and versions run, when is the next update, how full is it, when was the last
back-up. The boards draw this on the overview and on an environment page. Portaliq has no
capability that reads or shows an environment today, and no app in the fleet holds this data.

## What Changes

- New capability `client-environment-status`: a signed-in client sees the environment of the
  organisation they act for. The facts (address, Nextcloud version, package, location), the health
  checks, availability over a period, the apps with installed and available version, storage and
  licences in use against the contract, the planned maintenance window, back-ups and recent changes.
- The client can agree to a planned update or ask to move it, and asks for a restore or a settings
  change. Each of those becomes a ticket, so it reuses the support flow (`client-support-contract`).
- A block whose data source does not answer says so. It never shows a guessed or cached-as-live value.
- A self-hosted client (no environment run by the operator) sees only the apps and their versions
  against the app store, with the plain line that they update themselves.
- The overview tiles of both portals are specified here, each tile reading from the capability that
  owns its number.

## Boards

conduction/PtHome, conduction/PtHomeMkb, conduction/PtEnvironment, commonground/PtStart,
commonground/PtEnvironment (design-system `screens-src/`, main at ed177448).

## Impact

- Portaliq: new signed-in page type and blocks, reading through a contribution. No feature code in
  this change: it is the spec the build follows.
- Data: stackiq owns the environment inventory, health, availability, back-up and maintenance
  data (Ruben, 12 Dec 2026; stackiq `environment-status-feed`). See design.md for the collections
  and the questions still open (Q2, Q4, Q5).
- Depends on `client-support-contract` for the tickets an action opens.
