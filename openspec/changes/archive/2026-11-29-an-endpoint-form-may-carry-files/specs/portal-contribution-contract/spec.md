## ADDED Requirements

### Requirement: An endpoint form may carry the files the resident adds

An `endpoint-forward` action that is no row action MAY declare `files: {field, max?, maxBytes?, label?}`, kept by the rules of REQ-RAF-001; `label`, at most 200 characters, MAY name the file input on a form or a row action and is dropped when blank or longer. A one-page form of such an action MUST offer a file input under its fields, labelled by `label` or "Bestanden toevoegen", MUST refuse before sending more than `max` files or a file over `maxBytes`, and MUST send the picked files multipart beside its fields, each as a part `<field>[]`. The forward MUST read the uploads only for an action that keeps the declaration, MUST answer 422 `too_many_files` or `file_too_large` before the audit and the forward, and MUST forward the whitelisted fields and the files as one multipart request. Without files the form and the forward MUST stay JSON.

#### Scenario: Milan adds a photo to his Monday
@e2e exclude component and controller behaviour, covered by `node --test tests/endpoint-form-carries-files.spec.mjs` and PHPUnit `ContributionControllerTest::testAnEndpointFormForwardsItsFileMultipart`; live check is task T3
- GIVEN learniq's `writeHourDay` with `files: {field: photo, max: 1, label: "Foto toevoegen"}`
- WHEN Milan writes Monday 5 October, adds `bord.jpg` under "Foto toevoegen" and saves the day
- THEN learniq receives the day's fields and `bord.jpg` as the part `photo[]` in one request

#### Scenario: Two photos where one is allowed
@e2e exclude covered by PHPUnit `ContributionControllerTest::testAnEndpointFormRefusesTooManyFilesBeforeTheForward` and the node test
- GIVEN the same form
- WHEN two files are posted to the forward
- THEN the answer is 422 `too_many_files`, and nothing is audited or forwarded

#### Scenario: A day without a photo
@e2e exclude covered by the node test
- GIVEN the same form
- WHEN Milan saves a day without a photo
- THEN the forward is the JSON body of its fields, as before
