# Aside note chip

## Why
Board conduction/PtTickets draws a chip "SLA Plus" beside the title of the side-column note "Je afspraken". The word is the client's support tier, a field of their own environment in stackiq (`clientEnvironments.supportTier`). A note could only carry fixed words, so the chip was missing.

## What changes
- A block note MAY declare `chip: {app, collection, field}`. The site reads the visitor's own rows of that collection through the signed-in shell's contributions and draws the first short word of the field beside the title.
- Names only: the server keeps the three names when they are plain identifiers and drops the chip otherwise. No value is stored in the portal.
- mijn-conduction's "Je afspraken" names stackiq `clientEnvironments.supportTier`.
