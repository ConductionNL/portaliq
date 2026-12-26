# client-environment-status Specification

**Status**: in-progress
**Scope**: portaliq
**OpenSpec changes**:

- [fact-from-second-source](../../changes/archive/2026-12-26-fact-from-second-source/)

## Requirements

### Requirement: A fact may be read from the newest row of a second collection

A fact of the facts widget MAY declare `from`, a second source with an `app`
and a `collection`. The portal SHALL read that fact from the newest of the
visitor's own rows of that collection, the row whose `field` holds the
greatest value, through the same subject-scoped read as the widget's own row,
and SHALL read each second source once per widget. While the second source is
unknown or cannot be read the fact SHALL draw nothing. A fact MAY declare
`chip`, a field of the same row, drawn after the value in the words of the
collection's `valueLabels` for that field (else the value itself) and in the
tone `chipTones` names for the value (else neutral). A fact MAY declare a
`prefix` (per language in `prefixes`) written before a non-empty value, and
`render` MAY be `month` or `shortDate`.

#### Scenario: The newest invoice beside the contract

- **GIVEN** a contract card whose fact "Laatste factuur" reads `invoiceDate` as a month from shillinq `salesInvoices`, with `chip: lifecycleState` and `chipTones: {paid: success}`
- **AND** the visitor's invoices of 1 October (overdue), 1 November (paid) and 1 December 2026 (paid)
- **WHEN** the card shows
- **THEN** it reads "Laatste factuur  december 2026" with the chip "Betaald" in the success tone

#### Scenario: The second source is unknown

- **GIVEN** the same card while the invoices cannot be read
- **WHEN** the card shows
- **THEN** the other facts show and "Laatste factuur" is left out

#### Scenario: A signed agreement

- **GIVEN** a fact on `processingAgreementSignedOn` with `render: shortDate` and `prefix: getekend`
- **WHEN** the agreement was signed on 3 March 2026
- **THEN** it reads "getekend 3 mrt 2026"
