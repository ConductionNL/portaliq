# site-mijn-omgeving Delta: figure-state-from-data

## ADDED Requirements

### Requirement: A figure names its state from its own rows

A key figure MAY declare `stateTone`, one of neutral, success, info, attention or warning, for its own `state`, and `stateWhen`, an ordered list of at most ten rules. A rule names a `state` (per language in `states`), MAY name a `tone`, and MAY test the figure's number (`atLeast`, `atMost`: the count, the folded sum or mean, or the first row's field) and whether some row the figure counts has a field, dotted to read inside an object, with one of the `in` values. The server MUST drop a rule without a state, an unknown tone, a bound that is not a number and a `some` without a field or values. The site MUST show the state of the first rule whose tests all hold, a rule without a test always holding; without one it MUST show the figure's own `state` and `stateTone`; while the figure shows its empty value it MUST show no state. The state's mark MUST take the colour of its tone.

#### Scenario: The open tickets are within the agreement
- GIVEN the tickets figure counts open tickets and declares "Buiten afspraak" for some `agreement.state` breached, then "Binnen afspraak" from 1
- WHEN the client has two open tickets on track and one closed breached ticket
- THEN the figure reads 2 with the state "Binnen afspraak" and its info mark
- @e2e exclude covered by `node --test tests/mijn-figure-states.spec.mjs`

#### Scenario: The uptime falls below the agreement
- GIVEN the uptime figure declares "Alles werkt" from 99.5 and "Let op" without a test
- WHEN the mean uptime is 98.95
- THEN the state reads "Let op" with the attention mark
- @e2e exclude covered by `node --test tests/mijn-figure-states.spec.mjs`

#### Scenario: An empty figure vouches for nothing
- GIVEN a figure with state rules whose source could not be read
- WHEN the overview shows it
- THEN it shows its empty value and no state
- @e2e exclude covered by `node --test tests/mijn-figure-states.spec.mjs`

### Requirement: A greeting says a status line from the client's rows

A greeting block MAY declare `statusLine`: at most three sentences, each a list of at most four clauses. A clause names a `source` as a key figure does (with `where`), MAY name `inMonth`, a date field that keeps only the rows whose date falls in the current month, and lists `when` rules that each name a `text` (per language in `texts`) and the tests of a figure's `stateWhen`; `{count}` in the text is the number the rules tested. The server MUST drop a clause without a source or a worded rule and a sentence without a clause. The site MUST read each source once, MUST say each clause as the text of its first rule that holds and MUST say nothing for a clause whose rows are unknown, could not be read or match no rule. It MUST join a sentence's clauses as a list, capitalise and close it (Dutch writes a leading "één" as "Eén"), and MUST show the sentences after the portal's own line under the greeting.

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
