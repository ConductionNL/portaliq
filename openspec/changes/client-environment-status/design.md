## Context

Portaliq owns no data of its own about a client's environment. It renders what a contributing app
declares (`portal-contribution-contract`), scoped to the organisation the signed-in person acts for
(`portal-tenancy`, `portal-identity-and-the-organisations-cases` REQ-PIOC-008). This change follows
that rule: every block below names the app that owns the data and the API Portaliq reads.

## Who owns what

| Block (board) | Data | Owner | API Portaliq reads | Exists today |
| --- | --- | --- | --- | --- |
| Environment facts (conduction/PtEnvironment, commonground/PtEnvironment) | address, test address, Nextcloud version, package, location, client since | platform environment inventory | contribution collection `clientEnvironments` | **no** (Q1) |
| Health checks (commonground/PtStart) | per service: state, short text, last check | platform monitoring | contribution collection `clientEnvironmentChecks` | **no** (Q2) |
| Availability (conduction/PtEnvironment, PtHome tile) | uptime % per period, day states, incidents | platform monitoring | same collection, a period summary | **no** (Q2) |
| Apps and versions (conduction/PtEnvironment, PtHomeMkb, commonground/PtEnvironment) | installed app, installed version, state | platform inventory | `clientEnvironments` row, `apps` list | **no** (Q1) |
| Latest available version | newest release per app and Nextcloud version | Nextcloud app store | `https://apps.nextcloud.com/api/v1/apps.json` (public), cached | yes |
| Apps in the package, on or off (commonground/PtEnvironment) | which apps a package offers | the plan catalogue | see `client-plan-order` | **no** (Q1 of that change) |
| Storage and licences in use (conduction/PtEnvironment, commonground/PtStart) | used | platform inventory | `clientEnvironments` row | **no** (Q1) |
| Storage and licences contracted | contracted | shillinq subscription of the client | `shillinq:subscriptions` | yes, fields to verify (Q4) |
| Maintenance window (PtHome, PtEnvironment, commonground/PtStart, PtEnvironment Updates) | date, time, what changes, downtime, runbook | operator's maintenance plan | contribution collection `clientMaintenance` | **no** (Q3) |
| Back-ups (conduction/PtEnvironment, commonground/PtEnvironment) | schedule, retention, location, last runs, last restore test | platform back-up service | `clientEnvironments` row | **no** (Q2) |
| Recent changes (conduction/PtEnvironment) | label, date, tone | platform change log | `clientMaintenance` history | **no** (Q3) |
| Domain and sign-in (commonground/PtEnvironment) | custom domain, certificate end, identity provider, group sync, second-step rule | platform tenant settings | `clientEnvironments` row | **no** (Q1) |
| Agree, move, restore, change settings | a ticket | pipelinq | `pipelinq:clientRequests` create action | yes |

The collection names in this table are proposals for the contributing app. They are not Portaliq
schemas: Portaliq stays a thin client.

## Decisions

- **Actions become tickets.** Agreeing to an update, moving it, restoring a file and changing the
  domain or sign-in settings all open or answer a ticket in pipelinq. The portal does not write to
  the platform directly. That keeps one audit trail, one queue for the operator, and makes the
  feature work before any platform write API exists.
- **Honest absence.** A block whose source does not answer shows "not available right now" and the
  time of the last good read, if any. It never shows example numbers.
- **One page type, two portals.** Both portals render the same blocks. What differs is labels,
  order and which blocks a site turns on (site configuration, not code).

## Open questions

- **Q1. Who owns the environment inventory?** No fleet app records a client's environment (address,
  versions, apps, storage, users, domain, sign-in). Candidates: the Argo platform
  (platform.commonground.nu, Nextcloud-base) exposing it, stackiq (it models installations of
  software per organisation), or a new small register. Each answer changes which app contributes
  `clientEnvironments`. Nothing is built on these blocks until this is decided.
- **Q2. Where do health, availability and back-up results come from?** The boards show uptime to two
  decimals, per-service checks and back-up runs. That needs a monitoring source the portal can read
  per client. None is known. For the AIO instance at cloud.conduction.nl there is no per-client
  monitoring at all.
- **Q3. Who plans maintenance?** The upgrade of 18 December is a plan with a runbook, a date, the apps
  that go along and a downtime. Candidates: planninq (planning) or a pipelinq record per client.
- **Q4. Does the shillinq subscription carry contracted licences and storage?** The tiles compare in
  use against contracted ("212 van 250 licenties", "1,84 van 2 TB"). To verify against shillinq's
  subscription schema.
- **Q5. Self-hosted clients.** conduction/PtHomeMkb shows a client that hosts Nextcloud itself. Its
  installed versions can only come from the client's own instance. Does it report them (a push from
  the client's Nextcloud), or does the portal show only the newest versions and the release notes?
