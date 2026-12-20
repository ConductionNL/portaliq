# build-guards Specification

## Purpose
Checks that run at build time and stop a release that would break the site in a way no unit test sees, such as a second copy of a shared library in the bundle.

## Requirements

### Requirement: The Dexie guard must count only real Dexie copies

The Dexie singleton guard MUST count a built chunk as a Dexie copy only when it holds Dexie's error
as thrown ("Two different versions of Dexie loaded in the same app: "). A chunk that only quotes
the phrase in prose MUST NOT count. Two versions, a version the lockfile does not resolve, and a
copy without a readable version MUST still fail.

#### Scenario: A development bundle with the library's comment
- GIVEN `js/` from `NODE_ENV=development webpack --config webpack.site.js`, where one chunk quotes the error in a comment and one chunk embeds Dexie
- WHEN `npm run check:dexie` runs
- THEN it exits 0 and reports one Dexie version across one chunk
- @e2e exclude covered by tests/site-look/dexie-guard.spec.mjs 'a chunk that only quotes the error in a comment is no Dexie copy' (node)

#### Scenario: Two versions
- GIVEN two chunks embedding different Dexie versions
- WHEN the guard runs
- THEN it exits 1
- @e2e exclude covered by tests/site-look/dexie-guard.spec.mjs 'two versions still fail' (node)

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
