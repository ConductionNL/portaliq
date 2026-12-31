## MODIFIED Requirements

### Requirement: Each folder counts its documents (REQ-CDO-007)

A link in the 'Mappen' card MAY name the collections it counts (`count`: one `{app, collection}` or
a list). A count source MAY also name `documents`, a group of papers on that collection's rows; it
then counts those papers instead of the rows. Signed in, the link MUST show the number of rows and
papers its sources hold for the visitor, summed, as a pill at the end of the row ('Alles 9',
'Contracten 4', 'Facturen 5'). While a collection or its papers are not read, failed or are not
offered, the link MUST show no number rather than a number that is too low. Signed out no link shows
a number, and a link list without a counting link never receives the signed-in data. Board:
conduction/PtDocuments.

#### Scenario: The folders count the documents
@e2e exclude render check in the conduction demo first; tests/link-list-side-menu.spec.mjs covers the counts
- GIVEN Fatima's organisation has 4 contracts and 5 invoices
- WHEN she opens Documenten
- THEN the 'Mappen' card reads 'Alles 9', 'Contracten 4' and 'Facturen 5'

#### Scenario: Alles counts the papers too
@e2e exclude render check on the sandbox stack (portaliq#5928); tests/link-list-side-menu.spec.mjs covers the counted sources
- GIVEN a client with contracts, invoices and papers (SLA, Privacy, Rapportages) listed on its contracts
- WHEN the documents page is opened
- THEN the number beside Alles equals the count in the Alle documenten head

#### Scenario: Paper folders show their count
@e2e exclude render check on the sandbox stack (portaliq#5928); tests/link-list-side-menu.spec.mjs covers the counted sources
- GIVEN the same client
- WHEN Mappen is drawn
- THEN SLA, Privacy and Rapportages each show the number of their papers
