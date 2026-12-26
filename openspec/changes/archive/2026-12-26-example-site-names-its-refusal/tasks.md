# Tasks: example-site-names-its-refusal

- [x] 1.1 `ExampleSiteStore` keeps the first refusal (read, create, update) with OpenRegister's reason.
- [x] 1.2 `PortalObjectWriter::createAnonymousObject` hands its reason to an optional `onRefusal` callback.
- [x] 1.3 The install report carries `refusal`; the command prints it for an incomplete install (exit 2).
- [x] 1.4 PHPUnit: the first refusal is kept; the command prints it; every shipped site installs whole on a fresh register.
- [ ] 2.1 Rebuild the conduction demo image with portaliq main and read the refusal line if the snapshot step still fails.
