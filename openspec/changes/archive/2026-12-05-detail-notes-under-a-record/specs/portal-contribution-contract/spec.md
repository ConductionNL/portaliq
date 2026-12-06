## ADDED Requirements

### Requirement: A collection may close a record's card with notes

A collection MAY declare `detailNotes`: at most four entries, each a `textTemplate` of at most 1000 characters, an optional `label` (heading) of at most 200 characters and optionally a `where` of a `field` and a list of string `values`. A place in the text is `{field}` or `{field:render}`, with render one of `text`, `currency`, `date` or `iban`. The normaliser MUST keep a note only when every place names a field the collection projects (any field, when it projects none) in a known render, MUST drop a note whose `where` holds no field or no value, and MUST drop the key when none is left. Under the record's card the site MUST show each note whose `where.field` holds one of `where.values` (every note without a `where`) as its heading and its text with the places filled from the record (an amount in euros, a date in the reader's notation, an account number in groups of four), and MUST leave a note out when one of its places has no value.

#### Scenario: an open invoice in Mijn Zuidwaard says how to transfer it
- GIVEN shillinq's salesInvoices declares the note "Rather transfer it yourself?" with "Transfer {grossAmount:currency} to {paymentAccountId:iban} in the name of {paymentAccountName}, quoting {invoiceNumber}. ..." where `lifecycleState` is issued or overdue
- WHEN Wilma Brands opens her open thermostat invoice of € 185 in Facturen
- THEN under its card she reads "Liever zelf overmaken?" and "Maak € 185,00 over naar NL12 BANK 0123 4567 89 op naam van Zuidwaard Installatietechniek B.V., onder vermelding van ...", as board zuidwaard/PtInvoices draws it; her paid down payment shows no such note
- @e2e exclude pinned by `tests/detail-notes.spec.mjs` and `CollectionDetailNotesKeyTest`; checked live on Nextcloud 34 + PostgreSQL 16

