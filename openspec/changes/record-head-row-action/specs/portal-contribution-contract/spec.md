## ADDED Requirements

### Requirement: A record head button may run a row action on the open record

A record head button SHALL also be drawn when its `action` names a row action
of the open record's collection that the record offers: an update or endpoint
action whose `rowWhen` the record meets. Pressing it SHALL run that action on
the open record as the record's row button would. A record read under a
mandate SHALL offer no row action to its head, and a record that does not
meet the action's `rowWhen` SHALL draw no such button.

#### Scenario: A ticket that is being handled

- **GIVEN** a ticket head with a button for `resolveRequest`, offered while the status is `in_progress` or `awaiting_customer`
- **WHEN** the open ticket waits on the customer
- **THEN** the head draws "Zet op opgelost" and pressing it opens the action's step under the head

#### Scenario: A resolved ticket

- **GIVEN** the same head
- **WHEN** the open ticket is resolved
- **THEN** the head draws no such button
- @e2e exclude covered by tests/record-head.spec.mjs 'head buttons: a row action the open record offers runs on the record (board conduction/PtTicket "Zet op opgelost")' (node)
