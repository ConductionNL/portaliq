# Proposal: zuidwaard-quote-form

## Why

Board zuidwaard/PtQuote (design-system#1358) draws Mijn Zuidwaard's "Offerte aanvragen": a visitor without an account says what they want a quote for, how the home is heated now, an optional note and two ticks (the ISDE grant, the yield estimate), with "Goed om te weten" under the questions and an aside beside the form. The site's page only told the visitor to call or mail. The form renderer had no plain radio list, no single tick and no visible step note.

## What changes

- A choice field may declare `display: radios`: a fieldset with one radio button per option.
- A field may be `type: checkbox`: one tick, its label the sentence beside the box; the server stores it as a boolean, the review shows "Ja", the confirmation mail leaves an unticked box out.
- A step's `note` may carry `items` and is now shown under the step's questions.
- portaliq's part of the Zuidwaard example set gains the form (a buildiq registrationForm, four steps) and its binding at /offerte-aanvragen; a submit files a pipelinq lead in the pipeline Verkoop installaties, stage Nieuw, with every answer in the lead's `intakeAnswers` (pipelinq declares it).
- The site's /offerte-aanvragen page (nl, en) places the form beside the board's aside: Dit heb je nodig, En dan?, Al klant bij Zuidwaard? with the sign-in link, Liever bellen?.

## Out of scope

Board PtFault (signed in, the client's installations as the choice) is a later change. The form is Dutch on the English page too.
