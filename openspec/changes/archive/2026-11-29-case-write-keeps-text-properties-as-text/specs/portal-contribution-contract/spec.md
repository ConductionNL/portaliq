## ADDED Requirements

### Requirement: An update must send a stored text property back as text

When the portal saves an update, every top-level property that the target schema types as text only (`string`, or `string` with `null`), that holds a structure in the row read back from the store, and that the write does not set itself, MUST be sent as the JSON text of that structure. A property the write sets MUST be sent exactly as written. When the schema cannot be read, the row MUST be sent as read.

#### Scenario: A withdrawal on a case that keeps its status history as text
@e2e exclude PHPUnit tests/Unit/Service/PortalObjectWriterTest.php and tests/Unit/Service/TextPropertiesAsTextTest.php; live check on the Zuiddrecht example set in tasks.md
- GIVEN a dossiq case whose schema types `statusHistory` as a string and whose stored `statusHistory` reads back as a list
- WHEN the resident withdraws the case from the portal
- THEN the save sends `statusHistory` as the JSON text of that list, the store keeps the withdrawal, and the case reads the withdrawn status

#### Scenario: A field the write sets
@e2e exclude PHPUnit tests/Unit/Service/TextPropertiesAsTextTest.php
- GIVEN a text-only property the write sets to a list
- WHEN the update is saved
- THEN the list is sent as written, so the store refuses it as before
