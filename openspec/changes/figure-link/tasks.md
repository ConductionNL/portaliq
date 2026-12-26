# Tasks: figure-link

- [x] 1.1 `PortalOverviewFigures` keeps a figure's `href` only when it is an in-site path. Verify: `PortalFigureLinkTest`
- [x] 1.2 Register and portal schema document `href` on a figure, catalogued in en and nl (register 0.263.0, portal 0.146.0). Verify: `PortaliqRegisterConfigTest`
- [x] 1.3 `FiguresBlock.vue` draws a figure with `href` as one link around the card, tokens only, with a visible focus ring. Verify: `tests/figure-link.spec.mjs`
- [x] 1.4 mijn-conduction and mijn-commonground set `href` on each figure. Verify: `tests/figure-link.spec.mjs` 'Both client portals link their figures as the boards do'
- [x] 1.5 node spec and PHPUnit cases
- [ ] 1.6 Render check on a signed-in stack at 1440 and 390: the focus ring around the card and the click opening the page
