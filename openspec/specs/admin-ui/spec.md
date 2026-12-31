---
example: true
capability: admin-ui
status: example
built_by: openspec/changes/example-change
---

# Admin UI Registration Specification

> ⚠️ **EXAMPLE SPEC** — This spec lives in the `portaliq` repository
> as a demonstration of the OpenSpec format. It describes the Nextcloud admin-
> panel registration in `lib/Settings/AdminSettings.php` + `lib/Sections/SettingsSection.php`.
> Apps built from this template will typically keep this capability almost
> unchanged; the substitutions are the section ID string, display name, icon
> path, and priority numbers.

## Purpose

Registers the app's configuration panel inside Nextcloud's admin settings UI.
Two pieces work together:

- A **section** (IIconSection implementation) — gives the panel a unique id,
  display name, order priority, and icon. Shows up as an entry in the admin
  navigation.
- A **settings form** (ISettings implementation) — renders the actual form
  template within that section.

Both pieces MUST agree on the section id string; Nextcloud uses the id as the
join key.

## Requirements

### Requirement: Register the admin section (IIconSection) (REQ-UI-001)

The system MUST register a section in Nextcloud's admin settings panel so
that the app has a dedicated place to render its configuration form.

#### Scenario: Section appears in admin navigation
@e2e exclude no UI surface, the section is read by Nextcloud's settings enumeration; PHPUnit tests/Unit/Sections/SettingsSectionTest.php::testIdIsTheAppId, testNameMatchesTheAppDisplayName, testIconIsTheAppDarkIconFromTheUrlGenerator and testPriorityIsAStableValueInTheSectionRange assert the four getters

- GIVEN the app is installed and enabled
- WHEN Nextcloud enumerates admin-setting sections
- THEN `SettingsSection::getID()` MUST return a stable identifier (`portaliq` in the template; apps MUST substitute their own id)
- AND `SettingsSection::getName()` MUST return a localised display name (via `IL10N::t()`)
- AND `SettingsSection::getPriority()` MUST return an integer controlling ordering (template uses `75`)
- AND `SettingsSection::getIcon()` MUST return an image path produced by `IURLGenerator::imagePath()` (template uses `portaliq/app-dark.svg`)
- @e2e exclude covered by tests/Unit/Sections/SettingsSectionTest.php::testIdIsTheAppId, ::testNameMatchesTheAppDisplayName, ::testPriorityIsAStableValueInTheSectionRange and ::testIconIsTheAppDarkIconFromTheUrlGenerator (phpunit); the name is asserted against the app's name in info.xml, not through a translated string

### Requirement: Render the admin settings form (ISettings) (REQ-UI-002)

The system MUST render the admin form template when Nextcloud opens the app's
admin section, and it MUST pass the running app version into the template so
the admin UI can display it.

#### Scenario: Admin opens the app's settings section
@e2e exclude no UI surface of its own; PHPUnit tests/Unit/Settings/AdminSettingsTest.php::testTheFormRendersTheAdminTemplateWithTheVersion asserts the settings/admin template and the app version

- GIVEN an admin user opens the app section registered by REQ-UI-001
- WHEN Nextcloud invokes `AdminSettings::getForm()`
- THEN the system MUST return a `TemplateResponse` rendering the `settings/admin` template
- AND the response parameters MUST include the current app version (fetched via `IAppManager::getAppVersion()`)
- @e2e exclude covered by tests/Unit/Settings/AdminSettingsTest.php::testTheFormRendersTheAdminTemplateWithTheVersion (phpunit)

#### Scenario: Section join key
@e2e exclude no UI surface of its own; PHPUnit tests/Unit/Settings/AdminSettingsTest.php::testThePageSitsInPortaliqsSectionAtPriorityTen asserts the section id and the integer priority

- WHEN Nextcloud resolves which section the form belongs to
- THEN `AdminSettings::getSection()` MUST return the same string that `SettingsSection::getID()` returns
- AND `AdminSettings::getPriority()` MUST return an integer controlling the form's position within the section
- @e2e exclude covered by tests/Unit/Settings/AdminSettingsTest.php::testThePageSitsInPortaliqsSectionAtPriorityTen and tests/Unit/Sections/SettingsSectionTest.php::testIdIsTheAppId (phpunit)

### Requirement: The app menu must show a user only the pages their role may use

