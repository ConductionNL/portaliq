# Facts list rows

## Why

Board commonground/PtInvoices draws the contract card "Je contract" with one
row per line of the contract: "Licenties pakket Gemeente  420 × € 3,00 = € 1.260,00" and
"2 TB extra opslag  € 80,00". The own-facts widget (nlOwnFacts) writes a list
value as one joined text, so the lines could not be drawn. pipelinq's
`clientContracts` collection already hands the contract's `lineItems`
(`description`, `quantity`, `unitValue`) to the portal.

## What changes

- A fact of nlOwnFacts MAY declare `itemLabel`, and with it `itemCount` and
  `itemAmount`: fields of the items of a list value. Such a fact draws one
  description list row per item: the item's `itemLabel` as the label, its
  `itemAmount` as euros in the page language, its `itemCount` before it when
  that is not 1 ("420 × € 3,00 = € 1.260,00"). An item without a label or a value is left
  out.
- mijn-commonground's "Je contract" note asks for the contract's lines under
  Pakket.
- No PHP change: `PortalNoteWidget` already keeps plain values under plain
  names in a fact entry. No new portal-level field (`blockNotes` is already
  portal-level).

## Not in this change

The other rows of the board's contract card (Looptijd, Inkoopnummer, Data)
need fields no contract carries yet (the purchase order number and the data
location sit in `notes` text).
