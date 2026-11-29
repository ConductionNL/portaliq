## MODIFIED Requirements

### Requirement: A documents entry may carry its own line, a new mark, a status and its group

The entry reader MUST keep an entry's `meta`, `status`, `statusTone` and `group` when each is a non-empty text of at most 200 characters, and `isNew` when it is a boolean. Any other key or value MUST be left out. The `file` reference MUST still never reach the browser. A documents block that declares `groupBy: 'group'` heads its rows with that `group`.

#### Scenario: A new report
- GIVEN learniq answers a report with `isNew: true` and `meta: "Groep 6"`
- WHEN the guardian's page lists it
- THEN the row shows "Nieuw" and "Groep 6"
- @e2e exclude reader output, covered by PHPUnit `PortalCaseDocumentReaderTest::testKeepsTheLineTheNewMarkAndTheStatus`

#### Scenario: Fenna's papers under their kind
- GIVEN learniq answers Fenna's reports with `group: "Rapporten"` and her profile choice with `group: "Keuzes en verklaringen"`, on a block with `groupBy: 'group'`
- WHEN she opens Documenten
- THEN her reports read under the heading "Rapporten" and her profile choice under "Keuzes en verklaringen"
- @e2e exclude the page is learniq's board check (learniq tests/e2e/portal-design/vaartveld.spec.ts); the reader output is covered by PHPUnit `PortalCaseDocumentReaderTest::testKeepsTheLineTheNewMarkAndTheStatus`
