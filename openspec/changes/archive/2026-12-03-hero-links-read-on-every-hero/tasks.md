# Tasks: hero-links-read-on-every-hero

- [x] **T01**: `heroGround()`, `themeHeroGround`: PHPUnit `SiteShellTest::testTheShellSaysHowTheSetDrawsItsHero`
- [x] **T02**: The template sets `--pq-hero-popular-color` on a primary hero, and the CSS falls back to the light-hero colours: node `tests/hero-links-read-on-every-hero.spec.mjs`
- [x] **T03**: Live, NC 34 + PostgreSQL 16, Chromium 1280, portal zuiddrecht. On its own set (light hero rgb(234, 240, 247)) the label stays rgb(74, 74, 74) and the links rgb(54, 105, 165), unchanged. Restyled to rijkshuisstijl (`theme_follows_house_style` 1, hero rgb(21, 66, 115)), label and links are rgb(232, 236, 241).
