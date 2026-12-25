## ADDED Requirements

### Requirement: A set may draw its tables smaller than its text

On a site with a designed header, a collection table SHALL take its text size
from the portal token `--nldesign-website-table-font-size` when the portal sets
it, and SHALL keep 1.0625rem when it does not.

#### Scenario: The invoices of a commonground client
- **GIVEN** mijn-commonground sets `--nldesign-website-table-font-size` to 0.875rem
- **WHEN** a client opens the invoices page
- **THEN** the invoice cells read 14px while the page text stays 17px

#### Scenario: A portal without the token
- **GIVEN** mijn-conduction does not set the token
- **WHEN** a client opens a table page
- **THEN** the cells read 1.0625rem as before
