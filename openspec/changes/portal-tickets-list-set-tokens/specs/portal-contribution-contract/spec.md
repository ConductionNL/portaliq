## ADDED Requirements

### Requirement: A site's tokens may draw the tickets list's side column, search field and initials badge

A page with a side column MUST read the column's width from `--nldesign-website-page-aside-width`. A collection table's search field MUST draw the icon in `--nldesign-website-search-icon` and start its text at `--nldesign-website-search-padding-inline-start`. A person cell's initials badge MUST read its size from `--nldesign-website-table-initials-size` and its corner from `--nldesign-website-table-initials-radius`. With none of them set, the page, the field and the badge MUST look as they did before.

#### Scenario: conduction/PtTickets
- GIVEN the mijn-conduction tokens give these values
- WHEN /mijn/pipelinq/organisationRequests is opened signed in at 1440 px
- THEN the side cards are 340 px wide, the search field has its magnifier, the initials badges are 32 px squares and the priority pill reads 11 px mono
- @e2e exclude covered by tests/ticket-list-set-tokens.spec.mjs (node) until the signed-in render is measured

#### Scenario: A set that gives none of them
- GIVEN a site without these tokens
- WHEN the same page is opened
- THEN the columns are 2:1, the search field is plain and the badges are 1.75rem circles
- @e2e exclude covered by tests/ticket-list-set-tokens.spec.mjs (node)
