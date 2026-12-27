## Context

Two lists that look alike on the boards but have different owners. The portal team are portal
accounts: Portaliq owns them. The environment users are Nextcloud users of the client's own
environment, often synchronised from the client's identity provider (Entra ID on the boards):
the environment owns them.

## Who owns what

| Block (board) | Data | Owner | API Portaliq reads or writes | Exists today |
| --- | --- | --- | --- | --- |
| Team list, roles, seats (conduction/PtTeam) | portal accounts of the organisation, role, last active | portaliq | own `portalAccount` objects through OpenRegister, scoped to the organisation | accounts yes; a client-side role and a seat limit **no** (Q3) |
| Invite a colleague (conduction/PtTeam) | invitation | portaliq | existing invitation action of `portal-account-administration`, now also allowed to the client administrator | yes, staff side only |
| Own details, phone for P1 (conduction/PtTeam) | name, job, e-mail, phone | name and e-mail: the organisation's account; phone: pipelinq contact person | `pipelinq` contact person of the client | partly (Q4) |
| Second step (conduction/PtTeam) | second factor on or off | portaliq session and account | existing portal second step | to verify (Q5) |
| Sign in through the organisation (conduction/PtTeam, PtSignIn) | link to the client's identity provider | portaliq per-organisation OIDC broker | `supplier-portal` "Per-organisation OIDC broker configuration" | to verify for a client organisation inside the operator's portal (Q2) |
| Notifications (conduction/PtTeam) | preferences | portaliq | `portal-notifications-and-preferences` | yes |
| Users and groups of the environment (commonground/PtUsers) | user, e-mail, department, role, storage, last active, status, licence, groups | the client's environment | Nextcloud OCS Provisioning API of that environment (`/ocs/v2.php/cloud/users`, `/cloud/groups`), reached through the platform | **no** path (Q1) |
| Licences in use against contracted (commonground/PtUsers, PtStart) | count | environment and shillinq subscription | as in `client-environment-status` REQ-CES-006 | partly |
| Guest invitation (commonground/PtUsers) | guest account with a second step | the client's environment | Nextcloud Guests app on that environment, through the platform | **no** path (Q1) |

## Decisions

- **The administrator role is the gate.** Only a person with the client administrator role on the
  portal may invite, change roles, withdraw access or touch environment users. The check runs on
  the server before the write, never only in the page.
- **Fields synchronised from the identity provider are read-only.** The board says so: name, e-mail
  and department change at the source. The portal changes licence, role in the environment, storage
  limit and groups that are not synchronised.
- **Revoking a licence keeps the files.** The board says so, and it is the safer default.

## Open questions

- **Q1. How does the portal reach a client's environment?** (decided, see below) Reading and writing users needs a
  service account on each client environment, or a platform API that brokers it. Neither exists.
  For the commonground.nu tenants on the Argo platform, the platform is the natural owner. For
  cloud.conduction.nl (AIO), there is no tenant per client at all.

  Coordinator decision (16 Dec 2026): until Q1 is decided, no card reads environment users; the
  Gebruikers en groepen page keeps saying so and sends the client to a ticket.
  Listing an organisation's users to an external portal widens data exposure, so the build of
  REQ-COU-007 to REQ-COU-010 also needs an explicit consent or visibility field per environment
  before any card reads users.

  **Decided (Ruben, 26 Dec 2026, hydra#895): the platform API broker (Argo), with a consent setting
  per environment.** The portal never holds a service account on a client environment. It calls
  one broker, whose base URL and credential are admin settings of the portal
  (`environmentUsersBrokerUrl`, `environmentUsersBrokerToken`, the token stored sensitive); the
  broker relays the Nextcloud OCS Provisioning and Guests calls of the environment it names
  (`GET {broker}/environments/{environment}/users`, optionally `?group=`). Writes are JSON posts below the same path: `POST .../users/{id}/licence` with `{"licensed": false, "keepFiles": true}` to revoke a licence and keep the files, and `POST .../guests` with `{"email", "displayName", "secondFactor": true}` to invite a guest; only a 2xx answer counts as done. The broker endpoint
  belongs to the platform; the portal side is built against that contract and tested with a fake.
  Before any user call the portal reads the environment's consent, the app setting
  `environmentUsersConsent.<environment>`: off by default, set by operator staff. Without consent no
  request reaches the broker and the page keeps sending the client to a ticket (REQ-COU-012). A
  broker or environment that does not answer within the timeout
  (`environmentUsersBrokerTimeout`, seconds, default 10) is the "cannot be read" state of
  REQ-COU-010, never an empty list.

- **Q2. Sign in through the client's organisation.** PtSignIn on both portals offers "Log in met je
  organisatie". The broker configuration in `supplier-portal` is per organisation of the portal.
  Here the portal belongs to the operator and each client brings its own identity provider. Does
  one portal pick the broker by the e-mail domain the person types?
- **Q3. Roles and seats.** PtTeam shows roles (administrator and others), "Mag" per role and "6 van
  10 plekken". Which roles, and where is the seat limit set: on the client's subscription in
  shillinq, or on the portal account set?
- **Q4. The phone for a P1 outside office hours.** Is that the pipelinq contact person of the client,
  so the operator's support sees it too?
- **Q5. Second step.** Both sign-in boards ask for an authenticator code. Confirm which portal sign-in
  mode carries a second step for a password sign-in.
