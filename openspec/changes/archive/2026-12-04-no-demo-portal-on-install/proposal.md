# No demo portal on a fresh install

## Why

Ruben, 4 Dec 2026 (FEEDBACK-BEFORE-MOVIES item 7): every workspace-demo setup had a generic
'demo' portal beside its own designed one. It has no design, does not follow the active house
style and failed the setups' portal smoke check. Only portals with designed boards are in scope.

## What changes

- The `InitializeDemoPortal` repair step is opt-in: it provisions the 'Open Catalogi' demo portal
  only when `demo_portal=yes`. Unset (a fresh install) or any other value provisions nothing.
- An instance that already has the portal keeps it: the step never deletes.
- `portaliq-compose.yaml` (the evaluation stack) sets `demo_portal=yes` before enabling the app,
  so that stack still opens on a portal; docs/Installation/demo-environment.md says so.
