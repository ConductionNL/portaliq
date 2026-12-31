## ADDED Requirements

### Requirement: A link list may draw a footer under its links

A link list MAY carry a `footer` with a caption, one line of text and one link, drawn under its links and set off by a rule, as board conduction/PtAccount draws "Je organisatie", the organisation's name and "Naar Team" under the account menu. Each part MUST take its words in the page language when the author wrote them (`captions`, `texts`, the link's `labels`), else its plain words. The text MAY name the signed-in organisation with `{organisationName}`. Without a signed-in organisation that name and the separator before it MUST be left out. A link without words, or without an address the site can open, MUST be left out. A footer with no words left MUST draw nothing. A page read without JavaScript MUST list the footer's link after the list's other links.

#### Scenario: The account menu names the organisation and links to the team
- GIVEN the mijn-conduction account menu with the footer "Je organisatie", `{organisationName}` and the link "Naar Team" to `/team`
- WHEN a client of Gemeente Zuiddrecht opens the account page in Dutch
- THEN under the four menu entries the menu shows "Je organisatie", "Gemeente Zuiddrecht" and a link "Naar Team" to the team page
- AND in English it shows "Your organisation", "Gemeente Zuiddrecht" and "Go to Team"

#### Scenario: Without a signed-in organisation the name is left out
- GIVEN a link list footer whose text is `{organisationName}`
- WHEN no organisation is signed in
- THEN the footer shows its caption and its link, and no empty line

#### Scenario: A link the site cannot open is left out
- GIVEN a footer link without words, without an address, or with a `javascript:` address
- WHEN the link list is drawn
- THEN the footer shows no link

#### Scenario: Without JavaScript the footer's link is still listed
- GIVEN a link list with a footer link "Naar Team" to `/team`
- WHEN the page is read without JavaScript
- THEN "Naar Team" is listed after the list's other links
