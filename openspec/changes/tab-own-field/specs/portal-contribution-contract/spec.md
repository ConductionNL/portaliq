## ADDED Requirements

### Requirement: A tab may read its own field

A tab of a collection table MAY declare its own `field`, a plain field name.
The portal SHALL then read that field, in place of the tabs' `field`, to decide
which rows the tab holds, for the rows it shows, its count and its part of the
counted line. A tab without a valid own field SHALL read the tabs' field.

#### Scenario: Outages beside the status tabs

- **GIVEN** tickets tabs on `status` (Open, Wacht op jou, Gesloten) and a tab Storingen en onderhoud with `field: requestType` and `in: [storing]`
- **WHEN** the page has loaded two open tickets, one of them an outage
- **THEN** Open counts 2 and Storingen en onderhoud counts 1

#### Scenario: A bad own field

- **GIVEN** a tab with `field: agreement.state`
- **WHEN** the layout is read
- **THEN** the tab keeps no own field and reads the tabs' field
