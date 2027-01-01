## ADDED Requirements

### Requirement: A portal's layout may name a placed item in the menu only

A group item of `residentMenu.groups` MAY be an object `{item, name, names}`. The site MUST place the section or contributed page that `item` names exactly as it places a plain name: in the same group and position, with the same key, link, count and description, and left out when the plain name would be left out. In the menu the item MUST read `names` in the page language, else `name`, else its own name. The page heading and the breadcrumb MUST keep the names they have without the entry. Any other object, or an `item` that is not a non-empty text, MUST NOT be read as such an entry.

#### Scenario: mijn-conduction's Tickets dropdown
- GIVEN mijn-conduction places `{item: "pipelinq:organisationRequests", name: "Mijn tickets", names: {en: "My tickets"}}` first in its Tickets group, as board conduction/PtChrome draws it
- WHEN a signed-in client whose portal has pipelinq's client requests page opens the Tickets dropdown in Dutch and in English
- THEN the first item reads "Mijn tickets" and "My tickets" and leads to the client requests page, and that page's heading and breadcrumb still read "Tickets"

#### Scenario: The page is not there
- GIVEN the same layout on a portal without pipelinq
- WHEN the menu is built
- THEN the Tickets group holds no entry for it and starts with Ticket aanmaken

#### Scenario: Not such an entry
- GIVEN a group item that is text, a plain link `{name, link}`, an empty object or `{item: ""}`
- WHEN the menu is built
- THEN it is not read as a renamed item
