## ADDED Requirements

### Requirement: The documents page lists every document the client has in one table (REQ-CDO-001)

The documents page MUST list the signed-in client's own rows of every collection the site names in
one table, newest first, each with its title, the folder it sits in, its date and, when the site
names a word for it, its status. Each collection MUST be read through the visitor's own
subject-scoped reads; a collection the visitor's contributions do not declare MUST be skipped. A
signed-out visitor MUST see a sign-in prompt and nothing MUST be read. Board:
conduction/PtDocuments ('Alle documenten').

#### Scenario: Contracts and invoices in one table
@e2e exclude render check in the conduction demo first; the unit specs cover the order and the scope
- GIVEN Gemeente Zuiddrecht has a contract started on 14 March 2024 and an invoice of 1 December 2026
- WHEN Fatima opens Documenten
- THEN the table shows the invoice first, then the contract, each with its folder and date

#### Scenario: A row of another organisation is never listed
@e2e exclude render check in the conduction demo first; the unit specs cover the order and the scope
- GIVEN another organisation has an invoice in shillinq
- WHEN Fatima opens Documenten
- THEN that invoice is not in the table, because the scoped read never answers it

### Requirement: A folder without a source stays off the page (REQ-CDO-002)

A folder the board draws but no app holds for the client MUST NOT be shown, neither in the 'Mappen'
card nor as rows or placeholders in the table. A request for a missing document MUST go through a
ticket, as the card's note says.

#### Scenario: No SLA folder while nothing holds the SLA
@e2e exclude render check in the conduction demo first; the unit specs cover the order and the scope
- GIVEN no app holds an SLA document for Gemeente Zuiddrecht
- WHEN Fatima opens Documenten
- THEN the 'Mappen' card shows Alles, Contracten and Facturen only
