## Why

Found in the live check of `form-statements-intro-and-confirmation-mail` T08 (29 Nov 2026) on the
Zuiddrecht example site: sending the Woo request ("Informatie opvragen (Woo-verzoek)", dossiq's
`startWooVerzoekAlgemeen`) with "Welke documenten zoekt u?" left empty answered "Niet alles is goed
ingevuld. Kijk uw antwoorden na." and named no field. The server answered 422
`{"invalid":{"wooRequest":"invalid"}}`; OpenRegister refused the case with
"Property 'wooRequest.documentSoorten' should be type 'array' but is 'string'".

Two gaps in portaliq caused it. The schema hints (input, value type, enum options) were read only
from the schema's top-level properties, so a field the action's `fieldMap` places in a nested
property (`documentSoorten` on `wooRequest.documentSoorten`) got none. And `array` was no value
type, so the site sent every answer as text, including an empty `""` for a list.

## What Changes

- `lib/Contribution/SchemaInputHintNormaliser.php`: a field that is not a top-level property reads
  its hints from the property its `fieldMap` path names. A property of type `array` gets
  `valueType: array`, and its options come from the enum of its `items` (an app's own options
  provider still wins).
- `src/site/components/c/forms.js`: `valueTypeOf()` knows `array`; `formBody()` sends the answer of
  a list field as a list of one, and leaves an unanswered list field out. An unanswered date or
  date-time field is left out too: with the hints now reaching `wooRequest.periodeVan`, the same
  request was refused next for `""` as a date (`{"invalid":{"wooRequest":"date"}}`), and then
  for `""` as "U vraagt dit als", none of its options: an unanswered choice is left out as well.
- Tests: `tests/Unit/Contribution/SchemaInputHintMappedListTest.php`,
  `tests/site-action-forms.spec.mjs`; the `formBody` pins in `tests/Fixtures/Golden/site-units.json`
  re-recorded (only the empty dates leave the body).

## Not in this change

- Choosing more than one option: the answer cards (`ChoiceCards`) are a radio group, so a list
  field still takes one answer. A checkbox group for an action field is a follow-up.

## Impact

- One normaliser, one site helper, two tests. No schema or route change.
