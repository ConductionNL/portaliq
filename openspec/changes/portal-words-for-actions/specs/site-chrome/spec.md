## MODIFIED Requirements

### Requirement: A portal's own words reach what an app writes on its pages (REQ-PTX-002)

The portal's own words MUST also reach the actions an app contributes: an action's `label`, `submitLabel` and `successMessage`, and the `label` and `help` of its field configs, whose text, exactly as the app sent it, is a key of the portal's `texts` for the page language. A text the portal has no words for MUST stay as the app sent it, and the app's own object MUST NOT be changed.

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
