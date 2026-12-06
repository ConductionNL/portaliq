# An own-area button link looks like an own-area button

## Why
Board kvk/PtMessages draws "Naar de zaak" in the open message as the same square, 2px, #aa418c
outlined button as every other own-area button. The own-area button measures
(own-area-website-measures, task-rows-measures) are written for `.utrecht-button--*` only, so the
link variant `.utrecht-button-link--*` ("Naar de zaak", "Ga naar je zaak" on a message page, the
step-up and sign-in links) keeps the bridge's defaults: radius 8, 1px petrol, 700, 16px padding.
compdiff flags it on kvk-PtMessages with 7 property flags.

## What changes
- site-theme.css: the own-area button tokens also apply to `.utrecht-button-link--primary-action`
  and `.utrecht-button-link--secondary-action` inside `.pq-account`, including the opt-in plain face.
- Every fallback is the value `@utrecht/button-link-css` itself uses, so a theme that sets none
  of the tokens draws its button links exactly as before.

## Impact
Generic: any portal theme that sets the own-area button tokens gets matching button links. Only
the kvk set sets them today. No change for zuiddrecht, frankendesk or the other sets.
