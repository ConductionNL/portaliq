# portal-contribution-contract: a detail field names an account and its holder

## ADDED Requirements

### Requirement: A detail field may read as an account number and name other fields of its record

A `fieldConfigs` entry MAY carry `format: iban`; the normaliser MUST keep it, and the site MUST write
the value in groups of four characters, upper case, as a bank writes an account number. A `template`
MAY name other fields of the same record as `{field}` beside `{value}`; the detail card MUST fill
each from the record, and when one of them has no value it MUST show the formatted value alone,
without the template's words.

#### Scenario: board zuidwaard/PtAccount, the refund account
- **GIVEN** shillinq's `myBilling` declares `fieldConfigs.iban: {label: "Rekening voor terugbetalingen", format: "iban", template: "{value} · {ibanHolder}"}`
- **AND** Wilma's debtor holds `iban: NL98BANK0000123456` and `ibanHolder: W. Brands`
- **WHEN** Wilma opens Mijn gegevens
- **THEN** she reads "Rekening voor terugbetalingen: NL98 BANK 0000 1234 56 · W. Brands"
- @e2e exclude rendering pinned by `tests/detail-field-account.spec.mjs`; live check recorded in the change's tasks

#### Scenario: no name on the account
- **GIVEN** the same declaration and a debtor without `ibanHolder`
- **WHEN** the card is drawn
- **THEN** it reads "NL98 BANK 0000 1234 56"
- @e2e exclude pinned by `tests/detail-field-account.spec.mjs`
