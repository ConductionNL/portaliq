# Proposal: hero-links-read-on-every-hero

## Why

With `theme_follows_house_style` a Zuiddrecht portal can wear rijkshuisstijl (portal-follows-the-house-style).
rijkshuisstijl declares no hero ground of its own, so the hero band falls back to the primary
colour. The plain hero's "Veel gezocht" row kept the set's muted ink and primary links, which
suit a light band and could not be read on the dark blue one.

## What changes

- `SiteShellTheme::heroGround()`: `own` when the set, or a set it extends, declares
  `--nldesign-hero-background-color`, else `primary`; '' without a resolved set. It is served as the
  template param `themeHeroGround`.
- On `primary` the site sets `--pq-hero-popular-color` to the hero's own type colour
  (`--nldesign-hero-body-color`). The popular label and links use it, and keep their light-hero
  colours otherwise.
- `tokenValuesFor()` joins `PortalThemeResolverInterface`.
