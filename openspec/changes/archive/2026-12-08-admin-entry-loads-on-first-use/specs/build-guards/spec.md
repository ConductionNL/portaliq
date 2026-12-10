## ADDED Requirements

### Requirement: The admin entry loads what one page draws when that page draws it

The admin entry (`portaliq-main.js`), which every admin page loads, MUST NOT statically import a registry widget or
custom page outside a small eager set of components drawn in lists, forms and actions on many pages; every other
registry component MUST be a nextcloud-vue `lazyComponent` that loads when first drawn. The admin action handlers
MUST take their toasts and confirmation dialog from a module that imports `@nextcloud/dialogs`, together with its
stylesheet, on first use, once.

#### Scenario: A list page does not carry the page designer
@e2e exclude Source and module checks in node: tests/admin-entry-lazy.spec.mjs; measured live in portaliq#4042
- GIVEN the admin bundle built from `src/main.js`
- WHEN an admin opens Articles
- THEN the page designer, the traffic widgets and the public site components are not in the loaded entry

#### Scenario: The first toast loads the dialogs with their look
@e2e exclude Module checks in node: tests/admin-entry-lazy.spec.mjs; seen live on the access-request Approve in portaliq#4042
- GIVEN an admin page where no toast has been shown yet
- WHEN an action shows a toast
- THEN the dialogs chunk loads once, with its stylesheet, and the toast is drawn in its styled place
