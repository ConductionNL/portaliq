## ADDED Requirements

### Requirement: A set may draw a record page's head and blocks as cards
A set that defines `--nldesign-website-record-cards: on` SHALL see, on a record page whose record is its heading,
the record head and every non-empty block of the page's parts as cards drawn with the account panel tokens, with
the head's titles above its buttons. A set without the token SHALL see its record pages unchanged.

#### Scenario: Fenna's case page is cards
- GIVEN the kvk set with `--nldesign-website-record-cards: on` and mijn-kvk's blockLayout and blockNotes
- WHEN Fenna opens her case from Mijn zaken
- THEN the head (badge, "Zaaknummer ...", title, intro, "Vraag stellen") is one white card
- AND "Zo is het gegaan", "Dit kun je nu doen", "Wat KVK heeft vastgelegd" and "Documenten" are cards in the main
  column, "Termijn" and "Behandeld door" cards in the aside

#### Scenario: Zuiddrecht's case page is unchanged
- GIVEN the zuiddrecht set, which does not define the token, and zuiddrecht.json without blockLayout
- WHEN a resident opens a case
- THEN the case page draws exactly as before

### Requirement: Mijn KVK words its case page with je
mijn-kvk's `texts` SHALL word the case page's "u" strings with "je" ("Je zaak", "Waar staat je aanvraag?",
"We hebben nog stukken van je nodig."), and its blockLayout SHALL hide the empty outcome panel, the history and the
case screen on the case page. Other portals SHALL keep the "u" wording.

#### Scenario: The je form reaches the case page
- GIVEN mijn-kvk's texts
- WHEN Fenna opens a case that waits for documents
- THEN no heading or notice on the page reads "uw" or "u"
