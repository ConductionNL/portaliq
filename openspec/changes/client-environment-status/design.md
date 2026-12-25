## Context

Portaliq owns no data of its own about a client's environment. It renders what a contributing app
declares (`portal-contribution-contract`), scoped to the organisation the signed-in person acts for
(`portal-tenancy`, `portal-identity-and-the-organisations-cases` REQ-PIOC-008). This change follows
that rule: every block below names the app that owns the data and the API Portaliq reads.

## Who owns what

Stackiq owns a client's environment data (Ruben, 12 Dec 2026; stackiq changes
`client-environment-installation`, `environment-health-and-backups`,
`environment-maintenance-windows`, `environment-status-feed`). Integriq feeds it from the Argo
platform, from operator-run instances (cloud.conduction.nl on AIO) and from self-hosted clients.
Every stackiq collection below is declared for the `client` audience with `scopeClaim`
`pipelinq.clientId` on the field `client`, so it serves both portals from one client list.

| Block (board) | Data | Owner | API Portaliq reads | Exists today |
| --- | --- | --- | --- | --- |
| Environment facts (conduction/PtEnvironment, commonground/PtEnvironment) | address, test address, Nextcloud version, package, location, client since | stackiq `environment` | `stackiq:clientEnvironments` | specified (stackiq REQ-CEI-001, REQ-ESF-005) |
| Health checks (commonground/PtStart) | per service: state, short text, last check | stackiq `environmentCheck` | `stackiq:clientEnvironmentChecks` | specified (REQ-EHB-001, 002) |
| Availability (conduction/PtEnvironment, PtHome tile) | uptime % per day and period, incidents | stackiq `availabilityDay` | `stackiq:clientEnvironmentAvailability` | specified (REQ-EHB-003) |
| Apps and versions (conduction/PtEnvironment, PtHomeMkb, commonground/PtEnvironment) | installed app, installed version, enabled | stackiq `environment.apps` | `stackiq:clientEnvironments` row | specified (REQ-CEI-002) |
| Latest available version | newest release per app and Nextcloud version | Nextcloud app store | `https://apps.nextcloud.com/api/v1/apps.json` (public), cached | yes |
| Apps in the package, on or off (commonground/PtEnvironment) | which apps a package offers | the plan catalogue | see `client-plan-order` | **no** (Q1 of that change) |
| Storage and licences in use (conduction/PtEnvironment, commonground/PtStart) | used | stackiq `environment` | `stackiq:clientEnvironments` row | specified (REQ-CEI-004) |
| Storage and licences contracted | contracted | shillinq subscription of the client | `shillinq:subscriptions` | yes, fields to verify (Q4) |
| Maintenance window (PtHome, PtEnvironment, commonground/PtStart, PtEnvironment Updates) | date, time, what changes, downtime, runbook, agreement | stackiq `maintenanceWindow` with an environment | `stackiq:clientMaintenance` | specified (stackiq REQ-MSR-005 to 008) |
| Back-ups (conduction/PtEnvironment, commonground/PtEnvironment) | schedule, retention, location, last runs, last restore test | stackiq: policy on `environment`, runs in `backupRun` | `stackiq:clientEnvironments` row and `stackiq:clientEnvironmentBackups` | specified (REQ-EHB-005) |
| Recent changes (conduction/PtEnvironment) | label, date, tone | stackiq `environmentEvent` | `stackiq:clientEnvironmentEvents` | specified (REQ-CEI-003, REQ-EHB-004, REQ-MSR-008) |
| Domain and sign-in (commonground/PtEnvironment) | custom domain, certificate end, identity provider, group sync, second-step rule | stackiq `environment` | `stackiq:clientEnvironments` row | specified (REQ-CEI-004) |
| Agree, move, restore, change settings | a ticket | pipelinq | `pipelinq:clientRequests` create action | yes |

Every stackiq row carries a freshness stamp and reads as stale past its limit (stackiq
REQ-ESF-003). Portaliq shows a stale row as "not available right now" with its time (REQ-CES-011).
The `hostingParty` field is in the projection for mijn.conduction.nl; the `mijn-commonground` site
does not render it, because commonground.nu surfaces never name an operator or hosting partner.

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

- **Q1. Who owns the environment inventory?** Closed 12 Dec 2026: stackiq installations, fed by
  integriq (see "Who owns what").
- **Q2. Where do health, availability and back-up results come from?** Partly closed: stackiq
  stores them; integriq reads the Argo platform and probes `status.php` and the certificate of each
  instance. Still open in stackiq `environment-status-feed`: the platform API shape (stackiq Q4)
  and back-up status on Nextcloud AIO (stackiq Q11). Until then those services read "unknown" and
  the portal says so.
- **Q3. Who plans maintenance?** Closed 12 Dec 2026: stackiq, on `maintenanceWindow` per
  environment. Agreeing or moving stays a pipelinq ticket; stackiq records it on the window.
- **Q4. Does the shillinq subscription carry contracted licences and storage?** The tiles compare in
  use against contracted ("212 van 250 licenties", "1,84 van 2 TB"). To verify against shillinq's
  subscription schema.
- **Q5. Self-hosted clients.** Partly closed: stackiq accepts a version report from the client's
  instance with a per-environment token (stackiq REQ-ESF-004) and otherwise knows only the public
  `status.php` version. What sends the report on the client's side is open (stackiq Q5).
