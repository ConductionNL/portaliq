# Proposal: lindenmark-move-form

## Why

Boards frankendesk/PtForm and PtCheck (design-system main) draw Mijn Lindenmark's "Verhuizing doorgeven": a signed-in resident reports a move in four parts (Wie verhuist, Verhuisdatum, Nieuw adres, Bewijs van het adres), checks the answers with "Wijzig" links and a statement of truth, and lands on a confirmation with the case number and what happens now. The site's service page /verhuizing-doorgeven only linked to the overview, so the portal had no way to report a move. The confirmation page of a form stayed Dutch on the English page, because only `confirmationText` had a translation.

## What changes

- A form's `translations.<lang>` may carry `confirmation` (`title`, `body`, `next` with `title`/`text` per step); on a page in that language the confirmation page shows them.
- portaliq's part of the frankendesk example set gains the form (a buildiq registrationForm, four parts and the review) and its binding at /verhuizing-doorgeven/aanvragen; a submit files a dossiq case of case type `verhuizing-doorgeven` (dossiq package burgerzaken), found by its identifier, every answer in the case's `intakeAnswers`. Statement of truth required. Dutch, with English, French and German in `translations`. The portal gains `statementTexts.truth` in the words of board PtCheck.
- The site mijn-lindenmark gains the page /verhuizing-doorgeven/aanvragen (nl, en, fr, de) with the form; the service page's "Inloggen en de aanvraag starten" opens it.

## Out of scope

Board PtForm's aside with Bezig / Nog doen tags, the statement text in other languages (statementTexts is one language) (the form shows its own step progress), fields locked to register values with a source line, fetching the tenancy agreement from the landlord (the form asks the resident's choice and stores it), and the confirmation's "Naar uw zaak" link: later changes.
