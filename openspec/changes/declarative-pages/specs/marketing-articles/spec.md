## MODIFIED Requirements

### Requirement: A marketer writes and reads an article in portaliq (REQ-MA-NEW)

New article opens the article editor in create mode from the Articles page, and a saved article opens on its own page.

#### Scenario: New article opens the editor over the list

- GIVEN the Articles page
- WHEN the reader chooses New article
- THEN the article editor opens in create mode over the list, and no `/articles/new` page exists

#### Scenario: A saved article opens on its own page

- GIVEN the article editor opened from New article
- WHEN the article is saved
- THEN the modal closes and ArticleDetail opens for the new article's id

#### Scenario: Closing the editor stays on the list

- GIVEN the article editor opened from New article
- WHEN the reader closes it without saving
- THEN the reader is on the Articles page, with nothing created
