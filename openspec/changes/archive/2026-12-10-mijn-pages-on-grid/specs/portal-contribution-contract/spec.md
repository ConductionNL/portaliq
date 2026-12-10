# portal-contribution-contract Delta: mijn-pages-on-grid

**Status**: draft
**Scope**: how a published Mijn page grid relates to `portal.blockLayout`. The requirement "A portal may lay out the blocks an app contributes" keeps its text: it holds for every page without a published grid. This delta adds the rule for a page with one.

## ADDED Requirements

### Requirement: A published page grid MUST take the place of blockLayout for its page (REQ-MPG-008)

For a contribution page with a published `portalPageGrid` (portal-mijn-page-grid REQ-MPG-002), the site SHALL lay the page out by the grid and SHALL NOT apply the places, order or `hidden` flags of `portal.blockLayout` to it; each block SHALL take its presentation from its grid widget's props. `blockLayout` entries SHALL keep applying to every other page of the portal. An entry that names a converted page SHALL be left in the portal object, unused, so "Standaardindeling herstellen" brings the old layout back as it was.

#### Scenario: blockLayout no longer moves a converted page's block
- **GIVEN** a `blockLayout` entry that places dossiq's steps block `aside`, and a published grid on that page that places it 8 columns wide at column 0
- **WHEN** a resident opens the page
- **THEN** the steps block stands 8 columns wide at column 0

#### Scenario: Other pages keep their blockLayout
- **GIVEN** the same portal, and a `blockLayout` entry that hides the messages block on an unconverted page
- **WHEN** a resident opens that page
- **THEN** the messages block is hidden, as before

#### Scenario: Restoring brings the entry back into force
- **GIVEN** a converted page whose `blockLayout` entry placed the documents `aside`
- **WHEN** an editor restores the standard layout
- **THEN** the documents stand in the side column again
