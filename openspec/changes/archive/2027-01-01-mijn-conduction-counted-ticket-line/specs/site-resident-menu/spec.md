## ADDED Requirements

### Requirement: A dropdown summary may stand under its own item

A `residentMenu.summaries` entry MAY declare `placement`, `foot` or `item`; without it the placement MUST be `foot`. With `foot` the counted line MUST stand at the foot of the dropdown, as before. With `item` the line MUST stand under the summarised item in place of that item's description, and the dropdown MUST NOT draw it at its foot. When nothing is counted there MUST be no line, and the item MUST keep its own description.

#### Scenario: mijn-conduction counts its tickets under Mijn tickets
- GIVEN mijn-conduction's ticket summary says `placement: "item"`, as board conduction/PtChrome draws it
- WHEN a signed-in client with 2 open tickets and 1 waiting on them opens the Tickets dropdown
- THEN the line "3 open, 1 wachten op jou" stands under the ticket item in place of its description, and the dropdown has no line at its foot

#### Scenario: Nothing counted
- GIVEN the same summary and no counted rows
- WHEN the dropdown is opened
- THEN the item shows its own description and there is no counted line

#### Scenario: A summary without placement
- GIVEN a summary with no `placement`
- WHEN its dropdown has counted rows
- THEN the line stands at the foot of the dropdown, as before
