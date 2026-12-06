## ADDED Requirements

### Requirement: A task row's text field may name a key inside a list of rows
A tasks block with `display: rows` MAY list a dotted path in `textFields` (`missingItems.item`). The row's text then joins the named key of each row in that list. The projection keeps the path when the collection projects its first field. A plain field that holds rows yields no text.

#### Scenario: Fenna's lease request
- GIVEN mijn-kvk's tasks block with `textFields` ["missingItems.item"]
- AND a request whose `missingItems` is [{"item": "Voor je nevenvestiging hebben we een bewijs van het adres nodig.", "received": false}]
- WHEN Fenna opens /mijn
- THEN the row "Stuur het huurcontract van Marktplein 4 mee" shows "Voor je nevenvestiging hebben we een bewijs van het adres nodig." under its title

#### Scenario: A path into a field the collection does not project
- GIVEN `textFields` ["secret.item"] and a collection that does not project `secret`
- WHEN the portal is projected
- THEN the block keeps no such text field

### Requirement: Task rows and own-area buttons may take their measures from the theme
The task rows' panel, row, text, date and badge measures, and a task row button's height, MUST read the `--nldesign-website-account-task-*` tokens, each falling back to today's value. An own-area button MUST take a plain face (edge width, weight, no underline) only when the theme sets `--nldesign-website-account-button-plain: on`.

#### Scenario: The kvk set
- GIVEN the kvk token set with the board's values
- WHEN Fenna opens /mijn
- THEN the badge "Wacht op jou" is 24px high, weight 500, #8a4b00 on #fff3e0
- AND "Document toevoegen" is 44px high with a 2px edge and no underline

#### Scenario: A theme without the tokens
- GIVEN the zuiddrecht set
- WHEN a resident opens their own area
- THEN the task rows and buttons render as before
