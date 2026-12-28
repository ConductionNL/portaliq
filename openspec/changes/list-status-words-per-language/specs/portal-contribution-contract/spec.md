## ADDED Requirements

### Requirement: A list block may word its status chips per language

A `collection` block drawn as a list MAY declare `rows.statusLabels`, a word per stored status value, and the same map per language under `rows.translations.<lang>.statusLabels`. The portal MUST keep those words (a non-empty text of at most 60 characters under a well-formed status key) and MUST show the chip in the word of the page language, else the block's own word, else the collection's.

#### Scenario: The English start page
- GIVEN mijn-commonground's "Open tickets" block declares `rows.translations.en.statusLabels` with `awaiting_customer: "Waiting for your reply"`
- AND Gemeente Noorderwaard has a ticket waiting for its answer
- WHEN Sanne de Vries opens the start page in English
- THEN that ticket's chip reads "Waiting for your reply", and in Dutch it keeps "Wacht op je reactie"
- @e2e exclude covered by tests/Unit/Service/Cms/PortalBlockLayoutRowsTest.php testKeepsStatusLabelsPerLanguage (PHPUnit); the signed-in render follows in the progress comments of portaliq#5266
