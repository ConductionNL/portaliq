## ADDED Requirements

### Requirement: A clause may name the earliest date of its rows

A status-line clause MAY name `earliest`, a date field of its rows. The placeholder `{earliest}` in the
state of its rule SHALL be the earliest date that field holds among the rows the clause counts (after its
`where` and `inMonth`), written as day and month in the page language. A state that names `{earliest}`
SHALL say nothing when no counted row holds a date in that field.

#### Scenario: One open invoice

- **GIVEN** a clause over salesInvoices where lifecycleState is issued or overdue, `earliest: dueDate`, and the rule "één factuur open, betaal voor {earliest}" from 1 below 2
- **AND** one issued invoice due 2027-01-05 and one paid invoice
- **WHEN** the clause is said on a Dutch page
- **THEN** it says "één factuur open, betaal voor 5 januari"

#### Scenario: Several open invoices

- **GIVEN** the same clause with the rule "{count} facturen open, betaal de eerste voor {earliest}" from 2
- **AND** three open invoices due 2027-01-20, 2026-12-30 and 2027-01-05
- **WHEN** the clause is said on a Dutch page
- **THEN** it says "3 facturen open, betaal de eerste voor 30 december"

#### Scenario: No day to name

- **GIVEN** the same clause and one open invoice without a due date
- **WHEN** the clause is said
- **THEN** it says nothing

### Requirement: A clause may name its value, the year and this year's rows

A status-line clause MAY name `inYear`, a date field; only rows whose date falls in the current year SHALL
count. In the state of its rule, `{value}` SHALL be the clause's figure written as a key figure writes it
(its prefix, aggregate and decimals) and `{year}` the current year. A state that names `{value}` SHALL say
nothing when the figure is not known.

#### Scenario: The yearly total

- **GIVEN** a clause over salesInvoices that sums netAmount with prefix "€ " and 2 decimals, `inYear: invoiceDate`, and the rule "facturen {year} · totaal {value} zonder btw" from 0.01
- **AND** invoices of 3490 (issued) and 3490 (paid) dated 2026, one of 9999 dated 2025 and a draft
- **WHEN** the clause is said on a Dutch page in 2026
- **THEN** it says "facturen 2026 · totaal € 6.980,00 zonder btw"

### Requirement: A heading may be said from the visitor's own rows

A heading or a paragraph MAY carry `state`, one clause in the shape of a status-line clause. Signed in, the heading SHALL
read the clause's collection when the visitor's contributions declare it and SHALL show the clause's words,
first letter capitalised (Dutch "Eén", not "Één"), when a rule holds. Signed out, while the rows are unknown, when the read fails or
when no rule holds, it SHALL show its `text`. The grid SHALL hand the shell's signed-in data only to a
heading or paragraph that carries a state.

#### Scenario: The invoices page heading

- **GIVEN** mijn-conduction's invoices page and a signed-in client with one open invoice due 5 January
- **WHEN** the page is opened in Dutch
- **THEN** its h1 reads "Eén factuur open, betaal voor 5 januari"

#### Scenario: Signed out or not yet read

- **GIVEN** the same heading
- **WHEN** nobody is signed in, or the invoices are not read yet
- **THEN** the h1 reads "Facturen"

#### Scenario: The payment term line

- **GIVEN** mijn-conduction's invoices page and a client whose myBilling paymentTermDays is 30
- **WHEN** the page is opened in Dutch
- **THEN** the lead paragraph reads "Je betaaltermijn is 30 dagen, zo afgesproken in je contract. De standaard bij Conduction is 14 dagen."
- **AND** with 14 days it reads "Je betaaltermijn is 14 dagen, de standaard bij Conduction."