Portaliq's Nextcloud app MUST show each menu entry only to a user whose role may use it: News, Conversations (the residents' messages about the user's records), the dashboard and the documentation to every signed-in user; Portals, Media and Notices to page editors and administrators; Accounts and Invitations to users granted `portal.provision`; Access requests to users granted `portal.answer-access-request`; every other administration entry to Nextcloud administrators only. Opening a hidden entry's page by its address MUST open the dashboard instead. When the server does not answer the flags, the app MUST show only the entries every signed-in user may use.

#### Scenario: A teacher sees News and no administration
- GIVEN `po-leerkracht-09`, a member of `instructors` and of no editor group or action grant
- WHEN the teacher opens portaliq
- THEN the menu shows Dashboard, News, Conversations and Documentation, and no Portals, Accounts, Invitations or Themes
- @e2e exclude covered by tests/admin-menu-access.spec.mjs 'a teacher sees the dashboard, News, Conversations and the documentation, and no administration' (node)

#### Scenario: A typed address of a hidden page
- GIVEN the same teacher
- WHEN the teacher opens `/apps/portaliq/themes`
- THEN the dashboard opens
- @e2e exclude covered by tests/admin-menu-access.spec.mjs 'the router sends a typed address of a hidden page to the dashboard' and 'a page hidden from the menu does not open by its address' (node)

### Requirement: Saving from a list must keep the list where it was

After staff save, publish or take back a news item from the News page, the list MUST show the changed rows on the same page, with the same sort, filters and search, without reloading the browser page.

#### Scenario: Publishing on page 2
- GIVEN staff are on page 2 of the News list, sorted by title
- WHEN they publish an item on that page
- THEN the list still shows page 2, sorted by title, with the item published
- @e2e tests/e2e/news-list-keeps-its-place.spec.ts

### Requirement: Only staff may open portaliq's Nextcloud app and read its register

portaliq's register and every schema in it SHALL grant read, create, update and delete only to the staff group `portaliq-medewerkers` (administrators bypass OpenRegister's checks), except the public site content (`page` while published, `menu`, `glossaryTerm`), which stays anonymously readable. No authorization rule SHALL name `authenticated`. Staff SHALL be an administrator, a member of `portaliq-medewerkers`, a member of a configured editor group, or a member of a group the action matrix grants an action. The configured editor groups SHALL also read the schemas they edit. `/apps/portaliq/` SHALL answer a signed-in account that is not staff with a 403, after sending a resident to their portal. Every OpenRegister call on a portal path SHALL pass `_rbac: false`, so the portal keeps working while the register is closed.

#### Scenario: A signed-in account outside the staff reads nothing through OpenRegister
- **GIVEN** a Nextcloud account in no group, or only in the resident group
- **WHEN** it lists `/apps/openregister/api/objects/portaliq/portalAccessRequest` or `portalSubmission`
- **THEN** OpenRegister returns no objects
- @e2e exclude enforced by OpenRegister from the shipped register; PHPUnit `RegisterAccessDeclaredTest` sweeps the register, and the live probe in the PR body checks the instance

#### Scenario: Public site content stays public
- **GIVEN** an anonymous visitor
- **WHEN** they read published pages, menus and glossary terms
- **THEN** they get them, and no other portaliq schema is anonymously readable
- @e2e exclude a property of the shipped register; PHPUnit `RegisterAccessDeclaredTest::testOnlyThePublicSiteContentIsPublic`

#### Scenario: A signed-in account that is not staff is refused the app
@e2e exclude the refusal is a server response; PHPUnit tests/Unit/Controller/DashboardControllerTest.php::testAnAccountThatIsNotStaffIsRefused asserts the 403 template and that no initial state (no access flags) is provided
- **GIVEN** a Nextcloud account that is not a resident, not an administrator, not in the staff group, not an editor and holds no action
- **WHEN** it opens `/apps/portaliq/`
- **THEN** it gets a 403 and no access flags

#### Scenario: A resident is still sent to their portal
- **GIVEN** a member of a portal's resident group
- **WHEN** they open `/apps/portaliq/`
- **THEN** they are redirected to that portal's account route
- @e2e exclude covered by DashboardControllerTest::testAResidentIsStillSentToTheirPortal (phpunit)

#### Scenario: An editor outside the staff group still reads the drafts they edit
- **GIVEN** an editor group configured in the page editor setting
- **WHEN** the setting is saved or the register is re-imported
- **THEN** the group is in the `read` rule of page, media, menu, portalNotice and sharedBlock, and a group removed from the setting leaves it
- @e2e exclude covered by PageEditorServiceTest::testAnEditorGroupReadsTheFiveDraftSchemasAndAFormerOneDoesNot and SettingsServiceTest::testTheImportReAppliesTheEditorGroups (phpunit)

