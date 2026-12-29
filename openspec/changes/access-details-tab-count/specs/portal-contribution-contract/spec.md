## ADDED Requirements

### Requirement: The access details tab counts open handovers

The "Toegangsgegevens" tab on every environment page head of mijn-commonground SHALL carry the number of keepiq credential handovers that are sent or shown.

#### Scenario: Count on the tab
- **GIVEN** a signed-in client with two handovers waiting
- **WHEN** any environment page of mijn-commonground is opened
- **THEN** the access details tab shows 2 and the tabs are identical on every environment page
- @e2e exclude covered by tests/page-heads.spec.mjs 'Mijn Commonground counts the open handovers on the Toegangsgegevens tab of every environment head' (node) and the shared count rendering test 'a tab shows the count of the head rows it names'; the example set holds no handover for the test client, so a browser run cannot show the number
