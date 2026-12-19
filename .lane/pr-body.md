Specs and site configuration for the two client portals on cloud.conduction.nl: mijn.conduction.nl (theme `conduction-new`) and mijn.commonground.nu (theme `commonground`). No feature code.

## What is in it

- Four openspec changes, one per capability the boards draw and Portaliq lacks. Each scenario names its board. Each design.md says which app owns the data and which API Portaliq reads, and lists the open questions:
  - `client-environment-status`: environment facts, health, availability, apps and versions, storage and licences, maintenance window, back-ups, changes, domain and sign-in, the overview tiles.
  - `client-organisation-users`: the portal team (roles, seats, invitations) and the users and groups of the client's environment.
  - `client-plan-order`: packages and calculator, asking for an environment, ordering more, the approval limit, quotes, asking for an app.
  - `client-support-contract`: tickets with priority and the service-level clock, service levels this month, contract, documents, invoices, support hour budget, contact person.
- Site definitions `mijn-conduction` and `mijn-commonground` in `lib/Settings/sites/`: start and sign-in page (NL and EN), footer, menus, and the signed-in menu over what is built today (pipelinq `clientRequests` and `clientContracts`, shillinq `salesInvoices`, the inbox). commonground names no operator; its mark is "powered by Conduction".
- `docs/operations/two-client-portals-on-one-instance.md`: hosts, TXT verification, trusted domains, the per-host session, and the AIO reverse proxy (marked to verify).
- `tests/example-site.spec.mjs`: the title-case check knows `Conduction` and `DAWO` as names.

## Verified

- `openspec validate --changes --strict`: 4 of 4 valid.
- `node --test tests/example-site.spec.mjs`: 58 pass, 0 fail (46 before, the new sites add 12).
- `eslint tests/example-site.spec.mjs`: clean.
- No PHP changed, so `composer check:strict` did not run.

## Not verified

- No install on a live instance: the menu items `pipelinq:clientRequests`, `pipelinq:clientContracts` and `shillinq:salesInvoices` are taken from those apps' providers on main.
- The AIO reverse proxy section is a to-verify on the box.

This PR was prepared with AI assistance (Claude Code) and needs review by a human before merge.

🤖 Generated with [Claude Code](https://claude.com/claude-code)
