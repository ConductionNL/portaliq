# tests/integration: the collections CI runs

The Code Quality caller runs every `*.postman_collection.json` in this folder
(`enable-newman: true`, the default `newman-collection-path: tests/integration`)
against a clean Nextcloud 34 with openregister, thematiq and integriq. A collection
here seeds what it needs itself and passes on such an instance; nothing here may
depend on demo data.

## portaliq-api-read and portaliq-api-write

Every API route in `appinfo/routes.php`, the admin API under `/api` and the resident
portal API under `/portal/api`, one folder per controller. `-read` holds the GET
routes, `-write` the POST, PUT, PATCH and DELETE routes. Each route gets:

- an anonymous call that must be refused (401/403) and must not return data. The
  public routes (the portal, guardian and traffic routes, `/api/health`) assert
  their anonymous answer instead: without a portal session most portal routes
  refuse with 401, and a write without its fields answers 400.
- a non-admin call that must answer 403, where the route is admin-only or limited
  to a role.
- the admin call: status and body shape. Routes with an id are called with a
  made-up id, so they assert the error path (404, 400 or 403); writes are sent with
  an empty body, so they assert the refusal of missing fields (400, which Nextcloud
  answers with an HTML page when a required parameter is absent).
- brute-force protected routes get one anonymous call only: every refused call
  counts as an attempt against the runner's address, and a second one per route
  trips Nextcloud's 429 throttle.

Admin calls left out on purpose (their anonymous and non-admin refusals still run):
settings writes (`/api/settings`, `/api/setup/config`, `/api/settings/actions`),
`/api/store/items/{slug}/install`, `/api/mail-templates/test` (sends mail),
`/api/staff/emergency-push` (pushes to every guardian), the three
`/api/session-admin/revoke-*` routes, `/api/portals/provision`,
`/api/accounts/provision`, `/api/cms/domains/verify` (DNS lookup) and
`/api/settings/load` (the setup step calls it). The admin calls to
`/portal/api/session/broker/start` and `/callback` are left out because they answer
an HTML page; their anonymous answer is asserted.

`00 setup` creates the non-admin user `newman-reach-user`, an app password per user,
and force-imports the portaliq register (`POST /api/settings/load`), so the run never
depends on `occ app:enable` having imported it. `99 teardown` revokes the app
passwords. Basic auth with the login password costs a slow password hash per
request, an app password does not, which keeps the requests inside the request
budget (`tests/performance/budget.json`, which also holds the dated exceptions for
the setup calls, the store listing and the made-up-id lookups).

Happy paths with seeded objects (create, then read back) are the next step.

## Running locally

```bash
npm install -g newman
newman run tests/integration/portaliq-api-read.postman_collection.json \
  --env-var base_url=http://localhost:8080 \
  --env-var admin_user=admin \
  --env-var admin_password=admin
```

The variable names (`base_url`, `admin_user`, `admin_password`) match what the CI
workflow passes.
