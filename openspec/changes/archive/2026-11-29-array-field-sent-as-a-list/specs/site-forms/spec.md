## ADDED Requirements

### Requirement: A field that holds a list must be sent as a list

The server MUST read a field's schema hints from the property the action's `fieldMap` path names
when the field is not a top-level property of the written schema. A field whose property is of
type `array` MUST get `valueType: array`, and its options MUST come from the enum of the
property's `items` unless the app declared an options provider for it. The site MUST send the
answer of such a field as a JSON list and MUST leave an unanswered list field out of the body.
The site MUST also leave an unanswered date, date-time or choice field out of the body, since an
empty string is no date and none of the options.

#### Scenario: Sanne asks for information without choosing a kind of document
@e2e exclude Node: tests/site-action-forms.spec.mjs; PHPUnit SchemaInputHintMappedListTest; checked live on the Zuiddrecht example site
- GIVEN dossiq's Woo request maps `documentSoorten` to `wooRequest.documentSoorten`, an array
- WHEN Sanne fills in only "Waar gaat uw verzoek over?" and sends the request
- THEN the body holds no `documentSoorten`, `periodeVan`, `periodeTot` or `verzoekerType`
- AND the case is created

#### Scenario: Sanne chooses one kind of document
@e2e exclude Node: tests/site-action-forms.spec.mjs; PHPUnit SchemaInputHintMappedListTest
- GIVEN the same Woo request
- WHEN Sanne chooses "Besluiten en vergunningen" and sends
- THEN the body holds `documentSoorten: ["besluiten"]`
