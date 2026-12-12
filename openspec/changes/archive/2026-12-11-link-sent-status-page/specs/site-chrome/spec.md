## ADDED Requirements

### Requirement: The portal may show a status page after a sign-in link is asked for

A portal MAY write `authentication.signInPage.linkSent` (and per language under
`translations.<lang>.signInPage.linkSent`): a heading, an intro, numbered steps, help when no mail
comes, a card (title, a sent line that may name `{time}`, the resend labels, the way to another
address, a note), tiles with one link each and a line for staff. The content API MUST serve it only
when it has a heading and a card title, as plain text, with a link only when it can be followed and at
most six steps or tiles. After the e-mail link form was answered, the site MUST show this page in
place of the page, under the trail Home › Log in, with the address the visitor typed and the time it
was asked for. It MUST be the same page for a known and an unknown address (REQ-IWI-007). Sending
again MUST stay disabled for a minute after each request, its label counting down the wait. "Another
e-mail address" and any navigation MUST leave the page. A portal that writes no `linkSent` keeps the
one sentence under the form.

#### Scenario: Mijn Zuidwaard after "Stuur mij een inloglink"
@e2e exclude Node tests/email-link-sent.spec.mjs; board zuidwaard/PtSignIn
- GIVEN Mijn Zuidwaard with the e-mail link switched on
- WHEN a visitor types w.brands@voorbeeld.nl on the start page and asks for a link at 09:41
- THEN the page reads "Kijk in je mail" with three steps and "Geen mail?", the card "Inloglink gestuurd"
  shows w.brands@voorbeeld.nl and "verstuurd vandaag om 09:41 · de link werkt 15 minuten en één keer"
- AND the button reads "Opnieuw sturen kan over 0:48" twelve seconds later, disabled, and "Opnieuw
  sturen" after a minute

#### Scenario: A portal without the page
@e2e exclude PHPUnit tests/Unit/Service/Cms/PortalLinkSentTextTest.php
- GIVEN a portal whose `linkSent` has no heading or no card title
- WHEN `/api/content/site` is read
- THEN it carries no `linkSent`, and the form keeps its one sentence
