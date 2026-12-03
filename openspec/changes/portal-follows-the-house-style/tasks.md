# Tasks: portal-follows-the-house-style

- [x] **T01**: `PortalHouseStyle::applyTo()` and `activeSet()` (REQ-PHS-001) — PHPUnit `PortalHouseStyleTest`
- [x] **T02**: The site shell links the followed set, its dark variant and logo, and leaves out the portal's own tokens — PHPUnit `SiteShellTest::testTheSiteWearsTheHouseStyleWhenThePortalFollowsIt`
- [x] **T03**: `/api/content/site` and the runtime config name the followed set (`theme`) and drop the portal's own logo with it
- [ ] **T04**: Live: with `theme_follows_house_style` = 1, switching `thematiq token_set` restyles a portal on the next page load (workspace-demo `./demo check`)
