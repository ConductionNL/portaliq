# Delta: admin-ui

## ADDED Requirements

### Requirement: The admin page splits into tabs and can be delegated (REQ-UI-003)

The portaliq admin page MUST be one `CnAdminSettingsShell` with the board look and an underline tab strip: General (the version card, Organisation, Page editors), Sign-in and access (Portal auth edge, Sign-in with an e-mail link, Calls to this server), Visitors (Visitor geography) and Actions. Only the open tab MUST be mounted, and the open tab MUST be the address fragment (`#<id>`). A link to a section MUST open the tab that holds it. Nextcloud MUST register the delegated admin settings class, so an administrator can delegate the page.

#### Scenario: A fragment opens its tab
- GIVEN an administrator
- WHEN they open /settings/admin/portaliq#access
- THEN the Sign-in and access tab MUST be open, with the portal auth edge, the e-mail link sign-in and the internal address
- AND the sections of the other tabs MUST NOT be mounted

#### Scenario: A link to a section opens its tab
- GIVEN the address /settings/admin/portaliq#section-visitor-geography
- WHEN the page loads
- THEN the address MUST read /settings/admin/portaliq#visitors
- AND the Visitors tab MUST be open and the page MUST scroll to the Visitor geography section

#### Scenario: The page can be delegated
- GIVEN appinfo/info.xml
- WHEN Nextcloud registers the admin page
- THEN the registered class MUST be `PortaliqAdmin`, an `IDelegatedSettings` that grants no app config key
