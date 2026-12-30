## ADDED Requirements

### Requirement: A document's status may show in its tone (REQ-CDO-016)
A status word of a documents source MAY name a tone (`neutral`, `success`, `warning`, `error` or
`info`). A row whose status has a tone MUST show the status word as a data badge in that tone. A
status without a tone, or with any other tone, MUST show as plain words. mijn-conduction's invoices
show paid as success, open as warning and overdue as error; its contracts show running and renewed as
success, ending as warning and ended as neutral. Board: conduction/PtDocuments.

#### Scenario: A paid invoice shows its status in the success tone
@e2e exclude render check in the conduction demo first; tests/own-record-list.spec.mjs covers the tones
- GIVEN Fatima's invoice CD-1 is paid and the invoices source names `paid` with tone success
- WHEN she opens Documenten
- THEN the row of CD-1 shows 'Betaald' as a badge in the success tone

#### Scenario: A status with an unknown tone stays plain words
@e2e exclude render check in the conduction demo first; tests/own-record-list.spec.mjs covers it
- GIVEN a source names the tone `orange` for the open status
- WHEN an open invoice shows in the table
- THEN its status reads 'Open' as plain words, without a badge
