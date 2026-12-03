## ADDED Requirements

### Requirement: A binding may stamp values from the signed-in account

A portal form binding MAY declare `destination.fromAccount`, a map of destination
property to a dotted path in the signed-in account. At submit the server MUST
write each value it finds as a fixed value of the destination, and MUST NOT
take it from the visitor's answers. An anonymous submit or a missing path MUST
stamp nothing.

#### Scenario: A business moves its own registration

- GIVEN a business account with claims.portaliq.kvkNumber 90001234
- AND a binding with fromAccount {kvkNummer: claims.portaliq.kvkNumber}
- WHEN the business submits the form
- THEN the created object carries kvkNummer 90001234

#### Scenario: An anonymous visitor

- GIVEN the same binding
- WHEN a visitor without an account submits
- THEN no kvkNummer is stamped
