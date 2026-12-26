# site-mijn-omgeving Delta: greeting-status-line

## ADDED Requirements

### Requirement: A greeting says a status line from the client's rows

A greeting block MAY declare `statusLine`: at most three sentences, each a list of at most four clauses. A clause names a `source` as a key figure does (with `where`), MAY name `inMonth`, a date field that keeps only the rows whose date falls in the current month, and lists `when` rules in the shape of a figure's `stateRules` (figure-state-from-value): a `state`, per language in `states`, said while the clause's number is `from` or more and `below` the other bound; `{count}` in the state is that number. The server MUST drop a clause without a source or a rule with a state and a sentence without a clause. The site MUST read each source once, MUST say each clause as the text of its first rule that holds and MUST say nothing for a clause whose rows are unknown, could not be read or match no rule. It MUST join a sentence's clauses as a list, capitalise and close it (Dutch writes a leading "één" as "Eén"), and MUST show the sentences after the portal's own line under the greeting.

#### Scenario: Fatima's environment runs and two things wait on her
- GIVEN mijn-conduction's greeting declares the environment, tickets and invoices clauses
- WHEN the mean uptime is 99,96%, one open ticket waits on the client and one issued invoice falls due this month
- THEN the line under the greeting reads "Je omgeving draait. Eén ticket wacht op je antwoord en één factuur vervalt deze maand."
- @e2e exclude covered by `node --test tests/mijn-figure-states.spec.mjs`

#### Scenario: A source that cannot be read says nothing
- GIVEN the availability collection cannot be read and two tickets wait on the client
- WHEN the overview opens
- THEN the line reads "2 tickets wachten op je antwoord."
- @e2e exclude covered by `node --test tests/mijn-figure-states.spec.mjs`
