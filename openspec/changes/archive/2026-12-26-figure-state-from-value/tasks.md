# Tasks: figure-state-from-value

- [x] 1.1 `figuresIn` keeps a figure's `stateRules` in the page language (src/site/components/mijn/figures.js).
- [x] 1.2 `figureAmountOf` reads the number behind a figure; `figureStateFor` picks the first rule, fills `{value}`, returns its tone.
- [x] 1.3 FiguresBlock colours the state chip by tone (`pq-figures__state--<tone>`, theme tokens with fallbacks).
- [x] 1.4 `PortalFigureStateRules` keeps `stateRules`; `PortalOverviewFigures` passes them on; register schema documents them.
- [x] 1.5 mijn-commonground: rules on availability, users and apps (nl + en).
- [x] 1.6 node spec tests/figure-state-from-value.spec.mjs (check:figure-state-from-value) and PortalFigureStateRulesTest.
- [x] 2.1 Render check signed in on a seeded stack at 1440 and 390 next to board commonground/PtStart.
