## MODIFIED Requirements

### Requirement: A collection may say how the values of any of its fields read

A collection MAY declare `fieldConfigs`: per field, a `label` and a `valueLabels` map of the same shape a column carries. The normaliser MUST keep a string label of at most 200 characters, and MUST keep a blank label as the empty string: that field reads without a label, and the schema's title MUST NOT be filled in for it and a `valueLabels` map under the column rules, only for a field the collection projects (any field, when it projects none), and MUST drop the key when nothing usable is left. The site MUST use them for a detail field that is no column, and for a column that declares no value labels of its own. A column's own `label` and `valueLabels` MUST win.

#### Scenario: A complaint's category reads in words on the detail card
- GIVEN pipelinq's complaint collection declares `fieldConfigs.complaintCategory: {label: "Soort klacht", valueLabels: {"service": "Dienstverlening"}}`
- AND `complaintCategory` is a detail field and no column
- WHEN the resident opens a complaint with `complaintCategory: service`
- THEN the detail card reads "Soort klacht" and "Dienstverlening"
- @e2e exclude pinned by `tests/value-labels.spec.mjs` ("the detail card shows the fieldConfigs label and value label") and `CollectionFieldConfigsTest::testAFieldKeepsItsLabelAndValueLabels`

#### Scenario: Malformed field configs are dropped
- GIVEN `fieldConfigs` that is no map, an entry for a field the collection does not project, or an entry with a label that is no string and a malformed map
- WHEN the manifest is normalised
- THEN those entries are dropped, and the key goes when nothing is left
- @e2e exclude pinned by `CollectionFieldConfigsTest::testFieldConfigsAreFailClosed`

#### Scenario: An empty label leaves the field without one
- GIVEN dossiq's permit collection declares `fieldConfigs.adres: {label: ""}` and `metaFields` names `adres`
- AND the permit schema titles `adres` "Address"
- WHEN the resident opens the Parkeren theme page
- THEN the permit's meta line reads "Lindelaan 14", not "Address Lindelaan 14"
- @e2e exclude pinned by `CollectionFieldConfigNormaliserTest::testABlankLabelIsKeptAsNoLabel`, `CollectionSchemaLabelsTest::testAnEmptyLabelFromTheAppStaysEmpty` and `tests/life-domain-themes.spec.mjs` ("a meta field the app gives an empty label stands without one")