#### Scenario: Portal paths keep working
- **GIVEN** the closed register
- **WHEN** a resident uses the portal with a portal session
- **THEN** every OpenRegister call on that path passes `_rbac: false`
- @e2e exclude source scan; PHPUnit `RegisterAccessDeclaredTest::testEveryPortalPathReadsWithTheChecksOff`

### Requirement: The staff group exists and keeps everybody who already worked in portaliq

A repair step SHALL create `portaliq-medewerkers` on install and upgrade and, once, add the members of the configured editor groups and of every group the action matrix names, never the members of `admin` or of the registration app's group.

#### Scenario: The upgrade seeds the staff group once
- **GIVEN** an editor group `redactie` and an action granted to `leerkrachten`
- **WHEN** the upgrade runs the repair step
- **THEN** their members are in `portaliq-medewerkers`, administrators and residents are not, and a later upgrade adds nobody
- @e2e exclude repair step; PHPUnit `SeedStaffGroupTest`

### Requirement: The admin page splits into tabs and can be delegated (REQ-UI-003)

The portaliq admin page MUST be one `CnAdminSettingsShell` with the board look and an underline tab strip: General (the version card, Organisation, Page editors), Sign-in and access (Portal auth edge, Sign-in with an e-mail link, Calls to this server), Visitors (Visitor geography) and Actions. Only the open tab MUST be mounted, and the open tab MUST be the address fragment (`#<id>`). A link to a section MUST open the tab that holds it. Nextcloud MUST register the delegated admin settings class, so an administrator can delegate the page.

#### Scenario: A fragment opens its tab
- GIVEN an administrator
- WHEN they open /settings/admin/portaliq#access
- THEN the Sign-in and access tab MUST be open, with the portal auth edge, the e-mail link sign-in and the internal address
- AND the sections of the other tabs MUST NOT be mounted
- @e2e exclude covered by tests/e2e/admin-settings-tabs.spec.ts 'a fragment opens its tab, a click writes the fragment' (playwright) and tests/admin-settings-tabs.spec.mjs 'the shell draws four tabs, underline, lazy, the tab in the fragment, the version card on General' (node --test, run by check:specs). Not run in the sandbox that wrote this marker.

#### Scenario: A link to a section opens its tab
- GIVEN the address /settings/admin/portaliq#section-visitor-geography
- WHEN the page loads
- THEN the address MUST read /settings/admin/portaliq#visitors
- AND the Visitors tab MUST be open and the page MUST scroll to the Visitor geography section
- @e2e exclude covered by tests/e2e/admin-settings-tabs.spec.ts 'a link to a section opens its tab' (playwright) and tests/admin-settings-tabs.spec.mjs 'a link to a section opens its tab and scrolls to it once; a tab fragment stays as it is' (node --test, run by check:specs). Not run in the sandbox that wrote this marker.

#### Scenario: The page can be delegated
- GIVEN appinfo/info.xml
- WHEN Nextcloud registers the admin page
- THEN the registered class MUST be `PortaliqAdmin`, an `IDelegatedSettings` that grants no app config key
- @e2e exclude covered by PortaliqAdminTest::testInfoXmlRegistersTheDelegatedAdminPage, PortaliqAdminTest::testMarkerImplementsDelegatedSettings and PortaliqAdminTest::testMarkerGrantsNothingToDelegatedAdmins (phpunit)

### Requirement: The app menu must offer portaliq only to users who may open it

Nextcloud's app menu and top bar MUST show the Portaliq entry only to a signed-in user
the dashboard lets in: a Nextcloud administrator, a member of the staff group, a page
editor, or a user granted any staff action. Every other account MUST NOT see the entry,
so it can never open a page that answers "access forbidden" from the menu. With nobody
signed in no entry is added.

#### Scenario: A staff member sees the entry
- GIVEN a member of the staff group
- WHEN they open any Nextcloud page
- THEN the app menu shows Portaliq, linking to the dashboard
- @e2e exclude covered by StaffNavigationTest::testAStaffMemberSeesTheEntry (phpunit)

#### Scenario: A colleague who is not staff sees no entry
- GIVEN `noor`, signed in, no administrator, not in the staff group, no editor group or action grant
- WHEN she opens any Nextcloud page
- THEN the app menu and the top bar show no Portaliq entry
- @e2e exclude covered by StaffNavigationTest::testAUserWhoIsNotStaffSeesNoEntry (phpunit)
