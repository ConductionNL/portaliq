# Tasks: portal-follows-the-house-style

- [x] **T01**: `PortalHouseStyle::applyTo()` and `activeSet()` (REQ-PHS-001) — PHPUnit `PortalHouseStyleTest`
- [x] **T02**: The site shell links the followed set, its dark variant and logo, and leaves out the portal's own tokens — PHPUnit `SiteShellTest::testTheSiteWearsTheHouseStyleWhenThePortalFollowsIt`
- [x] **T03**: `/api/content/site` and the runtime config name the followed set (`theme`) and drop the portal's own logo with it
- [x] **T04**: Live: with `theme_follows_house_style` = 1, switching `thematiq token_set` restyles a portal on the next page load. NC 34 + PostgreSQL 16, OpenRegister main, thematiq and portaliq development: sites zuiddrecht and mijnoverheid-voorbeeld; no house style, `kvk` with the switch off, `nextcloud` -> each its own set; `kvk` / `rijkshuisstijl` with the switch on -> both link `css/tokens/<set>.css` and `/api/content/site` answers that `theme`, on the next request. Chromium: Zuiddrecht's `--nldesign-color-primary` #3669A5 -> #154273 and the rijkshuisstijl logo, no page errors
