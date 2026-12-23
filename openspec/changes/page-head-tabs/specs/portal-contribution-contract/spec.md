## ADDED Requirements

### Requirement: A page head may draw tabs to its sibling pages

A head of `pageHeads` MAY carry `tabs`: up to six links, each a `route` (a path of the site, one
slash first and no second, without a scheme, a colon or white space, at most 200 characters) and its
words (`label`, with `labels` per language winning in the page language). The shell MUST leave out a
tab without such a route or without words, and MUST keep at most six. The site MUST draw the tabs
under the head inside a navigation landmark, each a link that opens its page in the same tab, and
MUST mark the tab whose route is the page on screen with `aria-current="page"`. While any tab of a
row of two or more is on screen, the site menu MUST mark the item of the row's first tab, so the row
reads as one place.

#### Scenario: Board commonground/PtInvoices, Facturen and Contract en afspraken
- **GIVEN** Mijn commonground.nu's `shillinq:salesInvoices` head carries the tabs "Facturen" (`/mijn/shillinq/salesInvoices`) and "Contract en afspraken" (`/mijn/pipelinq/contracts`)
- **WHEN** a client opens Facturen en contract
- **THEN** both tabs stand under the head and "Facturen" is the current one
- **WHEN** they press "Contract en afspraken"
- **THEN** the contracts page opens with the same tabs, "Contract en afspraken" current
- **AND** the menu still marks "Facturen en contract"

#### Scenario: A tab off the site
- **GIVEN** a head tab with `route: https://example.com` or without a label
- **THEN** the head draws no such tab
