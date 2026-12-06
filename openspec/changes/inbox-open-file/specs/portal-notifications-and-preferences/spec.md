## ADDED Requirements

### Requirement: A split inbox may open an attachment in a new tab
A split inbox whose portal sets `inboxSplit.openFiles` SHALL offer "Openen" beside "Downloaden" on
each attachment of the open message. "Openen" SHALL fetch the file through the same scoped download
and show it in a new tab opened on the click. Without the option only "Downloaden" SHALL be offered.

#### Scenario: Fenna opens her registration letter
- GIVEN mijn-kvk sets `openFiles` and her confirmation carries the letter
- WHEN she chooses "Openen" on the Bijlage card
- THEN the letter shows in a new tab

#### Scenario: the download is refused
- GIVEN the file cannot be fetched
- WHEN the resident chooses "Openen"
- THEN the new tab closes and the inbox says the download did not work
