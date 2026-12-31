## ADDED Requirements

### Requirement: A site form may post to an allowed remote endpoint (REQ-LFE-004)

A site form's destination MAY name a remote instance by a name the administrator allowed. Portaliq SHALL post the mapped answers to that instance server side, through Nextcloud's HTTP client, with an Idempotency-Key and a short timeout. The browser SHALL make no cross-origin request. The allowlist of remote names and their https base addresses SHALL live in portaliq's admin settings, never in a site definition.

#### Scenario: The visitor asks for access

- GIVEN the page "Toegang tot de demo aanvragen" on zuiddrecht.nl
- WHEN a visitor fills name, e-mail address, organisation, role and why they want to see the demo, and presses "Aanvraag versturen"
- THEN the site shows a confirmation in "u" form ("Bedankt voor uw aanvraag. Wij nemen binnen twee werkdagen contact met u op."), and a lead exists in pipelinq on Conduction's instance

#### Scenario: A form may post to an allowed endpoint on another instance, server side

- GIVEN an administrator has allowed a remote destination base address in portaliq's admin settings
- WHEN a site form names that remote destination and the visitor submits
- THEN portaliq posts the mapped fields server side with an Idempotency-Key and shows the confirmation on 201
- AND the browser makes no cross-origin request

#### Scenario: A destination that is not allowed is refused

- GIVEN a site form naming a remote that is not on the admin allowlist
- WHEN the site is installed or the form is submitted
- THEN the form is refused with a clear finding, and nothing is posted

#### Scenario: The other side is down

- GIVEN the remote endpoint answers an error or times out
- WHEN the visitor submits
- THEN the site says the request could not be sent and offers the contact address
- AND the failure is logged in the submit failure log
- AND nothing the visitor typed is lost from the form

#### Scenario: Spam protection

- GIVEN the form
- THEN it carries a honeypot field and the anonymous rate limit of the other site forms
