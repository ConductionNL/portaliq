# Example site reload

## Why

On 19 Dec 2026 the cloud portals mijn-conduction and mijn-commonground still showed the old
overview, although the board work was in the release. They were installed with
`occ portaliq:example-site:install` on 14 and 15 Dec, and an install only creates what is missing:
an app update never brings a newer site definition to a portal that already has it. The only way
in was that occ command on the box, which the people who look after the portal do not have.

## What changes

- The install keeps a fingerprint of every object it writes: the fields it wrote and a hash of
  their values, in the site's install record.
- A reload runs the same installer. An object that still matches its fingerprint takes its new
  declaration. An object staff edited since is kept and listed as `edited`. An object installed
  before fingerprints were kept is kept and listed as `unrecorded`, until the administrator
  confirms that those may be replaced too.
- `POST /api/sites/{portal}/reload` (with `unrecorded=replace` for the confirmed run), behind the
  right that installs sites in the setup wizard.
- An action "Ontwerp opnieuw laden" (Load the shipped design again) on the portal's detail page: it reloads, and asks before replacing unrecorded objects.

## Decision

Keep edited items rather than ask about every item: a fingerprint tells an untouched object from an
edited one without a clerk reading a diff, and nothing staff changed is lost silently. Only the
first reload of a site installed before this change needs a confirmation, because nothing is known
about its objects.

## Impact

`lib/Service/ExampleSite/` (installer, record, new fingerprint, reloader and reload mode),
`ExampleSiteSetup`, a new `SiteReloadController`, the route and `openapi.json`, their unit tests.
The installer golden now records fingerprints. No change to the declarations.
