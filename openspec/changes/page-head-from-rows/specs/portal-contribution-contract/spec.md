## ADDED Requirements

### Requirement: A page head may fill its title and lede from the visitor's own rows

A page head of `pageHeads` MAY name up to three collections under `rows`, each an `app` and a
`collection` id of that app's contribution, and templates with `{field}` placeholders under
`filledTitle` and `filledLede` (per language under `translations`). The server MUST keep only rows
whose ids are well formed, at most three. The site MUST read the first row of the visitor's own data
of each collection through the subject-scoped api, an earlier collection winning a field both carry,
and MUST fill each template sentence by sentence, leaving out whole a sentence that names an empty
field. A filled title MUST replace the page's menu label as its h1; without one the label stays. A
filled lede MUST replace the plain lede; without one the plain lede stays. A collection the visitor
has no contribution for, or a read that fails, MUST fill nothing.

#### Scenario: Board commonground/PtInvoices, the amount and the billing e-mail
- **GIVEN** Mijn commonground.nu's `shillinq:salesInvoices` head with `filledTitle` "€ {valuePerInterval} per maand", `filledLede` "... en pdf, naar {email}." and rows clientOrganisation and clientContracts of pipelinq
- **AND** the client's contract costs 1340 per month and its organisation's e-mail is crediteuren@noorderwaard.nl
- **WHEN** the client opens Facturen en contract
- **THEN** the h1 reads "€ 1.340 per maand" under the eyebrow "Facturen en contract"
- **AND** the lede ends with "naar crediteuren@noorderwaard.nl."

#### Scenario: No contract yet
- **GIVEN** the same head and a client without a contract row
- **THEN** the h1 reads the menu label "Facturen"
