## ADDED Requirements

### Requirement: A collection block may link to another page beside its heading

A collection block with `display: rows` MAY declare `headLink` with `label`, `page` (a page id) and, when the page belongs to another app than the block's, `app`. The portal MUST draw the label as a link beside the block's heading, to that page, when the resident is offered it; a click MUST open it inside the site. Without a label, or when the resident is not offered the page, the portal MUST draw the heading alone.

#### Scenario: A project's money links to the invoices
- **GIVEN** planninq's "Geld en subsidie" rows block with `headLink {label: Facturen, app: shillinq, page: salesInvoices}`
- **AND** a client who is offered shillinq's salesInvoices page
- **WHEN** the client opens Mijn project
- **THEN** "Facturen" stands beside the heading "Geld en subsidie"
- **AND** a click on it opens the client's invoices page
- @e2e exclude lookup and wiring covered by node tests/open-record.spec.mjs; the rendered card verified live on Mijn Zuidwaard (board zuidwaard/PtProject)

#### Scenario: A page the resident is not offered
- **GIVEN** the same block
- **AND** a resident who is not offered shillinq's salesInvoices page
- **WHEN** the page renders
- **THEN** the heading stands alone, without a link
- @e2e exclude covered by node tests/open-record.spec.mjs

