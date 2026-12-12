# Proposal: form-step-zero-beside-cards

## Why

Board rijkshuisstijl/PtForm draws MijnOverheid (voorbeeld)'s Woo request at step 0 "Voordat u
begint": a numbered step line from 0, the organisation as radio cards, "Goed om te weten", the two
statements (as Esther van Dam, the privacy statement as a link), "Start: uw verzoek" and "Terug naar
het overzicht", with four cards beside the form. The site drew a one-column introduction page with a
Start button, the organisation on step 1 and the statements on the review.

## What changes

- portalFormBinding 0.11.0: `progress: line`, `progressFrom`, `aside`, `stepButtons`, `helpLink`, and
  a statement's `step`. portal 0.95.0: a statement wording's `links` and `translations`, `{name}`.
  Register 0.211.0 (written as 0.210.0, moved past development's 0.210.0 at merge). All additive: a binding without them draws as before.
- The intake form renders them (FormStepLine, FormAside, LinkedText, StatementsBlock); the server
  carries them and the resident's own name for `{name}`.
- Configuration: the voorbeeldzaken Woo form gets a step 0 with the organisation and the note; the
  binding the line, the cards, the step buttons and the statements on step 0 (nl + en); the site the
  page lead, the trail Overzicht > Iets aanvragen of melden, and the statement wording with links.

## Impact

portaliq only. Not built: the board's third organisation, Gemeente Zuiddrecht, "u gaat verder op Mijn
Zuiddrecht" (a choice that refers to another portal; the Zuiddrecht portal is out of scope).
