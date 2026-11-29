# Proposal: admin-settings-tabs

## Why

ADR-004 Settings (amended 29 Nov 2026, hydra change `admin-settings-tabs`, row 4) makes every fleet admin page one `CnAdminSettingsShell` with tabs: board look, underline strip, the open tab in the address fragment, lazy tabs, the version card first. Portaliq's page drew seven sections on one page, hid the version card, and registered the plain `AdminSettings`, so Nextcloud could not delegate it.

## What changes

- Tabs as board PtBeheerinstellingen (amended) draws them: `general` General (version card, Organisation, Page editors); `access` Sign-in and access (Portal auth edge, Sign-in with an e-mail link, Calls to this server); `visitors` Visitors (Visitor geography); `actions` Actions.
- The shell gets `tabs`, `tabsVariant="underline"`, `lazyTabs`, `tabInFragment` and the version (`loadState('portaliq', 'version')`); `@conduction/nextcloud-vue` is raised to `^2.259.0` (first release with `tabInFragment`).
- A link to a section (`#section-visitor-geography`, as `lib/Settings/connections.json` declares) is rewritten to its tab before the shell reads the address, and the page scrolls to the section.
- `appinfo/info.xml` registers `PortaliqAdmin` (IDelegatedSettings, empty config grant map), so an administrator can delegate the page under Administration privileges.
