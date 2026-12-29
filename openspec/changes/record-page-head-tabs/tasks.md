# Tasks: record-page-head-tabs

- [x] 1.1 Find where a record page draws its head and why AccountArea leaves the tabs out (`ownsHeading`).
  Found: AccountArea draws the tab row only when `!ownsHeading && !pageTitled`; `pageOwnsHeading` (src/site/pages/registry.js) is true for every record page with `record.heading: 'record'`. The record head is drawn in ContributionPage (`data-testid="record-head"`), so the row belongs there, right under it, reusing `countedTabs` and the `pq-account__tab` styles. `tab.current` matches the route on screen, which a record route never equals: a tab may name the record page it stands for (for example `"currentOn": "stackiq:environment"`), decided in 1.2.
- [x] 1.2 Draw the pageHeads `tabs` of a record page under its own head, nothing else from the entry (ContributionPage `recordTabs`, `data-testid="record-head-tabs"`); a tab's `currentOn` marks it current on a record page (`isCurrentOn` in pageHead.js, register and portal versions moved past main at merge time, now 0.273.0 and 0.154.0).
- [x] 1.3 Node spec for both scenarios (tabs shown, no entry means no row).
- [x] 1.4 mijn-commonground: `stackiq:environment` carries the tabs of `stackiq:clientEnvironments` (nl + en).
- [ ] 2.1 Render check on a stack at 1440 and 390 px.
