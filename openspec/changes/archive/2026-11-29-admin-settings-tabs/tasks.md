# Tasks: admin-settings-tabs

- [x] 1.1 `src/views/AdminRoot.vue`: four tabs (`general`, `access`, `visitors`, `actions`), shell props `tabs`, `tabsVariant="underline"`, `lazyTabs`, `tabInFragment`, version card shown; nextcloud-vue `^2.259.0`
- [x] 1.2 A section link opens its tab and scrolls to the section (`SECTION_TABS`, `sectionFromAddress`, `scrollToPendingSection`)
- [x] 1.3 `appinfo/info.xml` registers `PortaliqAdmin`
- [x] 1.4 Tests: `tests/admin-settings-tabs.spec.mjs` (tab list, shell props, sections per tab, section links), `tests/unit/Settings/PortaliqAdminTest.php` (info.xml registers the delegated page)
- [x] 1.5 e2e `tests/e2e/admin-settings-tabs.spec.ts` (`#access` opens Sign-in and access; a section link lands on its tab): written, runs in nightly
