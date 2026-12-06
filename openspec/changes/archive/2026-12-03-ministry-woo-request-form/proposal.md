# The ministry's Woo request form

## Why

Board rijkshuisstijl/PtForm draws a Woo request form on MijnOverheid (voorbeeld), the citizen portal of the ministry setup (workspace-demo part 3). The portal had no form: a resident could follow a case but not start one.

## What changes

- A choice field may declare `display: cards`: its options show as radio cards with an explanation under each, as the board draws the organisation choice. Generic: any form may use it.
- Configuration only for the ministry: a Buildiq registrationForm and a portalFormBinding in portaliq's part of the voorbeeldzaken example set (introduction, three steps, truth and privacy statements), on Dossiq's case type `woo-verzoek` version 2; the statement wording on the portal; a page `/woo-verzoek-indienen` in Dutch and English, linked from the connected organisations page.

## Out of scope

- The Overzicht button "Iets aanvragen of melden" (PtOverview): the overview's greeting block is contributed by an app, not set by the site.
- The board's third organisation, Gemeente Zuiddrecht, which sends the resident to Mijn Zuiddrecht: a choice that leaves the form is not a form option.
- An English form: forms have one language; the English page places the Dutch form with a note.
