# portal-form-statements Specification

## Purpose
A form on the portal can open with an introduction page, asks for the required
statements (truth, privacy) before it is sent and records them with their text
version and time, and ends on the confirmation page and mail its binding
declares. Boards FormStart, WooRequestReview and WooRequestSent. Created by the
archived change form-statements-intro-and-confirmation-mail.

## Requirements

### Requirement: A form can open with an introduction page (REQ-FCI-001)

A binding with `intro` SHALL show an introduction page before step 1 with its lead, its "Voordat u begint" blocks, the ways to continue the binding allows, and "Start". A binding without `intro` SHALL open at step 1.

#### Scenario: Reading before starting
- **WHEN** a resident opens /aanvragen/woo-verzoek on a binding with an introduction
- **THEN** she sees "Voordat u begint" and "Hoe wilt u verdergaan?", and "Start" opens step 1

### Requirement: Required statements are accepted before sending (REQ-FCI-002)

The review step SHALL show a block "Verklaringen" with the statement of truth and the privacy consent the binding enables, unchecked. The server MUST refuse a submission without each required statement, and SHALL record per statement the key, the text version and the time it was accepted.

#### Scenario: Forgetting the privacy consent
- **WHEN** the resident presses "Versturen" with only the statement of truth ticked
- **THEN** the error summary names the privacy statement and nothing is sent

#### Scenario: The record
- **WHEN** a submission with both statements is accepted
- **THEN** it holds both statements with their text version and time

### Requirement: The confirmation page and mail follow the form's settings (REQ-FCI-003)

After a submission the confirmation page SHALL show the binding's title, its body with the reference and the decision date filled in, the steps that follow, a PDF of the request and, for a signed-in resident, "Naar mijn zaken". When `confirmationMail.enabled`, the portal SHALL send one mail to the form's e-mail answer with the reference, a summary of the visible answers and the PDF, and the page SHALL say where it went. The summary MUST NOT contain file contents, signatures or a BSN. A refused mail SHALL mark the submission "Bevestiging mislukt".

#### Scenario: Mail with a summary
- **WHEN** Sanne sends a Woo request with sanne.devries@example.nl
- **THEN** she gets one mail with WOO-2026-4F7Q2D, her answers and the PDF, and the page says "Wij hebben een bevestiging gestuurd naar sanne.devries@example.nl"

#### Scenario: A full mailbox
- **WHEN** the mail server refuses the confirmation
- **THEN** PtSubmissions lists the submission under "Bevestiging mislukt"
- @e2e exclude covered in part by tests/Unit/Service/Intake/FormConfirmationMailerTest.php::testEachSendIsLoggedAsDeliveredOrFailed (phpunit): a refused send is logged as failed; the PtSubmissions listing under "Bevestiging mislukt" is not asserted

#### Scenario: No decision date
- **WHEN** the case type gives no decision date
- **THEN** the sentence about the decision date is left out

### Requirement: The confirmation page opens the case the submission became (REQ-FCI-004)

When a signed-in resident's submission becomes a record in one of that resident's own case collections (the form's destination register and schema), the submit answer SHALL name it as `caseLink` (`app`, `collection`, `id`) and the confirmation page SHALL show "Naar uw zaak" as its primary button, opening Mijn zaken on that case, and "Naar het overzicht" beside it (board frankendesk/PtCheck). Without a signed-in subject or such a collection the page SHALL keep "Naar mijn zaken". The link opens the case through the resident's own scoped read, so it opens nothing they may not see.

#### Scenario: A move filed as a case
- **WHEN** Noor sends "Verhuizing doorgeven" on Mijn Lindenmark and dossiq files case LM-2026-00872
- **THEN** the confirmation shows "Naar uw zaak", which opens LM-2026-00872 under Mijn zaken, and "Naar het overzicht"
- @e2e exclude covered by tests/form-confirmation-case-link.spec.mjs 'Naar uw zaak opens Mijn zaken on that case' and 'the words, in Dutch and English, as the board' (node)

#### Scenario: An anonymous request
- **WHEN** a visitor who is not signed in sends a form
- **THEN** the answer carries no `caseLink` and the page shows neither button
- @e2e exclude covered in part by tests/form-statements.spec.mjs 'the confirmation offers "Naar mijn zaken" to a signed-in resident only' (node): a guest gets no link; that the answer carries no `caseLink` for an anonymous send is not asserted
