# Proposal: the admin entry loads what one page draws when that page draws it

## Why
Every portaliq admin page loads `portaliq-main.js`. It carried every registry widget and custom page, and through the
page designer the whole public site renderer, plus `@nextcloud/dialogs` for toasts that only follow a click: 2.39 MB
that every admin page parsed and ran before its first request. All six pages of `tests/performance/budget.json` were
over the speed budget (hydra ADR-124) on the sandbox reference stack, 8 Dec 2026.

## What changes
- `src/registry.js`: every widget and custom page is a nextcloud-vue `lazyComponent`, loaded when first drawn, except
  a small eager set drawn in lists, forms and actions on many pages (`StatusBadge`, `EmailField`, `ExampleModal`,
  `FlowDetailSidebar`).
- `src/lib/lazyDialogs.js`: the toasts and the confirmation dialog import `@nextcloud/dialogs` with its stylesheet
  (`src/lib/nextcloudDialogs.js`) on first use.
- `tests/admin-entry-lazy.spec.mjs` guards both, in `check:specs`.

## Impact
No change in what an admin sees: a lazy page or widget draws once its chunk has loaded, a toast once the dialogs
chunk has loaded. `portaliq-main.js` 2,386,623 -> 800,036 bytes.
