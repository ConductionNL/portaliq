## MODIFIED Requirements

### Requirement: A portal's own words reach what an app writes on its pages (REQ-PTX-002)

The site MUST also apply the portal's `texts` for the page language (the full code, else its base
language) to the words an app writes on the blocks of its contributed pages: a block's `label`,
`groupHeading` and `groupLead`, keyed by the text exactly as the app sent it in that language. Text
the portal does not name, and every block of a portal without `texts`, MUST keep the app's words.
The contribution itself MUST NOT be changed.

The portal's own words MUST also reach the actions an app contributes: an action's `label`,
`submitLabel` and `successMessage`, and the `label` and `help` of its field configs, keyed the same
way. A text the portal has no words for MUST stay as the app sent it, and the app's own object MUST
NOT be changed.

#### Scenario: A je-portal shows the case app's overview
- GIVEN Mijn KVK, which says "je", with `texts.nl` giving "Wat u nog moet doen" as "Wat je nog moet doen" and "Lopende zaken van uw bedrijf" as "Lopende zaken van je bedrijf"
- AND the case app's overview page whose blocks are labelled "Wat u nog moet doen" and "Lopende zaken van uw bedrijf"
- WHEN Fenna reads her overview in Dutch
- THEN the headings read "Wat je nog moet doen" and "Lopende zaken van je bedrijf"
- AND in English, where the portal names no such text, the app's own words stay
- @e2e exclude covered by tests/portal-texts.spec.mjs 'the own area's strings follow the portal's words too, and a je-portal writes no u' (node)

#### Scenario: The ticket reply reads in English
@e2e exclude covered by tests/portal-texts.spec.mjs (node): an action with label 'Reageren' and a field 'Bijlage' with its help text reads the English words from Mijn Conduction's texts

- GIVEN a ticket page opened with `lang=en` in Mijn Conduction
- WHEN its Details card and reply form are read
- THEN the button reads "Reply" and the attachment field reads "Attachment" with its hint in English

#### Scenario: Dutch is unchanged
@e2e exclude covered by tests/portal-texts.spec.mjs (node): on a Dutch page the action keeps its label

- GIVEN the same page in Dutch
- WHEN it is read
- THEN the button and the field read "Reageren" and "Bijlage" as before
