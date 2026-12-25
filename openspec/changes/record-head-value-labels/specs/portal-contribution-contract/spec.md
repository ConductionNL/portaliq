# Delta: portal-contribution-contract (record-head-value-labels)

## ADDED Requirements

### Requirement: a record head may name its own words per value

A `recordHeads` entry MAY carry `valueLabels`, a map from field name to a map from stored value to
word, and each of its `translations` MAY carry its own `valueLabels`, laid over the base words field
by field. The site MUST fill the head's meta line, intro and trail's last crumb with the word for a
labelled value in the page language; a value without a word MUST read as stored, and the record
itself MUST NOT change. The server MUST keep them in the shape a table block's `valueLabels` keeps.

#### Scenario: the environment head on mijn.commonground.nu reads the hosting location in words
@e2e exclude covered by tests/environment-notes.spec.mjs 'Mijn commonground.nu words the stored hosting location in the page language' (node) and PortalRecordHeadsTest::testValueLabelsAreHeldToTheirShape (phpunit)
- GIVEN mijn-commonground's `clientEnvironments` head words `hostingLocation` `NL` as Nederland, in English the Netherlands
- WHEN a client opens an environment hosted in `NL`
- THEN the meta line reads "Nextcloud 33.0.1 · Nederland · pakket Gemeente"
- AND in English "Nextcloud 33.0.1 · the Netherlands · Gemeente package"
- AND an environment hosted in `BE`, which the head does not word, reads "BE"
