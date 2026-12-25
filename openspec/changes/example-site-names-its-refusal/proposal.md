# Proposal: example-site-names-its-refusal

## Why

The conduction demo image's snapshot step installs `mijn-conduction` on a fresh instance. On
20 Dec 2026 (portaliq c3464ed1 with openregister 51701139) it reported `Portal: 1 declared,
0 created ... 0 found afterwards` for every record type, and only a generic hint about an old
register. OpenRegister's reason was logged by the store at warning level and never reached the
command, so the build log could not say why nothing was written.

## What changes

- `ExampleSiteStore` keeps the first refusal of the process: which call (read, create, update),
  on which schema, and OpenRegister's reason. A schema the portaliq register lacks, a write that
  throws, a write that answers nothing and a write that answers without an id are all refusals.
- `PortalObjectWriter::createAnonymousObject` takes an optional `onRefusal` callback that gets
  OpenRegister's reason; existing callers are unchanged.
- The install report carries `refusal`; `occ portaliq:example-site:install` prints
  `OpenRegister refused: <call> <schema>: <reason>` before the closing line of an incomplete
  install, which still exits 2.
- PHPUnit installs every shipped site on a fresh (fake) register and asserts every declared
  object is created and found; `site-schema-valid.spec.mjs` already proves the objects against
  the register's schemas.
