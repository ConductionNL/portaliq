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

## portaliq-api-flows

Seeded success paths over the admin API. Each folder creates its own objects, reads
them back after every write, asserts the business refusals and the non-admin and
anonymous refusals on the real objects, and deletes what it made (through the
OpenRegister objects API, as portaliq has no delete route for these), so the
collection reruns on the same instance:

- `10 seeded: article lifecycle`: create (201 draft), missing title 400, read back,
  listed, update + read back, empty title 400, usages, unknown transition 400,
  publish, publish again 400, archive, publish from archived 400, delete, 404 after.
- `11 seeded: news item and newsletter`: create a school news item, no target 400,
  update + stored state, publish, unpublish (back to draft without a date), a
  newsletter holding the item, no items 400, preflight 0 recipients, send to an
  empty audience 422 that leaves it unsent, delete both, 404 after.
- `12 seeded: event`: create with RSVP, no start 400, listed as draft, publish,
  listed as published, delete, gone from the list, 404 after.
- `13 seeded: preferences per user`: a value stored by the admin is invisible to the
  other user and stays untouched by theirs, a key of only invalid characters 400,
  anonymous 401, cleared with an empty value.
- `14 seeded: staff quiet hours per user`: default 22:00-07:00, own window stored and
  read back, other user keeps the default, an impossible time 400 leaves the window,
  anonymous 401, default restored.
- `15 seeded: portal admin settings`: a published portal is created through OpenRegister,
  then its accessibility settings (read, save, read back, a non-web register address 422
  leaves the stored one, anonymous 401), case types, theme (unknown theme 422) and
  navigation (empty body 400) are called on the real slug; the portal is deleted and
  its slug answers 404 afterwards.
- `16 seeded: mail template preview`: the kinds list, a preview that fills `{portal}` and
  `{link}`, a variable the kind does not offer reported with `ok` false, an unknown kind 400,
  anonymous 401.
- `17 seeded: availability, domains, traffic and publish check`: on a created portal the twelve
  empty availability months, both CSV exports, domains (none; no portal 404), the publish check
  blocking on a missing root page, the zero traffic summary (no portal 400) and case type columns
  of an unknown type; anonymous 401; the portal is deleted.

The OpenRegister writes in these flows (create, update, publish, delete) take
350-500 ms on a php -S stack; `tests/performance/budget.json` holds dated
exceptions for them.

The non-admin call to `/api/portals/{slug}/home-page` answers 404, not 403: a
portal the caller may not administer is not disclosed.

## portaliq-api-journeys-preview

The portal journey-run proxy and the CMS preview, on objects the collection seeds
itself (generated by `cov/tools/newman-flows/gen_pq_journeys.py` on the
`sig-pipeline/state` branch of openregister):

- `10 seeded`: switches `dev_login_enabled` on for the run (through the provisioning
  API with the account password, which a password confirmation needs) and puts the
  previous value back in `90 cleanup`; an OpenRegister organisation with a slug for the
  portal sessions (made once per instance: OpenRegister has no organisation delete); a
  register with a three-step journey (`about`, `details` writes the destination, `done`)
  and its destination schema; a published `portalFormBinding` whose `journeyRef` names
  the journey; a portal account and a portal that lists it under `previewAccounts`; two
  resident sessions (A and B) from dev-login.
- `20 the portal journey proxy`: every route refuses anonymous, a Nextcloud login
  without a portal session and a forged bearer (401); the journey as A, a journey no
  binding names (404); answer a step (next step, nothing committed), an unknown step
  (404), a field a later step asks (422 out-of-step); save part-way, resume at the step
  still to answer (by default and by run id), an unknown run, B without a run and B
  asking for A's run (all 404, nothing leaked); answering the writing step commits the
  destination object, which holds the answers and A's subject; a submitted run is no
  longer resumable.
- `30 the CMS preview`: preview accounts and preview refuse anonymous (401) and a
  non-editor (403); the seeded portal offers the listed account by name and role only
  (never the account id the server reads with), uncacheable; an account the portal does
  not offer, a page the account does not get and an unknown portal are all 404. A
  preview that answers 200 needs an app that contributes a Mijn page, which a clean CI
  instance does not have.

## portaliq-api-parameter-range

An int `limit` outside 1..500 (Nextcloud's dispatcher range check) answers 400
`{"error": "parameter_out_of_range", "parameter", "value", "min", "max"}` as JSON
since the ParameterRangeMiddleware, never the HTML 500 page. Asserted on every portaliq
action that takes one: `GET /api/articles` (bounds 1 and 500, the inner clamp to 100,
0/501/abc, non-admin 403, anonymous 401), `GET /api/content/news` (unknown or missing
portal 404, the range checked before the portal lookup) and `GET /portal/api/tasks`
(no portal session 401, the range checked before the session). Seeds its own user
and removes it. With the middleware unregistered 27 of 54 assertions fail. Generated
by `gen_pt_range.py` (cov tools on the state branch).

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

## portaliq-api-guardian

The guardian-facing portal routes (news, events, activities and direct messages, all
`PortalProtected`) called with a real resident session from dev-login, which the run
switches on and puts back. Per route: a forged bearer is refused (401, nothing
returned), the resident gets 200 and the recorded shape (an empty list for a resident
outside every audience, the empty contact list), unknown ids answer 404 `not_found`
(RSVP, sign-up, mark read, activity sign-up and withdraw, thread messages, post and
read), and a thread with no recipient answers 403. The resident's signed-out bearer then
opens no feed.

Folder `40 seeded: a guardian audience` gives the resident the link dev-login does not:
a `guardianAudienceFixture` row (school, group, child) created over the admin API. Then:
a draft news item and event are not in the feed, a published item of the resident's school
is (unread), one of another school is not and answers 404 on mark read, marking read twice
answers 204 and leaves one receipt, an event RSVP for the resident's own child answers 204
and shows as `myRsvp`, a second answer changes the one stored row, and a child that is not
the resident's or an answer other than yes or no answers 404. Folder `80` deletes what the
seeding made (event, news items, fixture) and checks the feed is empty again. Folder `50` seeds a direct
thread (and one staff message) over the admin API, plus a thread between two other people:
A lists only its own thread, reads its messages, answers (204), marks the thread read and
is in `readBy` of every message exactly once even after a second mark-read, and the other
people's thread answers 404 on read, post and mark read. Folder `60`
seeds six activity offers of A's school and elsewhere (open with a consent statement, draft,
closed, full, full with a waiting list, another school's) and checks the feed (draft and
other school's offers are absent), the refusals (consent missing or other text 422
`consent_required`, a child that is not A's, another school's or a draft offer 404, closed
422 `signup_closed`, full 422 `activity_full`, the same child again 409
`already_signed_up`), the confirmed place with its stored consent copy, the waiting-list
place at position 1, withdrawing (204, then 404), signing up again after a withdrawal, and
the three stored sign-up rows. The RSVP, post and sign-up routes allow 20 calls a minute per
client; one run makes at most 12 on any one route, so run the collection once a minute at
most.
