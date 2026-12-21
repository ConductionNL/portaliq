# life-domain-themes Specification

**Status**: implemented
**Scope**: portaliq
**OpenSpec changes**:

- [life-domain-theme-pages](../../changes/archive/2026-12-03-life-domain-theme-pages/) _(archived 2026-12-03)_

## Purpose

A portal groups a resident's tasks, what they can arrange, their running cases and the products they hold per life domain (a theme such as Parkeren), on one page per theme, as board ThemeOverview draws it.

## Requirements

### Requirement: A portal groups a resident's items per life domain (REQ-LDT-001)

A portal SHALL accept `themes`, a list of `{slug, title, intro, productsLabel}`. For each theme with content for the signed-in resident, the resident menu SHALL list it under the group "Thema's", and its page SHALL show the tasks, actions and product collections of every contribution tagged with that slug. A `theme` value the portal does not declare SHALL be dropped by the normaliser.

#### Scenario: Parkeren gathers two apps
- **WHEN** dossiq tags its permit collection and its parking tasks with `theme: parkeren` and the portal declares Parkeren
- **THEN** the page Parkeren shows both under "Wat moet ik regelen" and "Mijn parkeervergunningen"
- @e2e exclude covered by tests/life-domain-themes.spec.mjs 'a theme gathers the collections and actions of every contribution tagged with it' (node)

#### Scenario: An empty theme stays out of the menu
- **WHEN** a resident has no tagged tasks, actions or products for Inkomen
- **THEN** the menu does not list Inkomen
- @e2e exclude covered by tests/life-domain-themes.spec.mjs 'the menu lists a theme only when the server announced it, in a group of its own' (node)

### Requirement: What you can arrange follows rules on the products you hold (REQ-LDT-002)

The block "Wat kan ik regelen" SHALL list the actions tagged with the theme. An action with a `when` condition SHALL show only when at least one of the resident's products in its collection satisfies it.

#### Scenario: Visitor hours need a visitor permit
- **WHEN** "Bezoekersuren kopen" has `when: {field: "type", op: "eq", value: "bezoekers"}` and the resident holds only a resident permit
- **THEN** "Bezoekersuren kopen" does not show
- @e2e exclude covered by tests/life-domain-themes.spec.mjs 'what you can arrange follows rules on the products you hold' (node)

### Requirement: A resident sees the products they hold with their validity (REQ-LDT-004)

A theme page SHALL show the rows of every contributed collection with `kind: products` tagged with the theme, as the ThemeOverview board draws them: a count line, and per product its title, a tag "Geldig", "Verlopen" or "Gaat in op {datum}" computed from `validFromField` and `validUntilField`, the meta line and "Geldig tot en met {datum}". The page SHALL show at most three products, valid ones first, and link to a full list per theme. A resident MUST only see products the contribution's scope gives them.

#### Scenario: Two parking permits
- **WHEN** dossiq contributes Sanne's resident permit and visitor permit, both valid until 31 December 2026
- **THEN** "Mijn parkeervergunningen" reads "2 vergunningen" and both rows show "Geldig" and "Geldig tot en met 31 december 2026"
- @e2e exclude covered by tests/life-domain-themes.spec.mjs 'a product row reads as the board draws it' and 'the valid products come first, expired ones last, and the count line uses the collection's words' (node --test, run by check:specs)

#### Scenario: An expired permit
- **WHEN** a permit's `validUntilField` date is 30 September 2026 and today is 8 October 2026
- **THEN** its row shows "Verlopen" and is listed after the valid ones on "Bekijk alle parkeervergunningen"
- @e2e exclude covered by tests/life-domain-themes.spec.mjs 'a product is valid, expired or not yet in effect by its dates' and 'the full list shows every product, the expired one last, and nothing else of the theme' (node --test, run by check:specs)

#### Scenario: No products
- **WHEN** no contribution hands over products for the theme
- **THEN** the products block is not shown
- @e2e exclude covered by tests/life-domain-themes.spec.mjs 'a theme without a products collection shows no products block' (node --test, run by check:specs)

### Requirement: A resident can change a product they hold (REQ-LDT-003)

A product row SHALL show the update actions its contribution declares for that row. Choosing one SHALL open the action's form with the row's current values and SHALL write through the contribution's write path. After a successful write the products block SHALL show the new value.

#### Scenario: A new licence plate
- **WHEN** the resident chooses "Kenteken wijzigen" on her resident permit and enters GZ-519-T
- **THEN** the permit row reads "Kenteken GZ-519-T"
- @e2e exclude covered by tests/life-domain-themes.spec.mjs 'an update writes through the contribution and the products are read again' (node --test, run by check:specs)

### Requirement: A theme page lists the resident's cases in that domain (REQ-LDT-005)

A theme page SHALL also list the resident's running cases from every cases collection tagged with that theme's slug, and the theme SHALL count as having content when such a case exists.

#### Scenario: A parking permit request shows under Parkeren
- **GIVEN** a cases collection tagged `theme: parkeren` and a resident with a running permit request in it
- **WHEN** the resident opens the page Parkeren
- **THEN** the page lists that request under their cases, and the menu lists Parkeren
- @e2e exclude covered by tests/life-domain-themes.spec.mjs 'the theme page lists the running cases and is not empty with only a case' and 'the shell reads the theme's cases collections and the menu shows the count beside the theme' (node --test, run by check:specs)
