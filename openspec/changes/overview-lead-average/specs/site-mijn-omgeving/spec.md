## ADDED Requirements

### Requirement: An overview collection may lead its table with its own sentence

A declared overview `collection` block MAY carry `lead`, one lead or a list of at most four in the shape of a collection's lead, and `leads`, the same per two-letter language code. `PortalOverview` MUST keep each only when the collection lead normaliser keeps it, and MUST drop a `leads` entry under any other key. Above the block's table the site MUST show the block's lead for the page language (`leads[lang]`, else `lead`) in place of the collection's own lead, counted over the same rows; a block without `lead` keeps the collection's lead.

#### Scenario: Mijn Conduction's Open tickets says what is open and the reply time
- GIVEN mijn-conduction's overview block "Open tickets" declares the leads "{count} open.", "1 wacht op jou." over `awaiting_customer` and "Reactietijd deze maand: {average}."
- WHEN a contact with three open tickets, one waiting on them, opens Mijn Conduction and this month's first answers took 1 hour 40 on average
- THEN above the card's table they read "3 open. 1 wacht op jou. Reactietijd deze maand: 1u 40.", as board conduction/PtHome opens the card, and not pipelinq's tickets-page lead

#### Scenario: A malformed block lead is dropped
- GIVEN an overview collection block whose `lead` holds no well-formed sentence, or whose `leads` uses a key that is not a two-letter language code
- WHEN the portal shell projects the overview
- THEN that key is not served, and the collection's own lead stands
