# The page carries what the shell reads on every page

## Why

live-portaliq-1 (8 Dec 2026, sandbox reference stack): every portaliq admin page fires ~16 requests at once on a 4-core box, so each one queues the page's own list read. Two of them only read the signed-in user's own state: `GET /api/preferences/cn_saved_view_menu` (nextcloud-vue's saved-view menu, every page; `columns.<list>` on index pages) and, for an administrator, `GET /api/setup/status`. nextcloud-vue already reads both from the page when it carries them (`user_preferences`, `setup_status`), as pipelinq, dossiq and opencatalogi do.

## What changes

- `DashboardController::page()` carries `user_preferences` (`{values: {<stored key>: <value>}}`, every `pref_` value of the reader) and, for an administrator, `setup_status` (the document `GET /api/setup/status` answers), both lazily.
- `PreferencesController::allPreferences()` reads them, with the endpoint's own key namespace.
- A non-administrator's page carries no setup status: the endpoint is admin-only, and a delegated administrator keeps the read.

## Impact

lib/Controller/DashboardController.php, lib/Controller/PreferencesController.php. No route, schema or frontend change.
