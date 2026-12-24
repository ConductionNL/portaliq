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

### Requirement: A page head may say what holds for every own row

A head row MAY carry an `every` rule: a `field`, up to ten `values`, a placeholder name `as` and a
`word` (per language under `words`). When the collection has own rows and every row holds one of the
values in the field, the site MUST fill the placeholder `as` with the word in the page language;
otherwise the placeholder is empty. The server MUST leave out a rule without a well-formed field and
name, a value or a word. `filledTitle` and `filledLede` MAY each be a list of up to three templates,
tried in order: an alternative counts when every sentence of it filled, and the last one also counts
in part.

#### Scenario: Board commonground/PtInvoices, alles betaald
- **GIVEN** the invoices head with `filledTitle` ["€ {valuePerInterval} per maand, {allPaid}", "€ {valuePerInterval} per maand"] and a row of shillinq salesInvoices with `every` {field: lifecycleState, values: [paid], as: allPaid, word: "alles betaald"}
- **WHEN** every own invoice is paid
- **THEN** the h1 reads "€ 1.340 per maand, alles betaald"
- **WHEN** one invoice is still open
- **THEN** the h1 reads "€ 1.340 per maand"

### Requirement: A page head may fill its eyebrow from the visitor's own rows

A page head with `rows` MAY carry a template under `filledEyebrow` (per language under
`translations`, one template or a list of up to three), filled as `filledTitle` is. The server MUST
keep it as it keeps the other templates. A filled eyebrow MUST replace the plain eyebrow, with
`{organisationName}` filled as in the plain one; without one the plain eyebrow stays.

#### Scenario: Board conduction/PtEnvironment, the environment's address
- **GIVEN** Mijn Conduction's `stackiq:clientEnvironments` head with `filledEyebrow` "Omgeving · {host}", eyebrow "Omgeving · {organisationName}" and a row of stackiq clientEnvironments
- **AND** the client's environment is at zuiddrecht.conduction.cloud
- **WHEN** the client opens Omgeving
- **THEN** the eyebrow reads "Omgeving · zuiddrecht.conduction.cloud"

#### Scenario: No environment yet
- **GIVEN** the same head and a client without an environment row
- **THEN** the eyebrow reads "Omgeving · " followed by the client's organisation name
