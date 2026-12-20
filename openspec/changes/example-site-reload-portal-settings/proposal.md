# Example site reload: the portal's own settings

## Why

On 20 Dec 2026 the cloud portals mijn-conduction and mijn-commonground needed `closed: true` and
`residentMenu.onlyDeclared: true`. Both are in the shipped site files, but a reload never touched
the portal object itself: it only filled keys the portal did not hold yet. The settings had to be
set by a full PUT by hand. A reload must bring shipped portal settings to a portal nobody changed,
and must not silently overwrite one somebody did.

## What changes

- The install keeps a fingerprint of the portal object it creates, as it does for every other object.
- A reload writes the shipped settings over a portal that still matches its fingerprint (listed
  under `replaced.portal`), and over an unrecorded portal when the reload says `unrecorded=replace`.
- An edited or unrecorded portal is kept whole. The answer names, under `portal.differs`, every
  declared setting (dotted path, such as `residentMenu.onlyDeclared`) whose stored value differs
  from the shipped one.
- The request body `{"apply": ["closed", "residentMenu.onlyDeclared"]}` on the same route takes the
  shipped value for just those settings (`portal.applied`); a path the shipped file does not declare
  is never written and is listed under `portal.skipped`.
- "Ontwerp opnieuw laden" on the portal's detail page lists the differing settings and, after the
  administrator confirms, takes the shipped value for them.

## Decision

Keep an edited portal whole and name its differences, rather than merge per key: nothing a person
set is lost without them asking, and the administrator chooses per setting (coordinator answer,
20 Dec 2026 14:25). A field the shipped file does not declare is never touched, by a reload or by
`apply`.

## Impact

`ExampleSitePortalReloader`, `ExampleSiteShippedSettings`, `ExampleSiteInstaller::installPortal`,
`SiteReloadController::reload` (`apply`), `src/lib/siteReload.js`.
