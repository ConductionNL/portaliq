## MODIFIED Requirements

### Requirement: A detail field may read as a table of lines with totals

#### Scenario: An app with no newer release reads 'geen' under Beschikbaar
- GIVEN an environment app whose installed version is the latest release
- WHEN the signed-in environment page is opened in Dutch and in English
- THEN its Beschikbaar cell reads 'geen' ('none'), read from real release data
